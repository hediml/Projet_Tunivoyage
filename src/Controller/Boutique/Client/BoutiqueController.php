<?php

namespace App\Controller\Boutique\Client;

<<<<<<< HEAD
use App\Controller\Shared\SessionAccessControllerTrait;
use App\Entity\Boutique\Commande;
use App\Entity\Boutique\LigneCommande;
use App\Entity\Boutique\Materiel;
use App\Entity\Utilisateur\User;
=======
use App\Controller\Shared\LegacySessionControllerTrait;
use App\Entity\Boutique\Commande;
use App\Entity\Boutique\LigneCommande;
use App\Entity\Boutique\Materiel;
use App\Entity\User;
>>>>>>> origin/HEDI_WEB1
use App\Form\Boutique\CommandeType;
use App\Repository\Boutique\CategorieRepository;
use App\Repository\Boutique\CommandeRepository;
use App\Repository\Boutique\MaterielRepository;
<<<<<<< HEAD
use App\Service\Boutique\CommandeStockManager;
=======
use App\Repository\UserRepository;
use App\Security\LegacySessionAuth;
use App\Service\Boutique\CommandeStockManager;
use App\Validation\Boutique\CommandeQuantityInput;
use App\Validation\Legacy\LegacyAttributeValidator;
>>>>>>> origin/HEDI_WEB1
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/boutique')]
final class BoutiqueController extends AbstractController
{
<<<<<<< HEAD
    use SessionAccessControllerTrait;
=======
    use LegacySessionControllerTrait;
>>>>>>> origin/HEDI_WEB1

    #[Route('', name: 'app_boutique_client_index', methods: ['GET'])]
    public function index(
        Request $request,
        MaterielRepository $materielRepository,
        CategorieRepository $categorieRepository,
<<<<<<< HEAD
        CommandeRepository $commandeRepository,
=======
>>>>>>> origin/HEDI_WEB1
    ): Response {
        $search = trim((string) $request->query->get('search', ''));
        $categoryId = $this->parsePositiveIntQueryValue($request->query->get('category'));
        $categorie = $categoryId > 0 ? $categorieRepository->find($categoryId) : null;
<<<<<<< HEAD
        $ordersCount = 0;

        $user = $this->getUser();
        if ($user instanceof User) {
            $ordersCount = $commandeRepository->countForUser($user);
        }
=======
>>>>>>> origin/HEDI_WEB1

        return $this->render('boutique/client/index.html.twig', [
            'products' => $materielRepository->findByFilters($search ?: null, $categorie, true),
            'categories' => $categorieRepository->findAllAlphabetical(),
<<<<<<< HEAD
=======
            'cart_count' => $this->getCartCount($request),
>>>>>>> origin/HEDI_WEB1
            'filters' => [
                'search' => $search,
                'category' => $categoryId,
            ],
<<<<<<< HEAD
            'orders_count' => $ordersCount,
=======
>>>>>>> origin/HEDI_WEB1
        ]);
    }

    #[Route('/produit/{id}', name: 'app_boutique_client_show', methods: ['GET'], requirements: ['id' => '\d+'])]
<<<<<<< HEAD
    public function show(Materiel $materiel): Response
    {
        return $this->render('boutique/client/show.html.twig', [
            'product' => $materiel,
        ]);
    }

=======
    public function show(Request $request, Materiel $materiel): Response
    {
        return $this->render('boutique/client/show.html.twig', [
            'product' => $materiel,
            'cart_count' => $this->getCartCount($request),
        ]);
    }

    #[Route('/produit/{id}/panier', name: 'app_boutique_client_cart_add', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function addToCart(Request $request, Materiel $materiel): Response
    {
        if (!$this->isCsrfTokenValid('cart_add_'.$materiel->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Action panier invalide.');

            return $this->redirectToRoute('app_boutique_client_show', ['id' => $materiel->getId()]);
        }

        if (!$materiel->isDisponible()) {
            $this->addFlash('error', 'Ce produit est actuellement indisponible.');

            return $this->redirectToRoute('app_boutique_client_show', ['id' => $materiel->getId()]);
        }

        $quantity = max(1, $request->request->getInt('quantity', 1));
        $available = max(0, (int) $materiel->getQuantite());

        if ($quantity > $available) {
            $this->addFlash('error', 'Quantite demandee superieure au stock disponible.');

            return $this->redirectToRoute('app_boutique_client_show', ['id' => $materiel->getId()]);
        }

        $cart = $this->getCart($request);
        $currentQuantity = (int) ($cart[$materiel->getId()] ?? 0);
        $nextQuantity = $currentQuantity + $quantity;

        if ($nextQuantity > $available) {
            $this->addFlash('error', 'Le panier depasse le stock disponible pour ce produit.');

            return $this->redirectToRoute('app_boutique_client_show', ['id' => $materiel->getId()]);
        }

        $cart[$materiel->getId()] = $nextQuantity;
        $this->saveCart($request, $cart);

        $this->addFlash('success', 'Produit ajoute au panier.');

        $redirectTo = trim((string) $request->request->get('_redirect', ''));

        return $redirectTo !== ''
            ? $this->redirect($redirectTo)
            : $this->redirectToRoute('app_boutique_client_cart');
    }

    #[Route('/panier', name: 'app_boutique_client_cart', methods: ['GET'])]
    public function cart(Request $request, MaterielRepository $materielRepository): Response
    {
        return $this->render('boutique/client/cart.html.twig', $this->buildCartData($request, $materielRepository));
    }

    #[Route('/panier/{id}/quantite', name: 'app_boutique_client_cart_update', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function updateCartItem(Request $request, Materiel $materiel): Response
    {
        if (!$this->isCsrfTokenValid('cart_update_'.$materiel->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Action panier invalide.');

            return $this->redirectToRoute('app_boutique_client_cart');
        }

        $quantity = max(0, $request->request->getInt('quantity', 1));
        $available = max(0, (int) $materiel->getQuantite());
        $cart = $this->getCart($request);

        if ($quantity === 0) {
            unset($cart[$materiel->getId()]);
            $this->saveCart($request, $cart);
            $this->addFlash('success', 'Produit retire du panier.');

            return $this->redirectToRoute('app_boutique_client_cart');
        }

        if ($quantity > $available) {
            $this->addFlash('error', 'Quantite demandee superieure au stock disponible.');

            return $this->redirectToRoute('app_boutique_client_cart');
        }

        $cart[$materiel->getId()] = $quantity;
        $this->saveCart($request, $cart);
        $this->addFlash('success', 'Quantite mise a jour.');

        return $this->redirectToRoute('app_boutique_client_cart');
    }

    #[Route('/panier/{id}/supprimer', name: 'app_boutique_client_cart_remove', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function removeCartItem(Request $request, Materiel $materiel): Response
    {
        if (!$this->isCsrfTokenValid('cart_remove_'.$materiel->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Action panier invalide.');

            return $this->redirectToRoute('app_boutique_client_cart');
        }

        $cart = $this->getCart($request);
        unset($cart[$materiel->getId()]);
        $this->saveCart($request, $cart);

        $this->addFlash('success', 'Produit supprime du panier.');

        return $this->redirectToRoute('app_boutique_client_cart');
    }

    #[Route('/panier/vider', name: 'app_boutique_client_cart_clear', methods: ['POST'])]
    public function clearCart(Request $request): Response
    {
        if (!$this->isCsrfTokenValid('cart_clear', (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Action panier invalide.');

            return $this->redirectToRoute('app_boutique_client_cart');
        }

        $this->clearCartStorage($request);
        $this->addFlash('success', 'Panier vide.');

        return $this->redirectToRoute('app_boutique_client_cart');
    }

>>>>>>> origin/HEDI_WEB1
    #[Route('/produit/{id}/commander', name: 'app_boutique_client_order', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function order(
        Request $request,
        Materiel $materiel,
<<<<<<< HEAD
        EntityManagerInterface $entityManager,
        CommandeStockManager $commandeStockManager,
    ): Response {
        if ($response = $this->requireLogin($request)) {
            return $response;
        }

        $user = $this->getAuthenticatedUser();
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login', ['redirect' => $request->getRequestUri()]);
=======
        UserRepository $userRepository,
        EntityManagerInterface $entityManager,
        LegacySessionAuth $legacyAuth,
        CommandeStockManager $commandeStockManager,
    ): Response {
        if ($response = $this->requireLegacyLogin($legacyAuth, $request)) {
            return $response;
        }

        $user = $this->getLegacyAuthenticatedUser($legacyAuth, $userRepository);
        if (!$user instanceof User) {
            return $this->redirect($legacyAuth->getLoginUrl($request->getRequestUri()));
>>>>>>> origin/HEDI_WEB1
        }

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
<<<<<<< HEAD
            $quantity = max(1, (int) $form->get('quantity')->getData());
            if ($quantity > (int) $materiel->getQuantite()) {
                $form->get('quantity')->addError(new FormError('La quantite demandee depasse le stock disponible.'));
            } else {
=======
            $quantityInput = new CommandeQuantityInput(
                $form->get('quantity')->getData(),
                (int) $materiel->getQuantite()
            );
            $validationError = LegacyAttributeValidator::firstError($quantityInput);
            if (null !== $validationError) {
                $form->get('quantity')->addError(new FormError($validationError));
            } else {
                $quantity = (int) $quantityInput->quantity;
>>>>>>> origin/HEDI_WEB1
                $ligne = new LigneCommande();
                $ligne->setMateriel($materiel);
                $ligne->setQuantite($quantity);
                $ligne->setPrixUnitaire((float) $materiel->getPrix());

                $commande->setReference($this->generateReference());
                $commande->setDateCommande(new \DateTime());
                $commande->setUser($user);
                $commande->addLigne($ligne);
                $commande->recalculateTotals();

                try {
                    $commandeStockManager->reserveForOrder($commande);
                    $entityManager->persist($commande);
                    $entityManager->flush();
                    $this->addFlash('success', 'Commande enregistree avec succes.');

                    return $this->redirectToRoute('app_boutique_client_history');
                } catch (\RuntimeException $exception) {
                    $form->get('quantity')->addError(new FormError($exception->getMessage()));
                }
            }
        }

        return $this->render('boutique/client/order.html.twig', [
            'form' => $form,
            'product' => $materiel,
<<<<<<< HEAD
=======
            'cart_count' => $this->getCartCount($request),
        ]);
    }

    #[Route('/checkout', name: 'app_boutique_client_checkout', methods: ['GET', 'POST'])]
    public function checkout(
        Request $request,
        MaterielRepository $materielRepository,
        UserRepository $userRepository,
        EntityManagerInterface $entityManager,
        LegacySessionAuth $legacyAuth,
        CommandeStockManager $commandeStockManager,
    ): Response {
        if ($response = $this->requireLegacyLogin($legacyAuth, $request)) {
            return $response;
        }

        $user = $this->getLegacyAuthenticatedUser($legacyAuth, $userRepository);
        if (!$user instanceof User) {
            return $this->redirect($legacyAuth->getLoginUrl($request->getRequestUri()));
        }

        $cartData = $this->buildCartData($request, $materielRepository);
        if ($cartData['cart_count'] < 1) {
            $this->addFlash('error', 'Votre panier est vide.');

            return $this->redirectToRoute('app_boutique_client_cart');
        }

        $commande = $this->buildPrefilledOrder($user);
        $form = $this->createForm(CommandeType::class, $commande, [
            'include_quantity' => false,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            foreach ($cartData['cart_items'] as $item) {
                $ligne = new LigneCommande();
                $ligne->setMateriel($item['product']);
                $ligne->setQuantite($item['quantity']);
                $ligne->setPrixUnitaire((float) $item['product']->getPrix());
                $commande->addLigne($ligne);
            }

            $commande->setReference($this->generateReference());
            $commande->setDateCommande(new \DateTime());
            $commande->setUser($user);
            $commande->recalculateTotals();

            try {
                $commandeStockManager->reserveForOrder($commande);
                $entityManager->persist($commande);
                $entityManager->flush();
                $this->clearCartStorage($request);
                $this->addFlash('success', 'Commande confirmee avec succes.');

                return $this->redirectToRoute('app_boutique_client_confirmation', ['id' => $commande->getId()]);
            } catch (\RuntimeException $exception) {
                $form->addError(new FormError($exception->getMessage()));
            }
        }

        return $this->render('boutique/client/checkout.html.twig', [
            'form' => $form,
            'cart_items' => $cartData['cart_items'],
            'cart_count' => $cartData['cart_count'],
            'cart_total' => $cartData['cart_total'],
        ]);
    }

    #[Route('/commande/{id}/confirmation', name: 'app_boutique_client_confirmation', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function confirmation(
        Request $request,
        Commande $commande,
        UserRepository $userRepository,
        LegacySessionAuth $legacyAuth,
    ): Response {
        if ($response = $this->requireLegacyLogin($legacyAuth, $request)) {
            return $response;
        }

        $user = $this->getLegacyAuthenticatedUser($legacyAuth, $userRepository);
        if (!$user instanceof User) {
            return $this->redirect($legacyAuth->getLoginUrl($request->getRequestUri()));
        }

        if (!$this->canAccessOrder($commande, $user)) {
            throw $this->createAccessDeniedException('Commande inaccessible.');
        }

        return $this->render('boutique/client/confirmation.html.twig', [
            'order' => $commande,
            'cart_count' => $this->getCartCount($request),
>>>>>>> origin/HEDI_WEB1
        ]);
    }

    #[Route('/mes-commandes', name: 'app_boutique_client_history', methods: ['GET'])]
    public function history(
        Request $request,
<<<<<<< HEAD
        CommandeRepository $commandeRepository
    ): Response {
        if ($response = $this->requireLogin($request)) {
            return $response;
        }

        $user = $this->getAuthenticatedUser();
        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login', ['redirect' => $request->getRequestUri()]);
=======
        UserRepository $userRepository,
        CommandeRepository $commandeRepository,
        LegacySessionAuth $legacyAuth,
    ): Response {
        if ($response = $this->requireLegacyLogin($legacyAuth, $request)) {
            return $response;
        }

        $user = $this->getLegacyAuthenticatedUser($legacyAuth, $userRepository);
        if (!$user instanceof User) {
            return $this->redirect($legacyAuth->getLoginUrl($request->getRequestUri()));
>>>>>>> origin/HEDI_WEB1
        }

        return $this->render('boutique/client/history.html.twig', [
            'orders' => $commandeRepository->findForUser($user),
<<<<<<< HEAD
=======
            'cart_count' => $this->getCartCount($request),
>>>>>>> origin/HEDI_WEB1
        ]);
    }

    private function generateReference(): string
    {
        return sprintf('CMD-%s-%04d', date('YmdHis'), random_int(1000, 9999));
    }

    private function buildPrefilledOrder(User $user): Commande
    {
        $commande = new Commande();
        $username = trim((string) $user->getUsername());
        $parts = preg_split('/\s+/', $username) ?: [];
        $nom = $parts[0] ?? ($username !== '' ? $username : 'Client');
        $prenom = trim(implode(' ', array_slice($parts, 1)));

        $commande->setNom($nom);
        $commande->setPrenom($prenom !== '' ? $prenom : 'TuniVoyage');
        $commande->setEmail((string) $user->getEmail());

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
<<<<<<< HEAD
=======

    /**
     * @return array<int, int>
     */
    private function getCart(Request $request): array
    {
        $rawCart = $request->getSession()->get('boutique_cart', []);
        if (!is_array($rawCart)) {
            return [];
        }

        $cart = [];
        foreach ($rawCart as $productId => $quantity) {
            $id = filter_var($productId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $qty = filter_var($quantity, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

            if (is_int($id) && is_int($qty)) {
                $cart[$id] = $qty;
            }
        }

        return $cart;
    }

    /**
     * @param array<int, int> $cart
     */
    private function saveCart(Request $request, array $cart): void
    {
        $request->getSession()->set('boutique_cart', $cart);
    }

    private function clearCartStorage(Request $request): void
    {
        $request->getSession()->remove('boutique_cart');
    }

    private function getCartCount(Request $request): int
    {
        return array_sum($this->getCart($request));
    }

    /**
     * @return array{cart_items: array<int, array{product: Materiel, quantity: int, subtotal: float}>, cart_count: int, cart_total: float}
     */
    private function buildCartData(Request $request, MaterielRepository $materielRepository): array
    {
        $cart = $this->getCart($request);
        if ($cart === []) {
            return [
                'cart_items' => [],
                'cart_count' => 0,
                'cart_total' => 0.0,
            ];
        }

        $products = $materielRepository->findBy(['id' => array_keys($cart)]);
        $productsById = [];
        foreach ($products as $product) {
            if ($product instanceof Materiel && null !== $product->getId()) {
                $productsById[$product->getId()] = $product;
            }
        }

        $items = [];
        $count = 0;
        $total = 0.0;
        $cartChanged = false;

        foreach ($cart as $productId => $quantity) {
            $product = $productsById[$productId] ?? null;
            if (!$product instanceof Materiel) {
                unset($cart[$productId]);
                $cartChanged = true;

                continue;
            }

            $available = max(0, (int) $product->getQuantite());
            if ($available < 1) {
                unset($cart[$productId]);
                $cartChanged = true;

                continue;
            }

            $safeQuantity = min($quantity, $available);
            if ($safeQuantity !== $quantity) {
                $cart[$productId] = $safeQuantity;
                $cartChanged = true;
            }

            $subtotal = round(((float) $product->getPrix()) * $safeQuantity, 2);

            $items[] = [
                'product' => $product,
                'quantity' => $safeQuantity,
                'subtotal' => $subtotal,
            ];

            $count += $safeQuantity;
            $total += $subtotal;
        }

        if ($cartChanged) {
            $this->saveCart($request, $cart);
        }

        return [
            'cart_items' => $items,
            'cart_count' => $count,
            'cart_total' => round($total, 2),
        ];
    }

    private function canAccessOrder(Commande $commande, User $user): bool
    {
        $owner = $commande->getUser();
        if ($owner instanceof User && $owner->getId() === $user->getId()) {
            return true;
        }

        return strtolower((string) $commande->getEmail()) === strtolower((string) $user->getEmail());
    }
>>>>>>> origin/HEDI_WEB1
}
