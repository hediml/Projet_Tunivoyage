<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use App\Entity\ChatbotHistory;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\UserRepository;
use App\Entity\User;

class ChatbotController extends AbstractController
{
    private $httpClient;
    private $groqApiKey;
    private $entityManager;

    public function __construct(HttpClientInterface $httpClient, string $groqApiKey, EntityManagerInterface $entityManager)
    {
        $this->httpClient = $httpClient;
        $this->groqApiKey = $groqApiKey;
        $this->entityManager = $entityManager;
    }

    #[Route('/chatbot', name: 'app_chatbot')]
    public function index(Request $request, UserRepository $userRepository): Response
    {
        $user = $this->getUser();
        
        // Use the project's standard hybrid session bridge
        if (!$user && $request->getSession()->get('user_id')) {
            $user = $userRepository->find($request->getSession()->get('user_id'));
        }
        if (!$user && isset($_SESSION['user_id'])) {
            $user = $userRepository->find($_SESSION['user_id']);
        }

        $history = [];
        if ($user) {
            $rawHistory = $this->entityManager->getRepository(ChatbotHistory::class)->findBy(
                ['user' => $user],
                ['createdAt' => 'DESC']
            );

            // Grouping by date like ChatGPT
            $now = new \DateTime();
            foreach ($rawHistory as $item) {
                $diff = $now->diff($item->getCreatedAt())->days;
                if ($diff === 0 && $item->getCreatedAt()->format('Y-m-d') === $now->format('Y-m-d')) {
                    $group = 'Aujourd\'hui';
                } elseif ($diff === 1 || ($diff === 0 && $item->getCreatedAt()->format('Y-m-d') !== $now->format('Y-m-d'))) {
                    $group = 'Hier';
                } elseif ($diff < 7) {
                    $group = '7 derniers jours';
                } else {
                    $group = 'Plus ancien';
                }
                $history[$group][] = $item;
            }
        }

        return $this->render('chatbot/index.html.twig', [
            'history' => $history,
        ]);
    }

    #[Route('/chatbot/debug', name: 'app_chatbot_debug')]
    public function debug(Request $request, UserRepository $userRepository): JsonResponse
    {
        $symfonyUser = $this->getUser();
        $sessionUserId = $request->getSession()->get('user_id');
        $nativeSessionUserId = $_SESSION['user_id'] ?? null;

        $bridgedUser = $symfonyUser;
        if (!$bridgedUser && $sessionUserId) {
            $bridgedUser = $userRepository->find($sessionUserId);
        }
        if (!$bridgedUser && $nativeSessionUserId) {
            $bridgedUser = $userRepository->find($nativeSessionUserId);
        }

        $saved = false;
        $savedId = null;
        if ($bridgedUser instanceof User) {
            $test = new ChatbotHistory();
            $test->setUser($bridgedUser);
            $test->setMessage('[DEBUG TEST] test message');
            $test->setResponse('[DEBUG TEST] test response');
            $test->setCreatedAt(new \DateTime());
            $this->entityManager->persist($test);
            $this->entityManager->flush();
            $saved = true;
            $savedId = $test->getId();
        }

        return new JsonResponse([
            'symfony_user' => $symfonyUser ? $symfonyUser->getUserIdentifier() : null,
            'symfony_session_user_id' => $sessionUserId,
            'native_session_user_id' => $nativeSessionUserId,
            'bridged_user' => $bridgedUser ? $bridgedUser->getUserIdentifier() : null,
            'saved_to_db' => $saved,
            'saved_id' => $savedId,
        ]);
    }

    #[Route('/chatbot/chat', name: 'app_chatbot_chat', methods: ['POST'])]
    public function chat(Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);
            $userMessage = $data['message'] ?? '';

            if (empty($userMessage)) {
                return new JsonResponse(['error' => 'Le message ne peut pas être vide'], 400);
            }

            $response = $this->httpClient->request('POST', 'https://api.groq.com/openai/v1/chat/completions', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->groqApiKey,
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'model' => 'llama-3.1-8b-instant',
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => "Tu es un assistant virtuel pour TuniVoyage. TA CONNAISSANCE EST EXCLUSIVEMENT LIMITÉE AU TOURISME EN TUNISIE.
                            
                            IMPORTANT : Réponds TOUJOURS dans la langue EXACTE de l'utilisateur.
                            - Commence TOUTES tes réponses par le tag de langue : [FR], [EN], ou [AR].
                            
                            CONSIGNE DE REFUS :
                            Pour tout sujet hors Tunisie, réponds EXCLUSIVEMENT avec cette phrase : '[FR] je suis uniquement spécifié au tunisie'
                            
                            LOGIQUE D'IMAGE :
                            - Pour générer une image, utilise EXACTEMENT ce format : ![Description](https://image.pollinations.ai/prompt/[Prompt_in_English_describing_the_Tunisian_scene]?width=512&height=512&model=turbo&nologo=true)"
                        ],
                        [
                            'role' => 'user',
                            'content' => $userMessage
                        ]
                    ],
                    'temperature' => 0.2,
                ],
                'timeout' => 20,
            ]);

            $result = $response->toArray();
            $botMessage = $result['choices'][0]['message']['content'] ?? 'Désolé, je ne peux pas répondre pour le moment.';

            // Project's standard hybrid session bridge for saving
            $user = $this->getUser();
            if (!$user && $request->getSession()->get('user_id')) {
                $user = $this->entityManager->getRepository(User::class)->find($request->getSession()->get('user_id'));
            }
            if (!$user && isset($_SESSION['user_id'])) {
                $user = $this->entityManager->getRepository(User::class)->find($_SESSION['user_id']);
            }
            
            if ($user instanceof User) {
                $history = new ChatbotHistory();
                $history->setUser($user);
                $history->setMessage($userMessage);
                $history->setResponse($botMessage);
                $history->setCreatedAt(new \DateTime());

                $this->entityManager->persist($history);
                $this->entityManager->flush();
            }

            return new JsonResponse([
                'message' => $botMessage,
                'historyId' => isset($history) ? $history->getId() : null,
                'createdAt' => isset($history) ? $history->getCreatedAt()->format('d/m/Y H:i') : null,
                'group' => 'Aujourd\'hui'
            ]);

        } catch (TransportExceptionInterface $e) {
            return new JsonResponse(['error' => 'Erreur de connexion : ' . $e->getMessage()], 502);
        } catch (\Exception $e) {
            return new JsonResponse(['error' => 'Une erreur imprévue est survenue : ' . $e->getMessage()], 500);
        }
    }

    #[Route('/chatbot/history/{id}', name: 'app_chatbot_delete_history', methods: ['DELETE'])]
    public function deleteHistory(Request $request, int $id, UserRepository $userRepository): JsonResponse
    {
        $user = $this->getUser();
        if (!$user && $request->getSession()->get('user_id')) {
            $user = $userRepository->find($request->getSession()->get('user_id'));
        }
        if (!$user && isset($_SESSION['user_id'])) {
            $user = $userRepository->find($_SESSION['user_id']);
        }

        $history = $this->entityManager->getRepository(ChatbotHistory::class)->find($id);

        if (!$history) {
            return new JsonResponse(['error' => 'Historique non trouvé'], 404);
        }

        if ($history->getUser() !== $user) {
            return new JsonResponse(['error' => 'Action non autorisée'], 403);
        }

        $this->entityManager->remove($history);
        $this->entityManager->flush();

        return new JsonResponse(['success' => true]);
    }
}
