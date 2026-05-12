<?php

namespace App\Controller\Boutique\Client;

use App\Controller\Shared\SessionControllerTrait;
use App\Entity\Boutique\Commande;
use App\Entity\Boutique\LigneCommande;
use App\Entity\Boutique\Materiel;
use App\Entity\Utilisateur\User;
use App\Form\Boutique\CommandeType;
use App\Repository\Boutique\CategorieRepository;
use App\Repository\Boutique\CommandeRepository;
use App\Repository\Boutique\MaterielRepository;
use App\Repository\Utilisateur\UserRepository;
use App\Security\SessionAuth;
use App\Service\Boutique\BoutiqueCartRules;
use App\Service\Boutique\CommandeStockManager;
use App\Service\Boutique\OrderPdfGenerator;
use App\Service\Boutique\StripeCheckoutService;
use App\Form\Validation\Boutique\CommandeQuantityInput;
use App\Form\Validation\AttributeValidator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[Route('/boutique')]
final class BoutiqueController extends AbstractController
{
    use SessionControllerTrait;

    private const PENDING_STRIPE_ORDERS_SESSION_KEY = 'boutique_pending_stripe_orders';

    public function __construct(
        private readonly SessionAuth $legacyAuth
    ) {
        $this->legacyAuth->ensureStarted();
    }

    /**
     * Quantité issue du POST panier (entier) → quantité effective appliquée (minimum 1).
     */
    public static function resolveCartAddQuantity(int $requestQuantity): int
    {
        return max(1, $requestQuantity);
    }

    #[Route('', name: 'app_boutique_client_index', methods: ['GET'])]
    public function index(
        Request $request,
        MaterielRepository $materielRepository,
        CategorieRepository $categorieRepository,
    ): Response {
        $search = trim((string) $request->query->get('search', ''));
        $idsParam = trim((string) $request->query->get('ids', ''));
        $ids = null;
        if ($idsParam !== '') {
            $ids = array_values(array_unique(array_filter(array_map('intval', preg_split('/\s*,\s*/', $idsParam) ?: []), static fn (int $id): bool => $id > 0)));
        }
        $categoryId = $this->parsePositiveIntQueryValue($request->query->get('category'));
        $categorie = $categoryId > 0 ? $categorieRepository->find($categoryId) : null;

        return $this->render('boutique/client/index.html.twig', [
            'products' => $materielRepository->findByFilters($search ?: null, $categorie, true, $ids),
            'categories' => $categorieRepository->findAllAlphabetical(),
            'cart_count' => $this->getCartCount($request),
            'public_base_url' => $this->resolvePublicBaseUrl($request),
            'filters' => [
                'search' => $search,
                'category' => $categoryId,
                'ids' => $idsParam,
            ],
        ]);
    }

    #[Route('/produit/{id}', name: 'app_boutique_client_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Request $request, Materiel $materiel): Response
    {
        return $this->render('boutique/client/show.html.twig', [
            'product' => $materiel,
            'cart_count' => $this->getCartCount($request),
            'public_base_url' => $this->resolvePublicBaseUrl($request),
        ]);
    }

    #[Route('/produit/{id}/panier', name: 'app_boutique_client_cart_add', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function addToCart(Request $request, Materiel $materiel): Response
    {
        if (!$this->isCsrfTokenValid('cart_add_'.$materiel->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Action panier invalide.');

            return $this->redirectToRoute('app_boutique_client_show', ['id' => $materiel->getId()]);
        }

        $quantity = self::resolveCartAddQuantity($request->request->getInt('quantity', 1));
        $cart = $this->getCart($request);
        $currentQuantity = (int) ($cart[$materiel->getId()] ?? 0);
        $available = max(0, (int) $materiel->getQuantite());

        if (!BoutiqueCartRules::canAddMaterielToCart($materiel, $quantity, $currentQuantity)) {
            if (!$materiel->isDisponible()) {
                $this->addFlash('error', 'Ce produit est actuellement indisponible.');
            } elseif ($quantity > $available) {
                $this->addFlash('error', 'Quantite demandee superieure au stock disponible.');
            } else {
                $this->addFlash('error', 'Le panier depasse le stock disponible pour ce produit.');
            }

            return $this->redirectToRoute('app_boutique_client_show', ['id' => $materiel->getId()]);
        }

        $nextQuantity = $currentQuantity + $quantity;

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

    #[Route('/produit/{id}/commander', name: 'app_boutique_client_order', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function order(
        Request $request,
        Materiel $materiel,
        UserRepository $userRepository,
        EntityManagerInterface $entityManager,
        SessionAuth $legacyAuth,
        CommandeStockManager $commandeStockManager,
        StripeCheckoutService $stripeCheckoutService,
    ): Response {
        if ($response = $this->requireLegacyLogin($legacyAuth, $request)) {
            return $response;
        }

        $user = $this->getLegacyAuthenticatedUser($legacyAuth, $userRepository);
        if (!$user instanceof User) {
            return $this->redirect($legacyAuth->getLoginUrl($request->getRequestUri()));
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
            $quantityInput = new CommandeQuantityInput(
                $form->get('quantity')->getData(),
                (int) $materiel->getQuantite()
            );
            $validationError = AttributeValidator::firstError($quantityInput);
            if (null !== $validationError) {
                $form->get('quantity')->addError(new FormError($validationError));
            } else {
                $quantity = (int) $quantityInput->quantity;
                $lineItems = [[
                    'product' => $materiel,
                    'name' => (string) $materiel->getNom(),
                    'quantity' => $quantity,
                    'unit_price' => (float) $materiel->getPrix(),
                ]];

                if ($this->isCardPayment($commande)) {
                    if (!$stripeCheckoutService->isConfigured() && !$stripeCheckoutService->isSimulationMode()) {
                        $form->get('modePaiement')->addError(new FormError('Le paiement Stripe n\'est pas configure. Ajoutez STRIPE_SECRET_KEY dans votre configuration.'));
                    } else {
                        try {
                            return $this->redirectToStripeCheckout(
                                $request,
                                $commande,
                                $lineItems,
                                $stripeCheckoutService,
                                'app_boutique_client_show',
                                ['id' => $materiel->getId()]
                            );
                        } catch (\Throwable $exception) {
                            $form->addError(new FormError('Impossible d\'initialiser le paiement Stripe: '.$exception->getMessage()));
                        }
                    }
                } else {
                    $this->attachOrderLines($commande, $lineItems);

                    try {
                        $this->finalizeOrder($commande, $user, $commandeStockManager, $entityManager);
                        $this->addFlash('success', 'Commande enregistree avec succes.');

                        return $this->redirectToRoute('app_boutique_client_history');
                    } catch (\RuntimeException $exception) {
                        $form->get('quantity')->addError(new FormError($exception->getMessage()));
                    }
                }
            }
        }

        return $this->render('boutique/client/order.html.twig', [
            'form' => $form,
            'product' => $materiel,
            'cart_count' => $this->getCartCount($request),
        ]);
    }

    #[Route('/checkout', name: 'app_boutique_client_checkout', methods: ['GET', 'POST'])]
    public function checkout(
        Request $request,
        MaterielRepository $materielRepository,
        UserRepository $userRepository,
        EntityManagerInterface $entityManager,
        SessionAuth $legacyAuth,
        CommandeStockManager $commandeStockManager,
        StripeCheckoutService $stripeCheckoutService,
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
            $lineItems = $this->buildCheckoutLineItems($cartData['cart_items']);

            if ($this->isCardPayment($commande)) {
                if (!$stripeCheckoutService->isConfigured() && !$stripeCheckoutService->isSimulationMode()) {
                    $form->get('modePaiement')->addError(new FormError('Le paiement Stripe n\'est pas configure. Ajoutez STRIPE_SECRET_KEY dans votre configuration.'));
                } else {
                    try {
                        return $this->redirectToStripeCheckout(
                            $request,
                            $commande,
                            $lineItems,
                            $stripeCheckoutService,
                            'app_boutique_client_checkout'
                        );
                    } catch (\Throwable $exception) {
                        $form->addError(new FormError('Impossible d\'initialiser le paiement Stripe: '.$exception->getMessage()));
                    }
                }
            } else {
                $this->attachOrderLines($commande, $lineItems);

                try {
                    $this->finalizeOrder($commande, $user, $commandeStockManager, $entityManager);
                    $this->clearCartStorage($request);
                    $this->addFlash('success', 'Commande confirmee avec succes.');

                    return $this->redirectToRoute('app_boutique_client_confirmation', ['id' => $commande->getId()]);
                } catch (\RuntimeException $exception) {
                    $form->addError(new FormError($exception->getMessage()));
                }
            }
        }

        return $this->render('boutique/client/checkout.html.twig', [
            'form' => $form,
            'cart_items' => $cartData['cart_items'],
            'cart_count' => $cartData['cart_count'],
            'cart_total' => $cartData['cart_total'],
            'stripe_currency' => strtoupper($stripeCheckoutService->getCurrency()),
        ]);
    }

    #[Route('/checkout/stripe/success', name: 'app_boutique_client_checkout_stripe_success', methods: ['GET'])]
    public function stripeSuccess(
        Request $request,
        UserRepository $userRepository,
        MaterielRepository $materielRepository,
        EntityManagerInterface $entityManager,
        SessionAuth $legacyAuth,
        CommandeStockManager $commandeStockManager,
        StripeCheckoutService $stripeCheckoutService,
    ): Response {
        if ($response = $this->requireLegacyLogin($legacyAuth, $request)) {
            return $response;
        }

        $user = $this->getLegacyAuthenticatedUser($legacyAuth, $userRepository);
        if (!$user instanceof User) {
            return $this->redirect($legacyAuth->getLoginUrl($request->getRequestUri()));
        }

        $sessionId = trim((string) $request->query->get('session_id', ''));
        if ($sessionId === '') {
            $this->addFlash('error', 'Session Stripe introuvable.');

            return $this->redirectToRoute('app_boutique_client_checkout');
        }

        $pendingOrder = $this->getPendingStripeOrder($request, $sessionId);
        if (null === $pendingOrder) {
            $this->addFlash('error', 'Aucune commande en attente n\'a ete trouvee pour ce paiement.');

            return $this->redirectToRoute('app_boutique_client_history');
        }

        try {
            $stripeSession = $stripeCheckoutService->retrieveCheckoutSession($sessionId);
        } catch (\Throwable $exception) {
            $this->addFlash('error', 'Impossible de verifier le paiement Stripe: '.$exception->getMessage());

            return $this->redirectToRoute('app_boutique_client_checkout');
        }

        if (($stripeSession->payment_status ?? '') !== 'paid') {
            $this->addFlash('error', 'Le paiement par carte n\'a pas ete confirme par Stripe.');

            return $this->redirectToRoute('app_boutique_client_checkout');
        }

        try {
            $commande = $this->buildOrderFromPendingStripeData($pendingOrder, $user, $materielRepository);
            $this->finalizeOrder($commande, $user, $commandeStockManager, $entityManager);

            if (($pendingOrder['clear_cart'] ?? false) === true) {
                $this->clearCartStorage($request);
            }

            $this->removePendingStripeOrder($request, $sessionId);
            $this->addFlash('success', 'Paiement Stripe confirme et commande enregistree avec succes.');

            return $this->redirectToRoute('app_boutique_client_confirmation', ['id' => $commande->getId()]);
        } catch (\RuntimeException $exception) {
            $this->addFlash('error', $exception->getMessage());

            return $this->redirectToRoute('app_boutique_client_checkout');
        }
    }

    #[Route('/checkout/stripe/cancel', name: 'app_boutique_client_checkout_stripe_cancel', methods: ['GET'])]
    public function stripeCancel(Request $request): Response
    {
        $this->addFlash('error', 'Le paiement par carte a ete annule. Votre commande n\'a pas ete validee.');

        return $this->redirectToRoute('app_boutique_client_checkout');
    }

    #[Route('/commande/{id}/confirmation', name: 'app_boutique_client_confirmation', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function confirmation(
        Request $request,
        Commande $commande,
        UserRepository $userRepository,
        SessionAuth $legacyAuth,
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
        ]);
    }

    #[Route('/commande/{id}/pdf', name: 'app_boutique_client_order_pdf', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function downloadOrderPdf(
        Request $request,
        Commande $commande,
        UserRepository $userRepository,
        SessionAuth $legacyAuth,
        OrderPdfGenerator $orderPdfGenerator,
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

        return new Response(
            $orderPdfGenerator->generate($commande),
            Response::HTTP_OK,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => (new ResponseHeaderBag())->makeDisposition(
                    ResponseHeaderBag::DISPOSITION_ATTACHMENT,
                    $orderPdfGenerator->buildFilename($commande)
                ),
            ]
        );
    }

    #[Route('/mes-commandes', name: 'app_boutique_client_history', methods: ['GET'])]
    public function history(
        Request $request,
        UserRepository $userRepository,
        CommandeRepository $commandeRepository,
        SessionAuth $legacyAuth,
    ): Response {
        if ($response = $this->requireLegacyLogin($legacyAuth, $request)) {
            return $response;
        }

        $user = $this->getLegacyAuthenticatedUser($legacyAuth, $userRepository);
        if (!$user instanceof User) {
            return $this->redirect($legacyAuth->getLoginUrl($request->getRequestUri()));
        }

        return $this->render('boutique/client/history.html.twig', [
            'orders' => $commandeRepository->findForUser($user),
            'cart_count' => $this->getCartCount($request),
        ]);
    }

    #[Route('/localisation/recherche', name: 'app_boutique_client_location_search', methods: ['GET'])]
    public function searchLocation(Request $request): JsonResponse
    {
        $query = trim((string) $request->query->get('q', ''));

        if (strlen($query) < 3) {
            return $this->json(['results' => []]);
        }

        $url = 'https://nominatim.openstreetmap.org/search?format=jsonv2&addressdetails=1&limit=5&q='
            .rawurlencode($query);

        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 5,
                'header' => implode("\r\n", [
                    'Accept: application/json',
                    'User-Agent: TuniVoyageSymfony/1.0 (OpenStreetMap autocomplete)',
                    'Referer: '.$request->getSchemeAndHttpHost(),
                ]),
            ],
        ]);

        $response = @file_get_contents($url, false, $context);
        if ($response === false) {
            return $this->json(['results' => []], Response::HTTP_BAD_GATEWAY);
        }

        $decoded = json_decode($response, true);
        if (!is_array($decoded)) {
            return $this->json(['results' => []], Response::HTTP_BAD_GATEWAY);
        }

        $results = [];

        foreach ($decoded as $item) {
            if (!is_array($item)) {
                continue;
            }

            $label = trim((string) ($item['display_name'] ?? ''));
            if ($label === '') {
                continue;
            }

            $results[] = [
                'label' => $label,
                'value' => $label,
                'lat' => isset($item['lat']) ? (string) $item['lat'] : null,
                'lon' => isset($item['lon']) ? (string) $item['lon'] : null,
            ];
        }

        return $this->json(['results' => $results]);
    }

    #[Route('/localisation/reverse', name: 'app_boutique_client_location_reverse', methods: ['GET'])]
    public function reverseLocation(Request $request): JsonResponse
    {
        $lat = filter_var($request->query->get('lat'), FILTER_VALIDATE_FLOAT);
        $lon = filter_var($request->query->get('lon'), FILTER_VALIDATE_FLOAT);

        if (!is_float($lat) || !is_float($lon)) {
            return $this->json(['label' => null], Response::HTTP_BAD_REQUEST);
        }

        $url = 'https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat='
            .rawurlencode((string) $lat)
            .'&lon='
            .rawurlencode((string) $lon);

        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 5,
                'header' => implode("\r\n", [
                    'Accept: application/json',
                    'User-Agent: TuniVoyageSymfony/1.0 (OpenStreetMap reverse geocoding)',
                    'Referer: '.$request->getSchemeAndHttpHost(),
                ]),
            ],
        ]);

        $response = @file_get_contents($url, false, $context);
        if ($response === false) {
            return $this->json(['label' => null], Response::HTTP_BAD_GATEWAY);
        }

        $decoded = json_decode($response, true);
        if (!is_array($decoded)) {
            return $this->json(['label' => null], Response::HTTP_BAD_GATEWAY);
        }

        $label = trim((string) ($decoded['display_name'] ?? ''));

        return $this->json([
            'label' => $label !== '' ? $label : null,
            'lat' => $lat,
            'lon' => $lon,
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

    /**
     * @param array<int, array{product: Materiel, quantity: int, subtotal: float}> $cartItems
     *
     * @return array<int, array{product: Materiel, name: string, quantity: int, unit_price: float}>
     */
    private function buildCheckoutLineItems(array $cartItems): array
    {
        $items = [];

        foreach ($cartItems as $item) {
            $product = $item['product'];
            if (!$product instanceof Materiel) {
                continue;
            }

            $items[] = [
                'product' => $product,
                'name' => (string) $product->getNom(),
                'quantity' => (int) $item['quantity'],
                'unit_price' => (float) $product->getPrix(),
            ];
        }

        return $items;
    }

    private function isCardPayment(Commande $commande): bool
    {
        return strtoupper((string) $commande->getModePaiement()) === 'CB';
    }

    /**
     * @param array<int, array{product: Materiel, name: string, quantity: int, unit_price: float}> $lineItems
     */
    private function attachOrderLines(Commande $commande, array $lineItems): void
    {
        foreach ($lineItems as $item) {
            $product = $item['product'];
            if (!$product instanceof Materiel) {
                continue;
            }

            $ligne = new LigneCommande();
            $ligne->setMateriel($product);
            $ligne->setQuantite((int) $item['quantity']);
            $ligne->setPrixUnitaire((float) $item['unit_price']);
            $commande->addLigne($ligne);
        }
    }

    private function finalizeOrder(
        Commande $commande,
        User $user,
        CommandeStockManager $commandeStockManager,
        EntityManagerInterface $entityManager,
    ): void {
        $commande->setReference($this->generateReference());
        $commande->setDateCommande(new \DateTime());
        $commande->setUser($user);
        $commande->recalculateTotals();

        $commandeStockManager->reserveForOrder($commande);
        $entityManager->persist($commande);
        $entityManager->flush();
    }

    /**
     * @param array<int, array{product: Materiel, name: string, quantity: int, unit_price: float}> $lineItems
     */
    private function redirectToStripeCheckout(
        Request $request,
        Commande $commande,
        array $lineItems,
        StripeCheckoutService $stripeCheckoutService,
        string $cancelRoute,
        array $cancelParameters = [],
    ): Response {
        $successUrl = $this->generateUrl('app_boutique_client_checkout_stripe_success', [], UrlGeneratorInterface::ABSOLUTE_URL)
            .'?session_id={CHECKOUT_SESSION_ID}';
        $cancelUrl = $this->generateUrl($cancelRoute, $cancelParameters, UrlGeneratorInterface::ABSOLUTE_URL);

        $checkoutSession = $stripeCheckoutService->createCheckoutSession(
            $this->toStripeLineItems($lineItems),
            $commande->getEmail(),
            $successUrl,
            $cancelUrl,
            [
                'email' => (string) $commande->getEmail(),
                'mode_paiement' => (string) $commande->getModePaiement(),
            ]
        );

        $this->storePendingStripeOrder($request, (string) $checkoutSession->id, [
            'customer' => [
                'nom' => (string) $commande->getNom(),
                'prenom' => (string) $commande->getPrenom(),
                'cin' => $commande->getCin(),
                'localisation' => (string) $commande->getLocalisation(),
                'telephone' => $commande->getTelephone(),
                'email' => $commande->getEmail(),
                'modePaiement' => (string) $commande->getModePaiement(),
                'fraisLivraison' => (float) $commande->getFraisLivraison(),
            ],
            'items' => $this->serializePendingStripeItems($lineItems),
            'clear_cart' => $cancelRoute === 'app_boutique_client_checkout',
        ]);

        return $this->redirect((string) $checkoutSession->url);
    }

    /**
     * @param array<int, array{product: Materiel, name: string, quantity: int, unit_price: float}> $lineItems
     *
     * @return array<int, array{name: string, quantity: int, unit_price: float}>
     */
    private function toStripeLineItems(array $lineItems): array
    {
        return array_map(static fn (array $item): array => [
            'name' => (string) $item['name'],
            'quantity' => (int) $item['quantity'],
            'unit_price' => (float) $item['unit_price'],
        ], $lineItems);
    }

    /**
     * @param array<int, array{product: Materiel, name: string, quantity: int, unit_price: float}> $lineItems
     *
     * @return array<int, array{product_id: int, name: string, quantity: int, unit_price: float}>
     */
    private function serializePendingStripeItems(array $lineItems): array
    {
        $items = [];

        foreach ($lineItems as $item) {
            $product = $item['product'];
            if (!$product instanceof Materiel || null === $product->getId()) {
                continue;
            }

            $items[] = [
                'product_id' => $product->getId(),
                'name' => (string) $item['name'],
                'quantity' => (int) $item['quantity'],
                'unit_price' => (float) $item['unit_price'],
            ];
        }

        return $items;
    }

    /**
     * @param array<string, mixed> $pendingOrder
     */
    private function buildOrderFromPendingStripeData(
        array $pendingOrder,
        User $user,
        MaterielRepository $materielRepository,
    ): Commande {
        $customer = is_array($pendingOrder['customer'] ?? null) ? $pendingOrder['customer'] : [];
        $rawItems = is_array($pendingOrder['items'] ?? null) ? $pendingOrder['items'] : [];
        $items = [];

        foreach ($rawItems as $rawItem) {
            if (!is_array($rawItem)) {
                continue;
            }

            $productId = filter_var($rawItem['product_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $quantity = filter_var($rawItem['quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

            if (!is_int($productId) || !is_int($quantity)) {
                continue;
            }

            $product = $materielRepository->find($productId);
            if (!$product instanceof Materiel) {
                throw new \RuntimeException('Un produit du paiement Stripe est introuvable.');
            }

            $items[] = [
                'product' => $product,
                'name' => (string) ($rawItem['name'] ?? $product->getNom()),
                'quantity' => $quantity,
                'unit_price' => (float) ($rawItem['unit_price'] ?? $product->getPrix()),
            ];
        }

        if ($items === []) {
            throw new \RuntimeException('La commande Stripe en attente ne contient aucun produit exploitable.');
        }

        $commande = new Commande();
        $commande
            ->setNom((string) ($customer['nom'] ?? 'Client'))
            ->setPrenom((string) ($customer['prenom'] ?? 'TuniVoyage'))
            ->setCin(isset($customer['cin']) ? (int) $customer['cin'] : null)
            ->setLocalisation((string) ($customer['localisation'] ?? ''))
            ->setTelephone(isset($customer['telephone']) ? (string) $customer['telephone'] : null)
            ->setEmail(isset($customer['email']) ? (string) $customer['email'] : null)
            ->setModePaiement(isset($customer['modePaiement']) ? (string) $customer['modePaiement'] : 'CB')
            ->setFraisLivraison(isset($customer['fraisLivraison']) ? (float) $customer['fraisLivraison'] : 0.0);

        $this->attachOrderLines($commande, $items);
        $commande->setUser($user);

        return $commande;
    }

    /**
     * @param array<string, mixed> $orderData
     */
    private function storePendingStripeOrder(Request $request, string $sessionId, array $orderData): void
    {
        $pendingOrders = $request->getSession()->get(self::PENDING_STRIPE_ORDERS_SESSION_KEY, []);
        if (!is_array($pendingOrders)) {
            $pendingOrders = [];
        }

        $pendingOrders[$sessionId] = $orderData;
        $request->getSession()->set(self::PENDING_STRIPE_ORDERS_SESSION_KEY, $pendingOrders);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function getPendingStripeOrder(Request $request, string $sessionId): ?array
    {
        $pendingOrders = $request->getSession()->get(self::PENDING_STRIPE_ORDERS_SESSION_KEY, []);

        if (!is_array($pendingOrders) || !isset($pendingOrders[$sessionId]) || !is_array($pendingOrders[$sessionId])) {
            return null;
        }

        return $pendingOrders[$sessionId];
    }

    private function removePendingStripeOrder(Request $request, string $sessionId): void
    {
        $pendingOrders = $request->getSession()->get(self::PENDING_STRIPE_ORDERS_SESSION_KEY, []);
        if (!is_array($pendingOrders)) {
            return;
        }

        unset($pendingOrders[$sessionId]);
        $request->getSession()->set(self::PENDING_STRIPE_ORDERS_SESSION_KEY, $pendingOrders);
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

    /**
     * @return array<int, int>
     */
    private function getCart(Request $request): array
    {
        $this->legacyAuth->ensureStarted();

        $rawCart = $_SESSION['boutique_cart'] ?? [];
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
        $this->legacyAuth->ensureStarted();
        $_SESSION['boutique_cart'] = $cart;
    }

    private function clearCartStorage(Request $request): void
    {
        $this->legacyAuth->ensureStarted();
        unset($_SESSION['boutique_cart']);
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

    private function resolvePublicBaseUrl(Request $request): string
    {
        $configured = trim((string) ($_ENV['TUNIVOYAGE_PUBLIC_URL'] ?? $_SERVER['TUNIVOYAGE_PUBLIC_URL'] ?? getenv('TUNIVOYAGE_PUBLIC_URL') ?: ''));
        if ($configured !== '') {
            return rtrim($configured, '/');
        }

        $scheme = $request->isSecure() ? 'https' : 'http';
        $host = $request->getHost();
        $port = (int) $request->getPort();

        if (in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            $detectedIp = gethostbyname(gethostname());
            if (filter_var($detectedIp, FILTER_VALIDATE_IP) && !in_array($detectedIp, ['127.0.0.1', '0.0.0.0'], true)) {
                $host = $detectedIp;
            }
        }

        $defaultPort = $scheme === 'https' ? 443 : 80;
        $portPart = $port !== $defaultPort ? ':'.$port : '';

        return sprintf('%s://%s%s', $scheme, $host, $portPart);
    }
    #[Route('/checkout/stripe-mock', name: 'app_boutique_client_checkout_stripe_mock', methods: ['GET'])]
    public function stripeMock(Request $request): Response
    {
        $sessionId = trim((string) $request->query->get('session_id', ''));
        $successUrl = trim((string) $request->query->get('success_url', ''));
        $cancelUrl = trim((string) $request->query->get('cancel_url', ''));

        if ($sessionId === '' || $successUrl === '') {
            return $this->redirectToRoute('app_boutique_client_checkout');
        }

        return $this->render('boutique/client/stripe_mock.html.twig', [
            'session_id' => $sessionId,
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'cart_count' => $this->getCartCount($request),
        ]);
    }
}
