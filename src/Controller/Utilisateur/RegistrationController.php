<?php

namespace App\Controller\Utilisateur;

use App\Entity\Utilisateur\User;
use App\Form\Utilisateur\RegistrationType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher
    ): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute($this->isGranted('ROLE_ADMIN') ? 'app_admin_dashboard' : 'app_home');
        }

        $user = new User();
        $user->setRole('USER');
        $form = $this->createForm(RegistrationType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $plainPassword = (string) $form->get('password')->getData();
            $confirmPassword = (string) $form->get('confirmPassword')->getData();
            if ($plainPassword === '' || $plainPassword !== $confirmPassword) {
                $this->addFlash('error', 'Le mot de passe et sa confirmation ne correspondent pas.');
                return $this->render('utilisateur/register.html.twig', ['form' => $form]);
            }

            $user->setPassword($passwordHasher->hashPassword($user, $plainPassword));

            $photoData = trim((string) $form->get('photo_data')->getData());
            if ($photoData !== '') {
                $storedPath = $this->persistProfilePhotoFromBase64($photoData);
                if ($storedPath !== null) {
                    $user->setPhotoProfil($storedPath);
                    $user->setProfilePicture($storedPath);
                }
            }

            $entityManager->persist($user);
            $entityManager->flush();
            $this->addFlash('success', 'Compte client cree avec succes. Connectez-vous pour reserver.');

            return $this->redirectToRoute('app_login');
        }

        return $this->render('utilisateur/register.html.twig', [
            'form' => $form,
        ]);
    }

    private function persistProfilePhotoFromBase64(string $photoData): ?string
    {
        if (!preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,/i', $photoData, $matches)) {
            return null;
        }

        $extension = strtolower($matches[1]) === 'jpeg' ? 'jpg' : strtolower($matches[1]);
        $raw = preg_replace('/^data:image\/[a-z0-9.+-]+;base64,/i', '', $photoData);
        if (!is_string($raw)) {
            return null;
        }
        $binary = base64_decode(str_replace(' ', '+', $raw), true);
        if ($binary === false || strlen($binary) > 5 * 1024 * 1024) {
            return null;
        }

        $targetDir = $this->getParameter('kernel.project_dir') . '/public/uploads/profiles';
        if (!is_dir($targetDir) && !@mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
            return null;
        }

        $fileName = uniqid('profile_', true) . '.' . $extension;
        $filePath = $targetDir . '/' . $fileName;
        if (@file_put_contents($filePath, $binary) === false) {
            return null;
        }

        return '/uploads/profiles/' . $fileName;
    }
}
