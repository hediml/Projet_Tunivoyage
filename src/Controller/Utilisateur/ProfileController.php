<?php

namespace App\Controller\Utilisateur;

use App\Entity\Utilisateur\User;
use App\Form\Utilisateur\ProfileType;
use App\Repository\AvisRepository;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Component\HttpFoundation\File\Exception\FileException;

#[Route('/profile')]
class ProfileController extends AbstractController
{
    #[Route('/', name: 'app_profile_show', methods: ['GET', 'POST'])]
    public function show(
        Request $request,
        EntityManagerInterface $entityManager,
        ReservationRepository $resRepo,
        AvisRepository $avisRepo,
        SluggerInterface $slugger
    ): Response {
        /** @var User $user */
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        $form = $this->createForm(ProfileType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $photoFile = $form->get('photo_file')->getData();
            if ($photoFile) {
                $newFilename = uniqid() . '.' . $photoFile->guessExtension();
                try {
                    $photoFile->move(
                        $this->getParameter('kernel.project_dir') . '/public/tunivoyage_uploads/profiles',
                        $newFilename
                    );
                    $user->setPhotoProfil('tunivoyage_uploads/profiles/' . $newFilename);
                } catch (FileException $e) {
                }
            }
            $entityManager->flush();
            $this->addFlash('success', 'Profil mis à jour !');
            return $this->redirectToRoute('app_profile_show');
        }

        $reservations = $resRepo->findBy(['userId' => $user->getId()], ['dateReservation' => 'DESC']);
        $avis = $avisRepo->findBy(['user' => $user], ['createdAt' => 'DESC']);

        $totalNotes = 0;
        foreach ($avis as $a)
            $totalNotes += $a->getNote();
        $avg = count($avis) > 0 ? round($totalNotes / count($avis), 1) : 0;

        return $this->render('utilisateur/client_profile.html.twig', [
            'user' => $user,
            'form' => $form->createView(),
            'reservations' => $reservations,
            'avis' => $avis,
            'stats' => [
                'reservations' => count($reservations),
                'avis' => count($avis),
                'average_given' => $avg
            ]
        ]);
    }

}

