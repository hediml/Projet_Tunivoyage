<?php

namespace App\Controller\Admin\Utilisateur;

use App\Controller\Shared\SessionControllerTrait;
use App\Entity\Utilisateur\User;
use App\Form\Utilisateur\UserType;
use App\Repository\Utilisateur\UserRepository;
use App\Security\SessionAuth;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\UX\Chartjs\Builder\ChartBuilderInterface;
use Symfony\UX\Chartjs\Model\Chart;

#[Route('/admin/user')]
final class UserController extends AbstractController
{
    use SessionControllerTrait;

    #[Route('', name: 'app_admin_user_index', methods: ['GET'])]
    public function index(
        Request $request,
        UserRepository $userRepository,
        SessionAuth $legacyAuth
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        return $this->render('admin/utilisateur/index.html.twig', [
            'users' => $userRepository->findBy([], ['id' => 'DESC']),
        ]);
    }

    #[Route('/new', name: 'app_admin_user_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        SessionAuth $legacyAuth
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        $user = new User();
        $form = $this->createForm(UserType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($user);
            $entityManager->flush();
            $this->addFlash('success', 'Utilisateur ajoute avec succes.');

            return $this->redirectToRoute('app_admin_user_index');
        }

        return $this->render('admin/utilisateur/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_admin_user_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        User $user,
        EntityManagerInterface $entityManager,
        SessionAuth $legacyAuth
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        $form = $this->createForm(UserType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Utilisateur modifie avec succes.');

            return $this->redirectToRoute('app_admin_user_index');
        }

        return $this->render('admin/utilisateur/edit.html.twig', [
            'form' => $form,
            'user_entity' => $user,
        ]);
    }

    #[Route('/{id}', name: 'app_admin_user_delete', methods: ['POST'])]
    public function delete(
        Request $request,
        User $user,
        EntityManagerInterface $entityManager,
        SessionAuth $legacyAuth
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        if ($this->isCsrfTokenValid('delete_user_'.$user->getId(), (string) $request->request->get('_token'))) {
            if ($legacyAuth->getUserId() === $user->getId()) {
                $this->addFlash('error', 'Vous ne pouvez pas supprimer votre propre compte administrateur.');

                return $this->redirectToRoute('app_admin_user_index');
            }

            $entityManager->remove($user);
            $entityManager->flush();
            $this->addFlash('success', 'Utilisateur supprime avec succes.');
        }

        return $this->redirectToRoute('app_admin_user_index');
    }

    #[Route('/graphiques', name: 'app_admin_user_charts', methods: ['GET'])]
    public function charts(
        Request $request,
        UserRepository $userRepository,
        SessionAuth $legacyAuth
    ): Response {
        if ($response = $this->requireLegacyAdmin($legacyAuth, $request)) {
            return $response;
        }

        $totalUsers = $userRepository->count([]);
        $verifiedUsers = $userRepository->count(['isVerified' => 1]);
        $pendingUsers = $totalUsers - $verifiedUsers;

        $roleRows = $userRepository->countByRole();
        $verificationRows = $userRepository->countByVerificationStatus();
        $registrationRows = $userRepository->countByRegistrationMonth();

        return $this->render('admin/utilisateur/charts.html.twig', [
            'total_users' => $totalUsers,
            'verified_users' => $verifiedUsers,
            'pending_users' => $pendingUsers,
            'role_data' => [
                'labels' => array_map(static fn (array $row): string => (string) ($row['label'] ?? 'Unknown'), $roleRows),
                'values' => array_map(static fn (array $row): int => (int) $row['total'], $roleRows),
            ],
            'verification_data' => [
                'labels' => array_map(static fn (array $row): string => (string) ($row['label'] ?? 'Unknown'), $verificationRows),
                'values' => array_map(static fn (array $row): int => (int) $row['total'], $verificationRows),
            ],
            'registration_data' => [
                'labels' => array_map(static fn (array $row): string => (string) $row['label'], $registrationRows),
                'values' => array_map(static fn (array $row): int => (int) $row['total'], $registrationRows),
            ],
        ]);
    }
}
