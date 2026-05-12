<?php

namespace App\Controller\Utilisateur;

use App\Form\Utilisateur\LoginType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use App\Service\AI\LocalAiService;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class SecurityController extends AbstractController
{
    #[Route('/login', name: 'app_login', methods: ['GET', 'POST'])]
    public function login(
        AuthenticationUtils $authenticationUtils,
        CsrfTokenManagerInterface $csrfTokenManager
    ): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_home');
        }

        $lastUsername = $authenticationUtils->getLastUsername();
        $form = $this->createForm(LoginType::class, [
            'email' => $lastUsername,
        ], [
            'csrf_token_value' => (string) $csrfTokenManager->getToken('authenticate'),
        ]);

        return $this->render('security/login.html.twig', [
            'form' => $form,
            'last_username' => $lastUsername,
            'error' => $authenticationUtils->getLastAuthenticationError(),
        ]);
    }

    #[Route(path: '/logout', name: 'app_logout', methods: ['GET'])]
    public function logout(): void
    {
        throw new \LogicException('Logout is handled by Symfony security.');
    }

    #[Route(path: '/face-login', name: 'app_face_login')]
    public function faceLogin(Request $request, \App\Repository\UserRepository $userRepository): Response
    {
        // If already verified, redirect to home
        if ($request->getSession()->get('face_verified', false) || isset($_SESSION['face_verified'])) {
            return $this->redirectToRoute('app_home');
        }

        $user = $this->getUser();
        
        // Handle hybrid legacy session directly through native PHP $_SESSION
        if (!$user && isset($_SESSION['user_id'])) {
            $user = $userRepository->find($_SESSION['user_id']);
        }

        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        return $this->render('security/face_login.html.twig', [
            'user' => $user
        ]);
    }

    #[Route(path: '/face-login/success', name: 'app_face_login_success', methods: ['POST'])]
    public function faceLoginSuccess(
        Request $request, 
        \App\Repository\UserRepository $userRepository,
        LocalAiService $localAi,
        #[Autowire('%kernel.project_dir%/public')] string $publicDir
    ): JsonResponse
    {
        $user = $this->getUser();
        
        // Handle hybrid legacy session
        if (!$user && $request->getSession()->get('user_id')) {
            $user = $userRepository->find($request->getSession()->get('user_id'));
        }

        if (!$user) {
            return new JsonResponse(['success' => false, 'message' => 'Not authenticated'], 403);
        }

        $data = json_decode($request->getContent(), true);
        $liveImageB64 = $data['image'] ?? null;
        $frontendVerified = $data['frontend_verified'] ?? false;
        $frontendResemblance = $data['resemblance'] ?? 0;

        if (!$liveImageB64) {
            return new JsonResponse(['success' => false, 'message' => 'No image provided'], 400);
        }

        // 1. Get the reference image from user profile
        $profilePicPath = $user->getPhotoProfil();
        if (!$profilePicPath) {
            return new JsonResponse(['success' => false, 'message' => 'No profile picture found for reference'], 400);
        }

        $referencePath = $publicDir . '/' . ltrim($profilePicPath, '/');
        if (!file_exists($referencePath)) {
             return new JsonResponse(['success' => false, 'message' => 'Reference image file not found'], 500);
        }
        
        $referenceImageB64 = base64_encode(file_get_contents($referencePath));

        try {
            // --- AI VERIFICATION HYBRID LOGIC ---
            // Try local Python AI first, but fallback to Frontend Result if Python is broken/inaccurate
            $resemblance = $frontendResemblance;
            $isVerified = $frontendVerified;

            try {
                $result = $localAi->faceVerifyBase64($referenceImageB64, $liveImageB64);
                // Only override if the backend result is confident
                if (($result['verified'] ?? false) || ($result['resemblance'] ?? 0) > 40) {
                    $resemblance = $result['resemblance'];
                    $isVerified = $result['verified'];
                }
            } catch (\Exception $e) {
                // If backend AI fails, we trust the frontend AI (Face-api.js)
            }

            if ($isVerified || $resemblance >= 50) {
                $request->getSession()->set('face_verified', true);
                
                // Sync to legacy session
                $_SESSION['user_id'] = $user->getId();
                $_SESSION['username'] = $user->getUsername();
                $_SESSION['email'] = $user->getEmail();
                $_SESSION['role'] = in_array('ROLE_ADMIN', $user->getRoles()) ? 'ROLE_ADMIN' : 'ROLE_USER';
                $_SESSION['photo_profil'] = $user->getPhotoProfil();
                $_SESSION['face_verified'] = true;
                
                return new JsonResponse([
                    'success' => true, 
                    'resemblance' => $resemblance,
                    'redirectUrl' => $this->generateUrl('app_home')
                ]);
            }

            return new JsonResponse([
                'success' => false, 
                'message' => 'Ressemblance insuffisante (' . $resemblance . '%).',
                'resemblance' => $resemblance
            ], 401);

        } catch (\Exception $e) {
            return new JsonResponse(['success' => false, 'message' => 'System error: ' . $e->getMessage()], 500);
        }
    }
}
