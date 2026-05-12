<?php

namespace App\Controller;

use App\Entity\Utilisateur\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class ForgotPasswordController extends AbstractController
{
    private $entityManager;
    private $mailer;
    private $passwordHasher;

    public function __construct(EntityManagerInterface $entityManager, MailerInterface $mailer, UserPasswordHasherInterface $passwordHasher)
    {
        $this->entityManager = $entityManager;
        $this->mailer = $mailer;
        $this->passwordHasher = $passwordHasher;
    }

    #[Route('/forgot-password', name: 'app_forgot_password_request_ui', methods: ['GET'])]
    public function requestUi(): Response
    {
        return $this->render('security/forgot_password_request.html.twig');
    }

    #[Route('/forgot-password', name: 'app_forgot_password', methods: ['POST'])]
    public function request(Request $request): Response
    {
        $email = $request->request->get('email');
        if (!$email) {
            return $this->redirectToRoute('app_login');
        }

        $user = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]);

        if ($user) {
            $code = sprintf("%06d", mt_rand(1, 999999));
            $user->setResetPasswordCode($code);
            $user->setResetPasswordExpiresAt(new \DateTime('+15 minutes'));
            
            $this->entityManager->flush();

            $mail = (new Email())
                ->from(new Address('hafsiramez@gmail.com', 'Tunivoyage'))
                ->to($user->getEmail())
                ->subject('Votre code de réinitialisation de mot de passe')
                ->html("
                    <h1>Réinitialisation de mot de passe</h1>
                    <p>Bonjour {$user->getUsername()},</p>
                    <p>Votre code de vérification est : <strong>{$code}</strong></p>
                    <p>Ce code expirera dans 15 minutes.</p>
                ");

            $this->mailer->send($mail);

            $request->getSession()->set('reset_password_email', $email);
            return $this->redirectToRoute('app_forgot_password_verify');
        }

        $this->addFlash('error', 'Erreur lors du traitement de votre demande.');
        return $this->redirectToRoute('app_login');
    }

    #[Route('/forgot-password/verify', name: 'app_forgot_password_verify', methods: ['GET', 'POST'])]
    public function verify(Request $request): Response
    {
        $email = $request->getSession()->get('reset_password_email');
        if (!$email) {
            return $this->redirectToRoute('app_forgot_password');
        }

        if ($request->isMethod('POST')) {
            $code = $request->request->get('code');
            $user = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]);

            if ($user && $user->getResetPasswordCode() === $code && $user->getResetPasswordExpiresAt() > new \DateTime()) {
                // Mark as verified in session
                $request->getSession()->set('reset_password_verified', true);
                return $this->redirectToRoute('app_reset_password_final');
            }

            $this->addFlash('error', 'Le code est invalide ou a expiré.');
        }

        return $this->render('security/verify_code.html.twig', ['email' => $email]);
    }

    #[Route('/forgot-password/reset', name: 'app_reset_password_final', methods: ['GET', 'POST'])]
    public function reset(Request $request): Response
    {
        $email = $request->getSession()->get('reset_password_email');
        $isVerified = $request->getSession()->get('reset_password_verified');

        if (!$email || !$isVerified) {
            return $this->redirectToRoute('app_forgot_password');
        }

        if ($request->isMethod('POST')) {
            $newPassword = $request->request->get('password');
            $confirmPassword = $request->request->get('confirm_password');

            if ($newPassword !== $confirmPassword) {
                $this->addFlash('error', 'Les mots de passe ne correspondent pas.');
                return $this->render('security/reset_password.html.twig');
            }

            $user = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]);
            if (!$user) {
                return $this->redirectToRoute('app_forgot_password');
            }

            // Update password
            $hashedPassword = $this->passwordHasher->hashPassword($user, $newPassword);
            $user->setPassword($hashedPassword);
            $user->setResetPasswordCode(null);
            $user->setResetPasswordExpiresAt(null);
            
            $this->entityManager->flush();

            // Clear session
            $request->getSession()->remove('reset_password_email');
            $request->getSession()->remove('reset_password_verified');

            $this->addFlash('success', 'Votre mot de passe a été modifié avec succès.');
            return $this->redirectToRoute('app_login');
        }

        return $this->render('security/reset_password.html.twig');
    }
}
