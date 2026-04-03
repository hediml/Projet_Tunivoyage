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
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

class AdminController extends AbstractController
{
    #[Route('/admin', name: 'app_admin_dashboard')]
    #[IsGranted('ROLE_ADMIN')]
    public function dashboard(UserRepository $userRepository): Response
    {
        $users = $userRepository->findBy(['role' => 'ROLE_USER'], ['createdAt' => 'DESC']);

        // Need current admin for profile photo in header
        $admin = $this->getUser();

        return $this->render('admin/admin_dashboard.html.twig', [
            'users' => $users,
            'admin' => $admin,
        ]);
    }

    // AJOUTEZ CETTE ROUTE - Liste des utilisateurs
    #[Route('/admin/users', name: 'app_admin_users_list')]
    #[IsGranted('ROLE_ADMIN')]
    public function usersList(UserRepository $userRepository): Response
    {
        $users = $userRepository->findBy(['role' => 'ROLE_USER'], ['createdAt' => 'DESC']);
        $admin = $this->getUser();

        return $this->render('admin/user_list.html.twig', [
            'users' => $users,
            'admin' => $admin,
        ]);
    }

    #[Route('/admin/delete/{id}', name: 'app_admin_delete_user', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(User $user, Request $request, EntityManagerInterface $entityManager, MailerService $mailer, CsrfTokenManagerInterface $csrfTokenManager): Response
    {
        // Validate CSRF token
        if (!$csrfTokenManager->isTokenValid(new \Symfony\Component\Security\Csrf\CsrfToken('delete', $request->request->get('_token')))) {
            throw new \Symfony\Component\HttpKernel\Exception\BadHttpRequestException('Invalid CSRF token');
        }

        if ($user->getRoles()[0] === 'ROLE_USER') {
            $email = $user->getEmail();
            $username = $user->getUsername();
            $entityManager->remove($user);
            $entityManager->flush();

            $mailer->sendDeletionNotification($email, $username);
            $this->addFlash('success', 'Utilisateur supprimé.');
        }

        return $this->redirectToRoute('app_admin_users_list');
    }

    #[Route('/profile', name: 'app_admin_profile', methods: ['GET', 'POST'])]
    public function profile(Request $request, UserPasswordHasherInterface $userPasswordHasher, EntityManagerInterface $entityManager): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $error = '';
        $success = '';

        if ($request->isMethod('POST')) {
            $username = trim($request->request->get('username', ''));
            $password = $request->request->get('password', '');
            $photoData = $request->request->get('photo_data', '');

            if (!empty($username))
                $user->setUsername($username);
            if (!empty($password))
                $user->setPassword($userPasswordHasher->hashPassword($user, $password));

            if (!empty($photoData)) {
                $photoData = str_replace(['data:image/jpeg;base64,', 'data:image/png;base64,', ' '], ['', '', '+'], $photoData);
                $decodedPhoto = base64_decode($photoData);
                $filename = uniqid() . '.jpg';
                $uploadsDir = $this->getParameter('kernel.project_dir') . '/public/uploads/';
                if (!is_dir($uploadsDir))
                    mkdir($uploadsDir, 0777, true);
                file_put_contents($uploadsDir . $filename, $decodedPhoto);
                $user->setPhotoProfil($filename);
            }

            $entityManager->flush();
            $this->addFlash('success', 'Profil mis à jour avec succès.');
            return $this->redirectToRoute('app_home');
        }

        return $this->render('admin/profile.html.twig', [
            'admin' => $user,
            'error' => $error,
            'success' => $success,
        ]);
    }
}