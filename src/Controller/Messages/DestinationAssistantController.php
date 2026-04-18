<?php

namespace App\Controller\Messages;

use App\Entity\Boutique\Materiel;
use App\Entity\Destination\Destination;
use App\Entity\Utilisateur\User;
use App\Repository\Boutique\MaterielRepository;
use App\Repository\DestinationRepository;
use App\Service\AI\GroqAiService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class DestinationAssistantController extends AbstractController
{
    private const LEGACY_SESSION_KEY = 'destination_assistant_history';
    private const CONVERSATIONS_SESSION_KEY = 'destination_assistant_conversations';
    private const ACTIVE_CONVERSATION_SESSION_KEY = 'destination_assistant_active_conversation_id';
    private const MAX_HISTORY_ITEMS = 20;
    private const MAX_CONVERSATIONS = 12;

    private const FEATURE_KEYWORDS = [
        'fonctionnalite', 'fonctionnalites', 'fonction', 'fonctions', 'module', 'modules',
        'service', 'services', 'application', 'plateforme', 'site', 'comment fonctionne',
        'comment marche', 'a quoi sert', 'decrire', 'description', 'forum', 'messages',
        'reclamation', 'reclamations', 'profil', 'calendrier', 'accueil',
    ];

    private const GREETING_KEYWORDS = [
        'bonjour', 'bonsoir', 'salut', 'hello', 'merci', 'thanks',
    ];

    private const SCOPE_KEYWORDS = [
        'qui es tu', 'que peux tu faire', 'tu peux faire', 'comment tu aides',
        'comment tu peux aider', 'help', 'aide', 'tuni-bot',
    ];

    private const TUNISIA_KEYWORDS = [
        'tunisie', 'tunis', 'tunisien', 'tunisienne', 'tunisiennes', 'tunisiens',
    ];

    private const DESTINATION_QUERY_KEYWORDS = [
        'destination', 'destinations', 'voyage', 'voyages', 'ville', 'region', 'circuit',
        'sejour', 'trip', 'trips',
    ];

    private const PRODUCT_QUERY_KEYWORDS = [
        'produit', 'produits', 'materiel', 'materiaux', 'boutique', 'shop', 'stock',
        'prix', 'tarif', 'commander', 'commande', 'categorie',
    ];

    private const APP_FEATURES = [
        [
            'label' => 'Accueil',
            'description' => 'voir un apercu rapide de TuniVoyage et acceder aux sections principales.',
            'keywords' => ['accueil', 'home'],
        ],
        [
            'label' => 'Destinations',
            'description' => 'consulter les destinations disponibles, leurs details et les informations de voyage.',
            'keywords' => ['destination', 'destinations', 'voyage', 'voyages'],
        ],
        [
            'label' => 'Reservations',
            'description' => 'reserver une destination et suivre vos demandes de voyage.',
            'keywords' => ['reservation', 'reservations', 'reserver'],
        ],
        [
            'label' => 'Calendrier',
            'description' => 'voir les voyages programmes dans le temps.',
            'keywords' => ['calendrier'],
        ],
        [
            'label' => 'Boutique',
            'description' => 'parcourir les produits disponibles, verifier le stock et commander.',
            'keywords' => ['boutique', 'produit', 'produits', 'materiel'],
        ],
        [
            'label' => 'Forum',
            'description' => 'echanger avec la communaute autour des voyages et experiences.',
            'keywords' => ['forum'],
        ],
        [
            'label' => 'Messages',
            'description' => 'discuter avec d autres utilisateurs en conversation privee.',
            'keywords' => ['message', 'messages', 'chat'],
        ],
        [
            'label' => 'Tuni-Bot',
            'description' => 'ouvrir un assistant separe pour explorer la Tunisie, les destinations, la boutique et les fonctionnalites.',
            'keywords' => ['tuni-bot', 'assistant', 'bot'],
        ],
        [
            'label' => 'Reclamations',
            'description' => 'soumettre et suivre une reclamation client.',
            'keywords' => ['reclamation', 'reclamations'],
        ],
        [
            'label' => 'Mon profil',
            'description' => 'consulter vos informations personnelles et votre espace utilisateur.',
            'keywords' => ['profil', 'compte'],
        ],
    ];

    public function __construct(
        private readonly GroqAiService $groqAiService,
    ) {
    }

    #[Route('/tuni-bot', name: 'app_tuni_bot_index', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function index(
        Request $request,
        SessionInterface $session,
        #[CurrentUser] ?User $viewer,
    ): Response {
        if (!$viewer instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        $conversations = $this->readConversations($session, $viewer->getUsername());
        if ($conversations === []) {
            $conversation = $this->createConversation($viewer->getUsername());
            $conversations = [$conversation];
        }

        $requestedConversationId = trim((string) $request->query->get('chat', ''));
        $storedConversationId = trim((string) $session->get(self::ACTIVE_CONVERSATION_SESSION_KEY, ''));
        $activeConversationId = $this->resolveConversationId($conversations, $requestedConversationId, $storedConversationId);
        $activeConversationIndex = $this->findConversationIndex($conversations, $activeConversationId);
        $activeConversation = $conversations[$activeConversationIndex];

        $this->storeConversations($session, $conversations, $activeConversationId);

        return $this->render('tuni_bot/index.html.twig', [
            'assistant_messages' => $activeConversation['messages'],
            'active_conversation_id' => $activeConversationId,
            'current_conversation' => $this->buildConversationSummary($activeConversation),
            'chat_history' => $this->buildConversationSummaries($conversations),
        ]);
    }

    #[Route('/messages/destination-assistant', name: 'app_messages_destination_assistant_redirect', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function legacyIndex(): Response
    {
        return $this->redirectToRoute('app_tuni_bot_index');
    }

    #[Route('/tuni-bot/new', name: 'app_tuni_bot_new', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function newChat(
        Request $request,
        SessionInterface $session,
        #[CurrentUser] ?User $viewer,
    ): Response {
        if (!$viewer instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        if (!$this->isCsrfTokenValid('tuni_bot_new', (string) $request->request->get('_token', ''))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $conversations = $this->readConversations($session, $viewer->getUsername());
        $latestConversation = $conversations[0] ?? null;

        if (is_array($latestConversation) && $this->countConversationUserMessages($latestConversation['messages'] ?? []) === 0) {
            $conversationId = (string) ($latestConversation['id'] ?? '');
            $this->storeConversations($session, $conversations, $conversationId);

            return $this->redirectToRoute('app_tuni_bot_index', ['chat' => $conversationId]);
        }

        $conversation = $this->createConversation($viewer->getUsername());
        array_unshift($conversations, $conversation);
        $this->storeConversations($session, $conversations, $conversation['id']);

        return $this->redirectToRoute('app_tuni_bot_index', ['chat' => $conversation['id']]);
    }

    #[Route('/tuni-bot/ask', name: 'app_tuni_bot_ask', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function ask(
        Request $request,
        DestinationRepository $destinationRepository,
        MaterielRepository $materielRepository,
        SessionInterface $session,
        #[CurrentUser] ?User $viewer,
    ): JsonResponse {
        if (!$viewer instanceof User) {
            return $this->json([
                'success' => false,
                'error' => 'Utilisateur introuvable.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $payload = $this->extractPayload($request);
        if (!$this->isCsrfTokenValid('destination_assistant_ask', (string) ($payload['_token'] ?? ''))) {
            return $this->json([
                'success' => false,
                'error' => 'Jeton CSRF invalide.',
            ], Response::HTTP_FORBIDDEN);
        }

        $message = trim((string) ($payload['message'] ?? ''));
        if ($message === '') {
            return $this->json([
                'success' => false,
                'error' => 'Veuillez ecrire un message.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if (mb_strlen($message) > 500) {
            return $this->json([
                'success' => false,
                'error' => 'Le message ne doit pas depasser 500 caracteres.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $conversationId = trim((string) ($payload['conversation_id'] ?? ''));
        $conversations = $this->readConversations($session, $viewer->getUsername());
        $conversationIndex = $conversationId !== '' ? $this->findConversationIndex($conversations, $conversationId) : null;

        if ($conversationIndex === null) {
            $conversation = $this->createConversation($viewer->getUsername());
            array_unshift($conversations, $conversation);
            $conversationIndex = 0;
            $conversationId = $conversation['id'];
        }

        $conversation = $conversations[$conversationIndex];
        $response = $this->buildTuniBotResponse(
            $message,
            $destinationRepository,
            $materielRepository,
            $viewer->getUsername(),
            is_array($conversation['messages'] ?? null) ? $conversation['messages'] : [],
        );
        $time = (new \DateTimeImmutable())->format('H:i');

        $userMessage = [
            'role' => 'user',
            'content' => $message,
            'time' => $time,
            'destinations' => [],
            'products' => [],
        ];
        $assistantMessage = [
            'role' => 'assistant',
            'content' => $response['reply'],
            'time' => $time,
            'destinations' => $response['destinations'],
            'products' => $response['products'],
        ];

        $conversation['messages'][] = $userMessage;
        $conversation['messages'][] = $assistantMessage;
        $conversation['messages'] = array_slice($conversation['messages'], -self::MAX_HISTORY_ITEMS);
        $conversation['updated_at'] = (new \DateTimeImmutable())->format(\DATE_ATOM);
        $conversation['title'] = $this->buildConversationTitle($conversation['messages']);

        array_splice($conversations, $conversationIndex, 1);
        array_unshift($conversations, $conversation);
        $this->storeConversations($session, $conversations, $conversation['id']);

        $summary = $this->buildConversationSummary($conversation);

        return $this->json([
            'success' => true,
            'user_message' => $userMessage,
            'assistant_message' => $assistantMessage,
            'conversation' => $summary,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function extractPayload(Request $request): array
    {
        $content = trim((string) $request->getContent());
        if ($content !== '') {
            try {
                $decoded = json_decode($content, true, 512, \JSON_THROW_ON_ERROR);

                return is_array($decoded) ? $decoded : [];
            } catch (\JsonException) {
                // Fallback to form payload below.
            }
        }

        return $request->request->all();
    }

    private function buildWelcomeMessage(?string $username = null): string
    {
        $safeUsername = trim((string) $username);
        $intro = $safeUsername !== ''
            ? $safeUsername . ', je suis Tuni-Bot.'
            : 'Je suis Tuni-Bot.';

        return $intro . ' Je reponds uniquement sur la Tunisie, les destinations disponibles, les produits de la boutique et les fonctionnalites de TuniVoyage.';
    }

    /**
     * @return array{reply: string, destinations: array<int, array<string, mixed>>, products: array<int, array<string, mixed>>}
     */
    private function buildTuniBotResponse(
        string $message,
        DestinationRepository $destinationRepository,
        MaterielRepository $materielRepository,
        ?string $username = null,
        array $conversationHistory = [],
    ): array {
        $normalized = $this->normalizeText($message);

        $isGreeting = $this->containsAny($normalized, self::GREETING_KEYWORDS);
        $asksFeatures = $this->containsAny($normalized, self::FEATURE_KEYWORDS);
        $asksScope = $this->containsAny($normalized, self::SCOPE_KEYWORDS)
            || (str_contains($normalized, 'tunivoyage') && !$asksFeatures);
        $mentionsTunisia = $this->containsAny($normalized, self::TUNISIA_KEYWORDS);
        $asksDestinations = $this->containsAny($normalized, self::DESTINATION_QUERY_KEYWORDS);
        $asksProducts = $this->containsAny($normalized, self::PRODUCT_QUERY_KEYWORDS);

        $shouldSearchContent = !$isGreeting && !$asksScope;
        $searchDestinations = $shouldSearchContent && (!$asksProducts || $asksDestinations);
        $searchProducts = $shouldSearchContent && (!$asksDestinations || $asksProducts);
        $useFallbackWhenNoTokenForDestination = $searchDestinations && $asksDestinations && !$asksProducts;
        $useFallbackWhenNoTokenForProducts = $searchProducts && $asksProducts && !$asksDestinations;

        $destinationMatches = $searchDestinations
            ? $destinationRepository->findAssistantMatches($message, 6, $useFallbackWhenNoTokenForDestination)
            : [];
        $productMatches = $searchProducts
            ? $materielRepository->findAssistantMatches($message, 6, $useFallbackWhenNoTokenForProducts)
            : [];

        $hasDestinationMatches = $destinationMatches !== [];
        $hasProductMatches = $productMatches !== [];
        $isAllowed = $isGreeting
            || $asksScope
            || $asksFeatures
            || $mentionsTunisia
            || $asksDestinations
            || $asksProducts
            || $hasDestinationMatches
            || $hasProductMatches;

        if (!$isAllowed) {
            return [
                'reply' => $this->buildOutOfScopeReply(),
                'destinations' => [],
                'products' => [],
            ];
        }

        $sections = [];
        $destinationCards = [];
        $productCards = [];

        if ($isGreeting || $asksScope) {
            $sections[] = $this->buildScopeReply();
        }

        if ($asksFeatures) {
            $sections[] = $this->buildFeaturesReply($normalized);
        }

        $shouldIncludeDestinations = $searchDestinations && !$asksScope && ($hasDestinationMatches || $asksDestinations);
        if ($shouldIncludeDestinations) {
            $destinationCards = $this->createDestinationCards($destinationMatches);
            $sections[] = $this->buildDestinationReply($destinationCards);
        }

        $shouldIncludeProducts = $searchProducts && !$asksScope && ($hasProductMatches || $asksProducts);
        if ($shouldIncludeProducts) {
            $productCards = $this->createProductCards($productMatches);
            $sections[] = $this->buildProductReply($productCards);
        }

        if ($mentionsTunisia && !$hasDestinationMatches && !$hasProductMatches) {
            $sections[] = $this->buildTunisiaReply($normalized);
        }

        if ($sections === []) {
            $sections[] = $this->buildScopeReply();
        }

        $fallbackReply = implode("\n\n", array_values(array_filter($sections)));
        $reply = $this->buildReplyWithAi(
            $message,
            $normalized,
            $fallbackReply,
            $destinationCards,
            $productCards,
            $isGreeting,
            $asksFeatures,
            $asksScope,
            $mentionsTunisia,
            $username,
            $conversationHistory,
        );

        return [
            'reply' => $reply !== '' ? $reply : $fallbackReply,
            'destinations' => $destinationCards,
            'products' => $productCards,
        ];
    }

    private function buildScopeReply(): string
    {
        return implode("\n", [
            'Je suis Tuni-Bot.',
            'Je peux repondre uniquement sur :',
            '- la Tunisie',
            '- les destinations disponibles dans TuniVoyage',
            '- les produits disponibles dans la boutique',
            '- les fonctionnalites de l application TuniVoyage',
            'Exemples : "Quelles destinations sont disponibles a Djerba ?", "Quels produits sont en stock ?", "Quelles sont les fonctionnalites de TuniVoyage ?".',
        ]);
    }

    private function buildOutOfScopeReply(): string
    {
        return 'Je suis Tuni-Bot et je reponds uniquement aux questions sur la Tunisie, les destinations disponibles, la boutique TuniVoyage et les fonctionnalites de l application.';
    }

    private function buildFeaturesReply(string $normalizedMessage): string
    {
        $selectedLabels = $this->resolveFeatureLabels($normalizedMessage);
        $selectedFeatures = array_values(array_filter(
            self::APP_FEATURES,
            fn (array $feature): bool => in_array(
                trim((string) ($feature['label'] ?? '')),
                $selectedLabels,
                true
            )
        ));

        if ($selectedFeatures === []) {
            $selectedFeatures = self::APP_FEATURES;
        }

        $lines = ['Voici les principales fonctionnalites de TuniVoyage :'];

        foreach ($selectedFeatures as $feature) {
            $lines[] = sprintf('- %s : %s', (string) $feature['label'], (string) $feature['description']);
        }

        $lines[] = 'Je peux aussi vous montrer des destinations disponibles ou des produits en boutique.';

        return implode("\n", $lines);
    }

    /**
     * @param array<int, array<string, mixed>> $destinationCards
     */
    private function buildDestinationReply(array $destinationCards): string
    {
        $count = count($destinationCards);

        if ($count === 0) {
            return 'Je n ai pas trouve de destination disponible correspondant a votre demande. Essayez un nom de ville, une region ou un type de voyage.';
        }

        if ($count === 1) {
            $destinationName = (string) ($destinationCards[0]['nom'] ?? 'cette destination');

            return sprintf('J ai trouve %s parmi les destinations disponibles. Vous pouvez consulter le detail ou reserver.', $destinationName);
        }

        return sprintf('J ai trouve %d destinations disponibles qui correspondent a votre demande.', $count);
    }

    /**
     * @param array<int, array<string, mixed>> $productCards
     */
    private function buildProductReply(array $productCards): string
    {
        $count = count($productCards);

        if ($count === 0) {
            return 'Je n ai pas trouve de produit disponible correspondant a votre demande dans la boutique TuniVoyage.';
        }

        if ($count === 1) {
            $productName = (string) ($productCards[0]['nom'] ?? 'ce produit');

            return sprintf('J ai trouve %s dans la boutique TuniVoyage. Vous pouvez consulter sa fiche ou le commander.', $productName);
        }

        return sprintf('J ai trouve %d produits disponibles dans la boutique TuniVoyage.', $count);
    }

    private function buildTunisiaReply(string $normalizedMessage): string
    {
        if ($this->containsAny($normalizedMessage, ['capitale'])) {
            return 'La capitale de la Tunisie est Tunis.';
        }

        if ($this->containsAny($normalizedMessage, ['climat', 'meteo', 'saison', 'quand partir'])) {
            return 'La Tunisie propose un climat mediterraneen au nord et plus aride vers le sud. Le printemps et l automne sont souvent tres agreables pour voyager.';
        }

        if ($this->containsAny($normalizedMessage, ['cuisine', 'gastronomie', 'plat', 'plats', 'manger'])) {
            return 'La cuisine tunisienne est connue notamment pour le couscous, le brik, la harissa, le lablabi et plusieurs specialites regionales.';
        }

        if ($this->containsAny($normalizedMessage, ['culture', 'histoire', 'medina', 'patrimoine', 'tradition', 'traditions'])) {
            return 'La Tunisie se distingue par ses medinas, ses sites antiques, son artisanat et un patrimoine qui melange influences mediterraneennes, arabes et sahariennes.';
        }

        if ($this->containsAny($normalizedMessage, ['plage', 'mer', 'ile', 'iles'])) {
            return 'La Tunisie offre aussi de belles zones cotieres comme Hammamet, Sousse, Monastir ou Djerba.';
        }

        return 'La Tunisie combine mer, desert, villes historiques, culture et artisanat. Sur TuniVoyage, vous pouvez ensuite consulter les destinations disponibles, reserver un voyage ou explorer la boutique.';
    }

    /**
     * @param array<int, array<string, mixed>> $destinationCards
     * @param array<int, array<string, mixed>> $productCards
     * @param array<int, array<string, mixed>> $conversationHistory
     */
    private function buildReplyWithAi(
        string $message,
        string $normalizedMessage,
        string $fallbackReply,
        array $destinationCards,
        array $productCards,
        bool $isGreeting,
        bool $asksFeatures,
        bool $asksScope,
        bool $mentionsTunisia,
        ?string $username,
        array $conversationHistory,
    ): string {
        if (!$this->groqAiService->isConfigured()) {
            return $fallbackReply;
        }

        if ($asksScope) {
            return $fallbackReply;
        }

        $hasCatalogData = $destinationCards !== [] || $productCards !== [];
        $shouldUseAi = $hasCatalogData || $asksFeatures || ($mentionsTunisia && !$isGreeting);
        if (!$shouldUseAi) {
            return $fallbackReply;
        }

        $featureLabels = $asksFeatures ? $this->resolveFeatureLabels($normalizedMessage) : [];

        return $this->groqAiService->composeDestinationAssistantReply(
            message: $message,
            username: $username,
            history: $conversationHistory,
            context: [
                'intent' => [
                    'greeting' => $isGreeting,
                    'asks_features' => $asksFeatures,
                    'mentions_tunisia' => $mentionsTunisia,
                    'has_catalog_data' => $hasCatalogData,
                ],
                'features' => $featureLabels,
                'destinations' => $destinationCards,
                'products' => $productCards,
            ],
            fallbackReply: $fallbackReply,
        );
    }

    /**
     * @return array<int, string>
     */
    private function resolveFeatureLabels(string $normalizedMessage): array
    {
        $selectedFeatures = array_values(array_filter(
            self::APP_FEATURES,
            fn (array $feature): bool => $this->containsAny(
                $normalizedMessage,
                array_map('strval', $feature['keywords'] ?? [])
            )
        ));

        if ($selectedFeatures === []) {
            $selectedFeatures = self::APP_FEATURES;
        }

        $labels = array_map(
            static fn (array $feature): string => trim((string) ($feature['label'] ?? '')),
            $selectedFeatures
        );

        return array_values(array_filter(
            $labels,
            static fn (string $label): bool => $label !== ''
        ));
    }

    /**
     * @param Destination[] $destinations
     * @return array<int, array<string, mixed>>
     */
    private function createDestinationCards(array $destinations): array
    {
        return array_map(function (Destination $destination): array {
            $rawImage = trim((string) $destination->getImage());

            return [
                'id' => (int) $destination->getId(),
                'nom' => trim((string) $destination->getNom()) !== '' ? (string) $destination->getNom() : 'Destination',
                'ville' => trim((string) $destination->getVille()),
                'region' => trim((string) $destination->getRegion()),
                'type' => trim((string) ($destination->getTypeDestination()?->getNom() ?? '')),
                'difficulte' => trim((string) $destination->getDifficulte()),
                'duree' => trim((string) $destination->getDuree()),
                'date_label' => $destination->getDateVoyage()?->format('d/m/Y') ?? 'A definir',
                'description' => $this->shortenText((string) $destination->getDescription(), 140),
                'image' => $rawImage,
                'show_url' => $this->generateUrl('app_client_destination_show', ['id' => $destination->getId()]),
                'reserve_url' => $this->generateUrl('app_client_reservation_new', ['destination' => $destination->getId()]),
            ];
        }, $destinations);
    }

    /**
     * @param Materiel[] $products
     * @return array<int, array<string, mixed>>
     */
    private function createProductCards(array $products): array
    {
        return array_map(function (Materiel $product): array {
            $rawImage = trim((string) $product->getImage());
            $stock = max(0, (int) $product->getQuantite());

            return [
                'id' => (int) $product->getId(),
                'nom' => trim((string) $product->getNom()) !== '' ? (string) $product->getNom() : 'Produit',
                'categorie' => trim((string) ($product->getCategorie()?->getService() ?? '')),
                'description' => $this->shortenText((string) $product->getDescription(), 140),
                'prix_label' => $product->getPrixLabel(),
                'stock_label' => sprintf('%d en stock', $stock),
                'statut' => $product->isDisponible() ? 'Disponible' : 'Indisponible',
                'image' => $rawImage,
                'show_url' => $this->generateUrl('app_boutique_client_show', ['id' => $product->getId()]),
                'order_url' => $this->generateUrl('app_boutique_client_order', ['id' => $product->getId()]),
            ];
        }, $products);
    }

    private function shortenText(string $text, int $maxLength): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags($text)) ?? '');
        if ($text === '' || mb_strlen($text) <= $maxLength) {
            return $text;
        }

        return rtrim(mb_substr($text, 0, $maxLength - 3)) . '...';
    }

    /**
     * @return array<string, mixed>
     */
    private function buildWelcomeEntry(?string $username = null, ?\DateTimeImmutable $createdAt = null): array
    {
        $createdAt ??= new \DateTimeImmutable();

        return [
            'role' => 'assistant',
            'content' => $this->buildWelcomeMessage($username),
            'time' => $createdAt->format('H:i'),
            'destinations' => [],
            'products' => [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function createConversation(?string $username = null): array
    {
        $createdAt = new \DateTimeImmutable();

        return [
            'id' => $this->generateConversationId(),
            'title' => 'Nouveau chat',
            'created_at' => $createdAt->format(\DATE_ATOM),
            'updated_at' => $createdAt->format(\DATE_ATOM),
            'messages' => [$this->buildWelcomeEntry($username, $createdAt)],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function readConversations(SessionInterface $session, ?string $username = null): array
    {
        $rawConversations = $session->get(self::CONVERSATIONS_SESSION_KEY, []);
        $conversations = $this->sanitizeConversations($rawConversations);

        if ($conversations !== []) {
            return $conversations;
        }

        $legacyHistory = $this->readLegacyHistory($session);
        if ($legacyHistory === []) {
            return [];
        }

        $conversation = $this->createConversation($username);
        $conversation['messages'] = array_merge($conversation['messages'], $legacyHistory);
        $conversation['updated_at'] = (new \DateTimeImmutable())->format(\DATE_ATOM);
        $conversation['title'] = $this->buildConversationTitle($conversation['messages']);

        $this->storeConversations($session, [$conversation], $conversation['id']);
        $session->remove(self::LEGACY_SESSION_KEY);

        return [$conversation];
    }

    /**
     * @param mixed $rawConversations
     * @return array<int, array<string, mixed>>
     */
    private function sanitizeConversations(mixed $rawConversations): array
    {
        if (!is_array($rawConversations)) {
            return [];
        }

        $conversations = [];

        foreach ($rawConversations as $rawConversation) {
            if (!is_array($rawConversation)) {
                continue;
            }

            $conversation = $this->sanitizeConversation($rawConversation);
            if ($conversation !== null) {
                $conversations[] = $conversation;
            }
        }

        $this->sortConversations($conversations);

        return array_slice($conversations, 0, self::MAX_CONVERSATIONS);
    }

    /**
     * @param array<string, mixed> $rawConversation
     * @return array<string, mixed>|null
     */
    private function sanitizeConversation(array $rawConversation): ?array
    {
        $id = trim((string) ($rawConversation['id'] ?? ''));
        if ($id === '') {
            return null;
        }

        $messages = $this->sanitizeMessages($rawConversation['messages'] ?? []);
        if ($messages === []) {
            return null;
        }

        $createdAt = $this->normalizeDateTimeString($rawConversation['created_at'] ?? null);
        $updatedAt = $this->normalizeDateTimeString($rawConversation['updated_at'] ?? $createdAt);
        $title = $this->shortenText(trim((string) ($rawConversation['title'] ?? '')), 70);
        if ($title === '') {
            $title = $this->buildConversationTitle($messages);
        }

        return [
            'id' => $id,
            'title' => $title,
            'created_at' => $createdAt,
            'updated_at' => $updatedAt,
            'messages' => $messages,
        ];
    }

    /**
     * @param mixed $rawHistory
     * @return array<int, array<string, mixed>>
     */
    private function sanitizeMessages(mixed $rawHistory): array
    {
        if (!is_array($rawHistory)) {
            return [];
        }

        $history = [];

        foreach ($rawHistory as $entry) {
            if (!is_array($entry)) {
                continue;
            }

            $role = strtolower(trim((string) ($entry['role'] ?? '')));
            $content = trim((string) ($entry['content'] ?? ''));
            $time = trim((string) ($entry['time'] ?? ''));

            if (!in_array($role, ['user', 'assistant'], true) || $content === '') {
                continue;
            }

            $history[] = [
                'role' => $role,
                'content' => $content,
                'time' => $time !== '' ? $time : '--:--',
                'destinations' => $this->sanitizeDestinationCards($entry['destinations'] ?? []),
                'products' => $this->sanitizeProductCards($entry['products'] ?? []),
            ];
        }

        return array_slice($history, -self::MAX_HISTORY_ITEMS);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function readLegacyHistory(SessionInterface $session): array
    {
        return $this->sanitizeMessages($session->get(self::LEGACY_SESSION_KEY, []));
    }

    /**
     * @param array<int, array<string, mixed>> $conversations
     */
    private function storeConversations(
        SessionInterface $session,
        array $conversations,
        ?string $activeConversationId = null,
    ): void {
        $normalized = $this->sanitizeConversations($conversations);

        if ($normalized === []) {
            $session->remove(self::CONVERSATIONS_SESSION_KEY);
            $session->remove(self::ACTIVE_CONVERSATION_SESSION_KEY);

            return;
        }

        $this->sortConversations($normalized);
        $normalized = array_slice($normalized, 0, self::MAX_CONVERSATIONS);

        $session->set(self::CONVERSATIONS_SESSION_KEY, array_map(
            static fn (array $conversation): array => [
                'id' => (string) $conversation['id'],
                'title' => (string) $conversation['title'],
                'created_at' => (string) $conversation['created_at'],
                'updated_at' => (string) $conversation['updated_at'],
                'messages' => array_values($conversation['messages']),
            ],
            $normalized
        ));

        $session->set(
            self::ACTIVE_CONVERSATION_SESSION_KEY,
            $this->resolveConversationId($normalized, trim((string) $activeConversationId), '')
        );
    }

    /**
     * @param array<int, array<string, mixed>> $conversations
     */
    private function sortConversations(array &$conversations): void
    {
        usort(
            $conversations,
            static fn (array $left, array $right): int => strcmp(
                (string) ($right['updated_at'] ?? ''),
                (string) ($left['updated_at'] ?? '')
            )
        );
    }

    /**
     * @param array<int, array<string, mixed>> $conversations
     */
    private function resolveConversationId(
        array $conversations,
        string $requestedConversationId,
        string $storedConversationId,
    ): string {
        if ($requestedConversationId !== '' && $this->findConversationIndex($conversations, $requestedConversationId) !== null) {
            return $requestedConversationId;
        }

        if ($storedConversationId !== '' && $this->findConversationIndex($conversations, $storedConversationId) !== null) {
            return $storedConversationId;
        }

        return (string) ($conversations[0]['id'] ?? '');
    }

    /**
     * @param array<int, array<string, mixed>> $conversations
     */
    private function findConversationIndex(array $conversations, string $conversationId): ?int
    {
        foreach ($conversations as $index => $conversation) {
            if ((string) ($conversation['id'] ?? '') === $conversationId) {
                return $index;
            }
        }

        return null;
    }

    /**
     * @param array<int, array<string, mixed>> $conversations
     * @return array<int, array<string, mixed>>
     */
    private function buildConversationSummaries(array $conversations): array
    {
        return array_map(
            fn (array $conversation): array => $this->buildConversationSummary($conversation),
            $conversations
        );
    }

    /**
     * @param array<string, mixed> $conversation
     * @return array<string, mixed>
     */
    private function buildConversationSummary(array $conversation): array
    {
        $messages = is_array($conversation['messages'] ?? null) ? $conversation['messages'] : [];

        return [
            'id' => (string) ($conversation['id'] ?? ''),
            'title' => $this->buildConversationTitle($messages),
            'preview' => $this->buildConversationPreview($messages),
            'updated_label' => $this->formatConversationTimeLabel((string) ($conversation['updated_at'] ?? '')),
            'message_count' => $this->countConversationUserMessages($messages),
            'url' => $this->generateUrl('app_tuni_bot_index', ['chat' => (string) ($conversation['id'] ?? '')]),
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $messages
     */
    private function buildConversationTitle(array $messages): string
    {
        foreach ($messages as $message) {
            if (($message['role'] ?? '') !== 'user') {
                continue;
            }

            $content = trim((string) ($message['content'] ?? ''));
            if ($content !== '') {
                return $this->shortenText($content, 42);
            }
        }

        return 'Nouveau chat';
    }

    /**
     * @param array<int, array<string, mixed>> $messages
     */
    private function buildConversationPreview(array $messages): string
    {
        for ($index = count($messages) - 1; $index >= 0; --$index) {
            $message = $messages[$index];
            $role = (string) ($message['role'] ?? '');
            $content = trim((string) ($message['content'] ?? ''));

            if ($content === '') {
                continue;
            }

            if ($role === 'user' || $index > 0) {
                return $this->shortenText($content, 68);
            }
        }

        return 'Nouvelle conversation';
    }

    /**
     * @param array<int, array<string, mixed>> $messages
     */
    private function countConversationUserMessages(array $messages): int
    {
        $count = 0;

        foreach ($messages as $message) {
            if (($message['role'] ?? '') === 'user') {
                ++$count;
            }
        }

        return $count;
    }

    private function formatConversationTimeLabel(string $dateTime): string
    {
        try {
            $value = new \DateTimeImmutable($dateTime);
        } catch (\Exception) {
            return '--';
        }

        $now = new \DateTimeImmutable('now', $value->getTimezone());
        if ($value->format('Y-m-d') === $now->format('Y-m-d')) {
            return $value->format('H:i');
        }

        if ($value->format('Y-m-d') === $now->modify('-1 day')->format('Y-m-d')) {
            return 'Hier';
        }

        return $value->format('d/m');
    }

    private function normalizeDateTimeString(mixed $value): string
    {
        try {
            return (new \DateTimeImmutable((string) $value))->format(\DATE_ATOM);
        } catch (\Exception) {
            return (new \DateTimeImmutable())->format(\DATE_ATOM);
        }
    }

    private function generateConversationId(): string
    {
        try {
            return 'tb_' . bin2hex(random_bytes(8));
        } catch (\Exception) {
            return 'tb_' . str_replace('.', '', uniqid('', true));
        }
    }

    /**
     * @param mixed $rawCards
     * @return array<int, array<string, mixed>>
     */
    private function sanitizeDestinationCards(mixed $rawCards): array
    {
        if (!is_array($rawCards)) {
            return [];
        }

        $cards = [];

        foreach ($rawCards as $card) {
            if (!is_array($card)) {
                continue;
            }

            $id = (int) ($card['id'] ?? 0);
            $name = trim((string) ($card['nom'] ?? ''));
            $showUrl = trim((string) ($card['show_url'] ?? ''));
            $reserveUrl = trim((string) ($card['reserve_url'] ?? ''));

            if ($id <= 0 || $name === '' || $showUrl === '' || $reserveUrl === '') {
                continue;
            }

            $cards[] = [
                'id' => $id,
                'nom' => $name,
                'ville' => trim((string) ($card['ville'] ?? '')),
                'region' => trim((string) ($card['region'] ?? '')),
                'type' => trim((string) ($card['type'] ?? '')),
                'difficulte' => trim((string) ($card['difficulte'] ?? '')),
                'duree' => trim((string) ($card['duree'] ?? '')),
                'date_label' => trim((string) ($card['date_label'] ?? 'A definir')),
                'description' => trim((string) ($card['description'] ?? '')),
                'image' => trim((string) ($card['image'] ?? '')),
                'show_url' => $showUrl,
                'reserve_url' => $reserveUrl,
            ];
        }

        return $cards;
    }

    /**
     * @param mixed $rawCards
     * @return array<int, array<string, mixed>>
     */
    private function sanitizeProductCards(mixed $rawCards): array
    {
        if (!is_array($rawCards)) {
            return [];
        }

        $cards = [];

        foreach ($rawCards as $card) {
            if (!is_array($card)) {
                continue;
            }

            $id = (int) ($card['id'] ?? 0);
            $name = trim((string) ($card['nom'] ?? ''));
            $showUrl = trim((string) ($card['show_url'] ?? ''));
            $orderUrl = trim((string) ($card['order_url'] ?? ''));

            if ($id <= 0 || $name === '' || $showUrl === '' || $orderUrl === '') {
                continue;
            }

            $cards[] = [
                'id' => $id,
                'nom' => $name,
                'categorie' => trim((string) ($card['categorie'] ?? '')),
                'description' => trim((string) ($card['description'] ?? '')),
                'prix_label' => trim((string) ($card['prix_label'] ?? '')),
                'stock_label' => trim((string) ($card['stock_label'] ?? '')),
                'statut' => trim((string) ($card['statut'] ?? '')),
                'image' => trim((string) ($card['image'] ?? '')),
                'show_url' => $showUrl,
                'order_url' => $orderUrl,
            ];
        }

        return $cards;
    }

    private function normalizeText(string $value): string
    {
        return trim(mb_strtolower(preg_replace('/\s+/u', ' ', $value) ?? ''));
    }

    /**
     * @param array<int, string> $needles
     */
    private function containsAny(string $haystack, array $needles): bool
    {
        foreach ($needles as $needle) {
            if ($needle !== '' && str_contains($haystack, $needle)) {
                return true;
            }
        }

        return false;
    }
}
