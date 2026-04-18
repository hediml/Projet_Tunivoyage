<?php

namespace App\Controller\Utilisateur;

<<<<<<< HEAD
use App\Entity\Utilisateur\User;
use App\Repository\UserRepository;
use App\Service\Utilisateur\MailerService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
=======
use App\Entity\User;
use App\Form\RegistrationType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
>>>>>>> origin/HEDI_WEB1

final class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register', methods: ['GET', 'POST'])]
<<<<<<< HEAD
    public function register(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager,
        MailerService $mailerService,
        UserRepository $userRepository
    ): Response {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_home');
        }

        $error = '';
        $username = trim((string) $request->request->get('username', ''));
        $email = trim((string) $request->request->get('email', ''));

        if ($request->isMethod('POST')) {
            $password = (string) $request->request->get('password', '');
            $confirmPassword = (string) $request->request->get('confirm_password', '');
            $photoData = (string) $request->request->get('photo_data', '');

            if ('' === $username) {
                $error = 'Le nom utilisateur est obligatoire.';
            } elseif ('' === $email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Une adresse email valide est obligatoire.';
            } elseif ($userRepository->findOneByEmailAddress($email)) {
                $error = 'Cet email est deja utilise.';
            } elseif ($userRepository->findOneBy(['username' => $username])) {
                $error = 'Ce nom utilisateur est deja utilise.';
            } elseif ('' === $password || $password !== $confirmPassword) {
                $error = 'Les mots de passe sont obligatoires et doivent correspondre.';
            } elseif ('' === $photoData || strlen($photoData) < 80) {
                $error = 'La photo de profil est obligatoire.';
            } else {
                try {
                    $user = new User();
                    $user->setUsername($username);
                    $user->setEmail($email);
                    $user->setPassword($passwordHasher->hashPassword($user, $password));
                    $user->setPhotoProfil($this->storeProfilePhoto($photoData));

                    $normalizedEmail = strtolower($email);
                    if (str_ends_with($normalizedEmail, '.tunivoyage@gmail.com') || str_ends_with($normalizedEmail, '.tunivoyage.com@gmail.com')) {
                        $user->setRole('ROLE_ADMIN');
                    } else {
                        $user->setRole('ROLE_USER');
                    }

                    $verificationCode = sprintf('%06d', random_int(1, 999999));
                    $user->setIsVerified(false);
                    $user->setCreatedAt(new \DateTime());
                    $user->setVerificationCode($verificationCode);
                    $user->setVerificationCodeExpiresAt((new \DateTime())->modify('+10 minutes'));

                    $entityManager->persist($user);
                    $entityManager->flush();

                    try {
                        $mailerService->sendVerificationEmail($user->getEmail() ?? '', $user->getUsername() ?? '', $verificationCode);
                    } catch (\Throwable $mailException) {
                        $this->addFlash('warning', 'Le serveur d\'email n\'est pas configure. Pour vos tests, voici le code de verification : ' . $verificationCode);
                    }

                    $request->getSession()->set('verify_email', strtolower((string) $user->getEmail()));

                    return $this->redirectToRoute('app_verify');
                } catch (\Throwable $exception) {
                    $error = 'Inscription impossible: ' . $exception->getMessage();
                }
            }
        }

        return $this->render('utilisateur/register.html.twig', [
            'error' => $error,
            'username' => $username,
            'email' => $email,
        ]);
    }

    #[Route('/verify', name: 'app_verify', methods: ['GET', 'POST'])]
    public function verify(
        Request $request,
        UserRepository $userRepository,
        EntityManagerInterface $entityManager,
        Security $security
    ): Response {
        $email = strtolower((string) $request->getSession()->get('verify_email', ''));
        if ('' === $email) {
            return $this->redirectToRoute('app_register');
        }

        $error = '';
        if ($request->isMethod('POST')) {
            $code = trim((string) $request->request->get('code', ''));
            $user = $userRepository->findOneByEmailAddress($email);

            if (
                $user instanceof User
                && $user->getVerificationCode() === $code
                && $user->getVerificationCodeExpiresAt() instanceof \DateTimeInterface
                && $user->getVerificationCodeExpiresAt() > new \DateTime()
            ) {
                $user->setIsVerified(true);
                $user->setVerificationCode(null);
                $user->setVerificationCodeExpiresAt(null);
                $entityManager->flush();

                $request->getSession()->remove('verify_email');
                $this->addFlash('success', 'Votre compte est verifie avec succes !');

                // Auto-login the user
                $security->login($user, 'form_login', 'main');

                return $this->redirectToRoute('app_home');
            }

            $error = 'Code invalide ou expire.';
        }

        return $this->render('utilisateur/verify.html.twig', [
            'email' => $email,
            'error' => $error,
        ]);
    }

    private function storeProfilePhoto(string $photoData): string
    {
        $payload = str_replace(
            ['data:image/jpeg;base64,', 'data:image/png;base64,', ' '],
            ['', '', '+'],
            $photoData
        );
        $decodedPhoto = base64_decode($payload, true);
        if (false === $decodedPhoto) {
            throw new \RuntimeException('Format de photo invalide.');
        }

        $uploadsDir = $this->getParameter('kernel.project_dir') . '/public/uploads/';
        if (!is_dir($uploadsDir) && !mkdir($uploadsDir, 0777, true) && !is_dir($uploadsDir)) {
            throw new \RuntimeException('Impossible de creer le dossier de televersement.');
        }

        $filename = uniqid('profile_', true) . '.jpg';
        if (false === file_put_contents($uploadsDir . $filename, $decodedPhoto)) {
            throw new \RuntimeException('Impossible d enregistrer la photo de profil.');
        }

        return $filename;
    }
=======
    public function register(Request $request, EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_forum_index');
        }

        $user = new User();
        $user->setRole('USER');
        $form = $this->createForm(RegistrationType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $plainPassword = $user->getPassword();
            $user->setPassword($passwordHasher->hashPassword($user, $plainPassword));
            $entityManager->persist($user);
            $entityManager->flush();
            $this->addFlash('success', 'Compte client cree avec succes. Connectez-vous pour reserver.');

            return $this->redirectToRoute('app_login');
        }

        return $this->render('utilisateur/register.html.twig', [
            'form' => $form,
        ]);
    }
>>>>>>> origin/HEDI_WEB1
}
