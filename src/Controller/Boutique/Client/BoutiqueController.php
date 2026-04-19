<?php

namespace App\Controller\Boutique\Client;

use App\Controller\Shared\SessionAccessControllerTrait;
use App\Entity\Boutique\Commande;
use App\Entity\Boutique\LigneCommande;
use App\Entity\Boutique\Materiel;
use App\Entity\Utilisateur\User;
use App\Form\Boutique\CommandeType;
use App\Repository\Boutique\CategorieRepository;
use App\Repository\Boutique\CommandeRepository;
use App\Repository\Boutique\MaterielRepository;
use App\Service\Boutique\CommandeStockManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/boutique')]
final class BoutiqueController extends AbstractController
{
    use SessionAccessControllerTrait;

    #[Route('', name: 'app_boutique_client_index', methods: ['GET'])]
    public function index(
        Request $request,
        MaterielRepository $materielRepository,
        CategorieRepository $categorieRepository,
        CommandeRepository $commandeRepository,
    ): Response {
        $search = trim((string) $request->query->get('search', ''));
        $categoryId = $this->parsePositiveIntQueryValue($request->query->get('category'));
        $categorie = $categoryId > 0 ? $categorieRepository->find($categoryId) : null;
        $ordersCount = 0;

        $user = $this->getUser();
        if ($user instanceof User) {
            $ordersCount = $commandeRepository->countForUser($user);
        }

        return $this->render('boutique/client/index.html.twig', [
            'products' => $materielRepository->findByFilters($search ?: null, $categorie, true),
            'categories' => $categorieRepository->findAllAlphabetical(),
            'filters' => [
                'search' => $search,
                'category' => $categoryId,
            ],
            'orders_count' => $ordersCount,
        ]);
    }

    #[Route('/produit/{id}', name: 'app_boutique_client_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Materiel $materiel): Response
    {
        return $this->render('boutique/client/show.html.twig', [
            'product' => $materiel,
        ]);
    }

    #[Route('/produit/{id}/commander', name: 'app_boutique_client_order', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function order(
        Request $request,
        Materiel $materiel,
        EntityManagerInterface $entityManager,
        CommandeStockManager $commandeStockManager,
    ): Response {
        $user = $this->getAuthenticatedUser();
        // Allow guest checkout

        if (!$materiel->isDisponible()) {
            $this->addFlash('error', 'Ce produit est actuellement indisponible.');

            return $this->redirectToRoute('app_boutique_client_show', ['id' => $materiel->getId()]);
        }

        $commande = $this->buildPrefilledOrder($user);
        $form = $this->createForm(CommandeType::class, $commande, [
            'include_quantity' => true,
            'quantity' => 1,
            'quantity_max' => max(1, (int) $materiel->getQuantite()),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $quantity = max(1, (int) $form->get('quantity')->getData());
            if ($quantity > (int) $materiel->getQuantite()) {
                $form->get('quantity')->addError(new FormError('La quantite demandee depasse le stock disponible.'));
            } else {
                $ligne = new LigneCommande();
                $ligne->setMateriel($materiel);
                $ligne->setQuantite($quantity);
                $ligne->setPrixUnitaire((float) $materiel->getPrix());

                $commande->setReference($this->generateReference());
                $commande->setDateCommande(new \DateTime());
                if ($user instanceof User) {
                    $commande->setUser($user);
                }
                $commande->addLigne($ligne);
                $commande->recalculateTotals();

                try {
                    $commandeStockManager->reserveForOrder($commande);
                    $entityManager->persist($commande);
                    $entityManager->flush();
                    $this->addFlash('success', 'Commande enregistree avec succes.');

                    // Need to check where to redirect, maybe index or user history?
                    if ($user instanceof User) {
                        return $this->redirectToRoute('app_boutique_client_history');
                    } else {
                        return $this->redirectToRoute('app_boutique_client_index');
                    }
                } catch (\RuntimeException $exception) {
                    $form->get('quantity')->addError(new FormError($exception->getMessage()));
                }
            }
        }

        return $this->render('boutique/client/checkout.html.twig', [
            'form' => $form,
            'product' => $materiel,
        ]);
    }

    #[Route('/mes-commandes', name: 'app_boutique_client_history', methods: ['GET'])]
    public function history(
        Request $request,
        CommandeRepository $commandeRepository
    ): Response {
        if ($response = $this->requireLogin($request)) {
            return $response;
        }

        $user = $this->getAuthenticatedUser();
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login', ['redirect' => $request->getRequestUri()]);
        }

        return $this->render('boutique/client/history.html.twig', [
            'orders' => $commandeRepository->findForUser($user),
        ]);
    }

    private function generateReference(): string
    {
        return sprintf('CMD-%s-%04d', date('YmdHis'), random_int(1000, 9999));
    }

    private function buildPrefilledOrder(?User $user): Commande
    {
        $commande = new Commande();
        if ($user !== null) {
            $username = trim((string) $user->getUsername());
            $parts = preg_split('/\s+/', $username) ?: [];
            $nom = $parts[0] ?? ($username !== '' ? $username : 'Client');
            $prenom = trim(implode(' ', array_slice($parts, 1)));

            $commande->setNom($nom);
            $commande->setPrenom($prenom !== '' ? $prenom : 'TuniVoyage');
            $commande->setEmail((string) $user->getEmail());
        } else {
            $commande->setNom('Client');
            $commande->setPrenom('Visiteur');
            $commande->setEmail('');
        }

        return $commande;
    }

    private function parsePositiveIntQueryValue(mixed $value): int
    {
        if (!is_scalar($value) && null !== $value) {
            return 0;
        }

        $filtered = filter_var(
            (string) ($value ?? ''),
            FILTER_VALIDATE_INT,
            [
                'flags' => FILTER_NULL_ON_FAILURE,
                'options' => ['min_range' => 1],
            ]
        );

        return is_int($filtered) ? $filtered : 0;
    }
}
