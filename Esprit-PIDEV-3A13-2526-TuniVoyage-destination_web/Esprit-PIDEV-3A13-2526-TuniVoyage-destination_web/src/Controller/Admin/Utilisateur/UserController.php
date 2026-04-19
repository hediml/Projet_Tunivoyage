<?php

namespace App\Controller\Admin\Utilisateur;

use App\Controller\Shared\LegacySessionControllerTrait;
use App\Entity\User;
use App\Form\UserType;
use App\Repository\UserRepository;
use App\Security\LegacySessionAuth;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/user')]
final class UserController extends AbstractController
{
    use LegacySessionControllerTrait;

    #[Route('', name: 'app_admin_user_index', methods: ['GET'])]
    public function index(
        Request $request,
        UserRepository $userRepository,
        LegacySessionAuth $legacyAuth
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
        LegacySessionAuth $legacyAuth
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
        LegacySessionAuth $legacyAuth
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
        LegacySessionAuth $legacyAuth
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
}
