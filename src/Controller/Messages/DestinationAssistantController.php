<?php

namespace App\Controller\Messages;

use App\Entity\Utilisateur\User;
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
    private const CONVERSATIONS_SESSION_KEY = 'destination_assistant_conversations';
    private const ACTIVE_CONVERSATION_SESSION_KEY = 'destination_assistant_active_conversation_id';
    private const LEGACY_SESSION_KEY = 'destination_assistant_history';
    private const MAX_HISTORY_ITEMS = 20;
    private const MAX_CONVERSATIONS = 12;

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
        try {
            $response = $this->buildTuniBotResponse(
                $message,
                $viewer->getUsername(),
                is_array($conversation['messages'] ?? null) ? $conversation['messages'] : [],
            );
        } catch (\Throwable $exception) {
            $error = trim($exception->getMessage());

            return $this->json([
                'success' => false,
                'error' => $error !== '' ? $error : 'L assistant est temporairement indisponible.',
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }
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

        return $intro . ' Je reponds uniquement aux questions sur la Tunisie.';
    }

    /**
     * @return array{reply: string, destinations: array<int, array<string, mixed>>, products: array<int, array<string, mixed>>}
     */
    private function buildTuniBotResponse(
        string $message,
        ?string $username = null,
        array $conversationHistory = [],
    ): array {
        if (!$this->groqAiService->isConfigured()) {
            throw new \RuntimeException('La cle API Groq est manquante.');
        }

        $reply = $this->groqAiService->composeDestinationAssistantReply(
            message: $message,
            username: $username,
            history: $conversationHistory,
        );

        $reply = trim($reply);
        if ($reply === '') {
            throw new \RuntimeException('Reponse IA vide.');
        }

        return [
            'reply' => $reply,
            'destinations' => [],
            'products' => [],
        ];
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
        $legacyWelcomeKept = false;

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

            if ($role === 'assistant' && $this->isLegacyAssistantWelcome($content)) {
                if ($legacyWelcomeKept) {
                    continue;
                }

                $legacyWelcomeKept = true;
            }

            $history[] = [
                'role' => $role,
                'content' => $content,
                'time' => $time !== '' ? $time : '--:--',
                'destinations' => [],
                'products' => [],
            ];
        }

        return array_slice($history, -self::MAX_HISTORY_ITEMS);
    }

    private function isLegacyAssistantWelcome(string $content): bool
    {
        $normalized = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $content) ?? ''));

        if ($normalized === '') {
            return false;
        }

        return str_contains($normalized, 'je suis tuni-bot')
            && str_contains($normalized, 'je reponds uniquement aux questions')
            && str_contains($normalized, 'tunisie');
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
}
