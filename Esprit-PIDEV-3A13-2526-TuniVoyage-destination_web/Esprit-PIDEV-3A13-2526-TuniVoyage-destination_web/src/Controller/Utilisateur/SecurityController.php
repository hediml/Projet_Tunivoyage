<?php

namespace App\Controller\Utilisateur;

use App\Form\LoginType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class SecurityController extends AbstractController
{
    #[Route('/login', name: 'app_login', methods: ['GET', 'POST'])]
    public function login(
        AuthenticationUtils $authenticationUtils,
        CsrfTokenManagerInterface $csrfTokenManager
    ): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute($this->isGranted('ROLE_ADMIN') ? 'app_admin_dashboard' : 'app_home');
        }

        $lastUsername = $authenticationUtils->getLastUsername();
        $form = $this->createForm(LoginType::class, [
            'email' => $lastUsername,
        ], [
            'csrf_token_value' => (string) $csrfTokenManager->getToken('authenticate'),
        ]);

        return $this->render('utilisateur/login.html.twig', [
            'form' => $form,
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
    public function faceLoginSuccess(Request $request, \App\Repository\UserRepository $userRepository): JsonResponse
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
        if (isset($data['resemblance']) && $data['resemblance'] >= 90) {
            $request->getSession()->set('face_verified', true);
            
            // Retrieve target path
            $targetUrl = $request->getSession()->get('face_login_target', $this->generateUrl('app_home'));
            $request->getSession()->remove('face_login_target'); // cleanup
            
            return new JsonResponse(['success' => true, 'redirectUrl' => $targetUrl]);
        }

        return new JsonResponse(['success' => false, 'message' => 'Resemblance too low'], 400);
    }
}
