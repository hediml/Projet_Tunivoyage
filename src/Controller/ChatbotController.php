<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Service\AI\LocalAiService;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use App\Entity\ChatbotHistory;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\Utilisateur\UserRepository;
use App\Repository\DestinationRepository;
use App\Repository\Boutique\MaterielRepository;
use App\Entity\Utilisateur\User;
use App\Entity\Destination\Destination;
use App\Entity\Boutique\Materiel;

class ChatbotController extends AbstractController
{
    private $httpClient;
    private $groqApiKey;
    private $entityManager;
    private $destinationRepository;
    private $materielRepository;

    private LocalAiService $localAi;

    public function __construct(
        HttpClientInterface $httpClient,
        string $groqApiKey,
        EntityManagerInterface $entityManager,
        DestinationRepository $destinationRepository,
        MaterielRepository $materielRepository,
        LocalAiService $localAi,
    ) {
        $this->httpClient = $httpClient;
        $this->groqApiKey = $groqApiKey;
        $this->entityManager = $entityManager;
        $this->destinationRepository = $destinationRepository;
        $this->materielRepository = $materielRepository;
        $this->localAi = $localAi;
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

            // Fetch dynamic context from DB
            $upcomingTrips = $this->destinationRepository->findUpcomingTrips(3);
            $featuredProducts = $this->materielRepository->findByFilters(null, null, true);
            $featuredProducts = array_slice($featuredProducts, 0, 3);

            $tripsList = array_map(fn($d) => "- " . $d->getNom() . " à " . $d->getVille() . " (" . $d->getRegion() . ")", $upcomingTrips);
            $productsList = array_map(fn($p) => "- " . $p->getNom() . " (" . $p->getPrix() . " TND)", $featuredProducts);

            $dynamicContext = "VOICI LES DONNÉES ACTUELLES DU PROJET :\n";
            $dynamicContext .= "Destinations à venir :\n" . (empty($tripsList) ? "Aucune destination pour le moment." : implode("\n", $tripsList)) . "\n";
            $dynamicContext .= "Produits en boutique :\n" . (empty($productsList) ? "Boutique vide pour le moment." : implode("\n", $productsList)) . "\n";

            $systemPrompt = "Tu es 'TuniVoyage Assistant', l'IA officielle de l'application TuniVoyage.
            TA MISSION : Aider l'utilisateur à naviguer et utiliser l'application TuniVoyage.
            IMPORTANT : Tu ne parles QUE de TuniVoyage. Pour tout autre sujet, réponds : 'Je parle uniquement de l'application TuniVoyage.'

            --- CONNAISSANCES DE L'APPLICATION ---
            1. AUTHENTIFICATION (Très important) :
               - Connexion : Après avoir saisi l'email et le mot de passe, l'utilisateur DOIT passer par une étape de **Face ID** (reconnaissance faciale) pour valider son identité.
               - Routes : /login, /register, /face-login.

            2. DESTINATIONS :
               - L'utilisateur peut parcourir les voyages, les filtrer par région (Nord, Sud, etc.) ou par difficulté.
               - Il peut réserver une place directement sur la fiche destination.
               - Routes : /destinations (liste), /reservation (ses réservations).

            3. BOUTIQUE :
               - Vente d'équipements sportifs et de voyage.
               - Paiement : Supporte la Carte Bancaire (Stripe) et le paiement Cash à la livraison.
               - Suivi : L'utilisateur peut voir ses commandes dans 'Mon Historique'.
               - Routes : /boutique, /boutique/panier, /boutique/mes-commandes.

            4. RÉCLAMATIONS :
               - Si un utilisateur a un problème, il peut soumettre une réclamation via le formulaire dédié.

            --- CONTEXTE RÉEL (BASE DE DONNÉES) ---
            $dynamicContext

            --- RÈGLES DE RÉPONSE ---
            - Réponds TOUJOURS dans la langue de l'utilisateur.
            - Sois concis, utile et professionnel.
            - Si l'utilisateur veut une image :
              Format : ![Capture](https://image.pollinations.ai/prompt/modern_web_dashboard_UI_template_TuniVoyage_with_a_red_arrow_pointing_to_[section_name_in_english]_management_sidebar_menu?width=800&height=450&model=turbo&nologo=true)";

            // --- Try local Ollama first, fall back to Groq if unavailable ---
            $botMessage = null;
            if ($this->localAi->isHealthy()) {
                try {
                    $aiResult  = $this->localAi->chat($userMessage, $systemPrompt, 0.2);
                    $botMessage = $aiResult['response'] ?? null;
                } catch (\RuntimeException) {
                    // local service failed mid-request – fall through to Groq
                }
            }

            if ($botMessage === null) {
                // Fallback: Groq API
                $response = $this->httpClient->request('POST', 'https://api.groq.com/openai/v1/chat/completions', [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $this->groqApiKey,
                        'Content-Type'  => 'application/json',
                    ],
                    'json' => [
                        'model'    => 'llama-3.1-8b-instant',
                        'messages' => [
                            ['role' => 'system', 'content' => $systemPrompt],
                            ['role' => 'user',   'content' => $userMessage],
                        ],
                        'temperature' => 0.2,
                    ],
                    'timeout' => 20,
                ]);
                $result     = $response->toArray();
                $botMessage = $result['choices'][0]['message']['content']
                    ?? 'Désolé, je ne peux pas répondre pour le moment.';
            }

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
