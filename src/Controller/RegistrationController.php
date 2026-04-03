<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\MailerService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(Request $request, UserPasswordHasherInterface $userPasswordHasher, EntityManagerInterface $entityManager, MailerService $mailer, UserRepository $userRepository): Response
    {
        $error = '';
        if ($request->isMethod('POST')) {
            $username = trim($request->request->get('username', ''));
            $email = trim($request->request->get('email', ''));
            $password = $request->request->get('password', '');
            $confirmPassword = $request->request->get('confirm_password', '');
            $photoData = $request->request->get('photo_data', '');

            if (empty($username)) {
                $error = "Le nom d'utilisateur est requis.";
            } elseif (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = "Une adresse email valide est requise.";
            } elseif ($userRepository->findOneBy(['email' => $email])) {
                $error = "Cet email est déjà utilisé.";
            } elseif ($userRepository->findOneBy(['username' => $username])) {
                $error = "Ce nom d'utilisateur est déjà utilisé.";
            } elseif (empty($password) || $password !== $confirmPassword) {
                $error = "Les mots de passe sont requis et doivent correspondre.";
            } elseif (empty($photoData) || strlen($photoData) < 100) {
                $error = "La photo de profil est requise (assurez-vous que votre visage est détecté).";
            } else {
                $user = new User();
                $user->setUsername($username);
                $user->setEmail($email);
                $user->setPassword($userPasswordHasher->hashPassword($user, $password));
                
                // Handle photo
                $photoData = str_replace(['data:image/jpeg;base64,', 'data:image/png;base64,', ' '], ['', '', '+'], $photoData);
                $decodedPhoto = base64_decode($photoData);
                $filename = uniqid() . '.jpg';
                $uploadsDir = $this->getParameter('kernel.project_dir') . '/public/uploads/';
                if (!is_dir($uploadsDir)) mkdir($uploadsDir, 0777, true);
                file_put_contents($uploadsDir . $filename, $decodedPhoto);
                $user->setPhotoProfil($filename);

                // Role Logic
                $adminSuffix = '.tunivoyage@gmail.com';
                if (str_ends_with(strtolower($email), $adminSuffix)) {
                    $user->setRole('ROLE_ADMIN');
                } else {
                    $user->setRole('ROLE_USER');
                }

                $user->setIsVerified(false);
                $user->setCreatedAt(new \DateTime());
                $code = sprintf("%06d", mt_rand(1, 999999));
                $user->setVerificationCode($code);
                $user->setVerificationCodeExpiresAt((new \DateTime())->modify('+10 minutes'));

                $entityManager->persist($user);
                $entityManager->flush();

                try {
                    $mailer->sendVerificationEmail($email, $username, $code);
                    $request->getSession()->set('verify_email', $email);
                    return $this->redirectToRoute('app_verify');
                } catch (\Exception $e) {
                    $error = "Erreur d'envoi d'email: " . $e->getMessage() . ". Vérifiez la configuration SMTP.";
                }
            }
        }

        return $this->render('registration/register.html.twig', [
            'error' => $error,
            'username' => $username ?? '',
            'email' => $email ?? '',
        ]);
    }

    #[Route('/verify', name: 'app_verify', methods: ['GET', 'POST'])]
    public function verify(Request $request, UserRepository $userRepository, EntityManagerInterface $entityManager): Response
    {
        $email = $request->getSession()->get('verify_email', '');
        if (empty($email)) return $this->redirectToRoute('app_register');

        $error = '';
        if ($request->isMethod('POST')) {
            $code = $request->request->get('code', '');
            $user = $userRepository->findOneBy(['email' => $email, 'verificationCode' => $code]);

            if ($user && $user->getVerificationCodeExpiresAt() > new \DateTime()) {
                $user->setIsVerified(true);
                $user->setVerificationCode(null);
                $entityManager->flush();

                $this->addFlash('success', 'Votre compte est vérifié.');
                return $this->redirectToRoute('app_login');
            } else {
                $error = "Code invalide ou expiré.";
            }
        }

        return $this->render('registration/verify.html.twig', [
            'email' => $email,
            'error' => $error,
        ]);
    }
}
