$ErrorActionPreference = 'Stop'

$outputPath = Join-Path (Get-Location) 'public\guide_validation_technique_tunivoyage.html'

$fileSpecs = @(
    @{ Path = 'composer.json'; Feature = 'Symfony et dependances'; Why = 'Montre les paquets utilises et prouve la provenance des bundles Symfony/Doctrine.' },
    @{ Path = 'config/packages/security.yaml'; Feature = 'Securite et roles'; Why = 'Definit les regles ROLE_USER/ROLE_ADMIN et l acces aux modules forum/messages.' },
    @{ Path = 'config/services.yaml'; Feature = 'Injection de dependances'; Why = 'Explique comment les services IA sont relies via autowiring + bind env.' },
    @{ Path = 'config/packages/doctrine.yaml'; Feature = 'Doctrine ORM'; Why = 'Montre la config DB et le schema_filter des tables metier.' },
    @{ Path = 'src/Controller/Forum/RatingController.php'; Feature = 'Rating'; Why = 'Route POST /forum/rating/{id} et logique de notation 1..5.' },
    @{ Path = 'src/Entity/Forum/Rating.php'; Feature = 'Rating'; Why = 'Modele de donnees post_ratings + contrainte unique user/post.' },
    @{ Path = 'src/Repository/Forum/RatingRepository.php'; Feature = 'Rating'; Why = 'Calcule la moyenne SQL (AVG) pour chaque post.' },
    @{ Path = 'templates/forum/_rating.html.twig'; Feature = 'Rating Front'; Why = 'Affichage etoiles + fetch AJAX de la route rating.' },
    @{ Path = 'src/Entity/Forum/Reaction.php'; Feature = 'Likes/Reactions'; Why = 'Entite universelle likes (post/comment/message) + types like/love/haha/grr.' },
    @{ Path = 'src/Repository/Forum/ReactionRepository.php'; Feature = 'Stats Likes'; Why = 'Requetes agregees COUNT par target et reaction.' },
    @{ Path = 'src/Service/Forum/ReactionService.php'; Feature = 'Stats Likes'; Why = 'Service metier toggle reaction + construction stats pour UI.' },
    @{ Path = 'src/Service/Forum/ContentFilterService.php'; Feature = 'Badwords'; Why = 'Filtre replace/block des mots interdits pour posts/comments/messages.' },
    @{ Path = 'src/Entity/Forum/BadWord.php'; Feature = 'Badwords'; Why = 'Table bad_words (word, isActive, action).' },
    @{ Path = 'src/Repository/Forum/BadWordRepository.php'; Feature = 'Badwords'; Why = 'Lecture des mots actifs depuis la base.' },
    @{ Path = 'migrations/Version20260417221000.php'; Feature = 'Badwords Migration'; Why = 'Creation table bad_words et seed initial.' },
    @{ Path = 'src/Controller/Forum/ForumController.php'; Feature = 'Forum metier'; Why = 'Routes posts/comments/reactions/share et orchestration HTTP.' },
    @{ Path = 'src/Service/Forum/ForumService.php'; Feature = 'Forum metier'; Why = 'Coeur metier forum: feed, stats, commentaires, partage, rating map.' },
    @{ Path = 'templates/forum/_comments.html.twig'; Feature = 'Commentaires'; Why = 'UI thread commentaires, reponses, edition, suppression, reactions.' },
    @{ Path = 'templates/forum/_share_panel.html.twig'; Feature = 'Partage de post'; Why = 'Formulaire de partage vers plusieurs utilisateurs avec note.' },
    @{ Path = 'templates/forum/_scripts.html.twig'; Feature = 'Partage/UX Forum'; Why = 'JS toggles reactions/comments/share + recherche destinataires du partage.' },
    @{ Path = 'src/Entity/Messages/Message.php'; Feature = 'Messages'; Why = 'Entite message (texte, fichier, metadata voice, shared_post_id).' },
    @{ Path = 'src/Repository/Messages/MessageRepository.php'; Feature = 'Messages SQL'; Why = 'SQL conversations, sync incremental, unread count, historique admin.' },
    @{ Path = 'src/Form/Messages/MessageType.php'; Feature = 'Validation message'; Why = 'Validation content/fichier + regles mime + sharedPostId hidden.' },
    @{ Path = 'src/Service/Messages/MessagingService.php'; Feature = 'Messages metier'; Why = 'Send/share/react/delete + map payload API pour front AJAX.' },
    @{ Path = 'src/Controller/Messages/MessageController.php'; Feature = 'Messages AJAX'; Why = 'Endpoints sendAjax/sync/react/delete + JSON de chat.' },
    @{ Path = 'src/Controller/Messages/TranslateController.php'; Feature = 'Traduction message'; Why = 'Endpoint /messages/translate-text branche sur GroqAiService.' },
    @{ Path = 'templates/messages/chat.html.twig'; Feature = 'Messages Front'; Why = 'Vue chat (composer, voice record, preview, delete, translate).' },
    @{ Path = 'templates/messages/_chat_scripts.html.twig'; Feature = 'Messages Front Script'; Why = 'Script chat avance (sync polling, reactions, search, render dynamique).' },
    @{ Path = 'src/Controller/Messages/DestinationAssistantController.php'; Feature = 'IA Tuni-Bot'; Why = 'Controleur principal Tuni-Bot: historique session, ask JSON, cards destination/produit.' },
    @{ Path = 'src/Service/AI/GroqAiService.php'; Feature = 'IA Tuni-Bot'; Why = 'Appel API Groq, prompt engineering, fallback et sanitation des reponses.' },
    @{ Path = 'src/Repository/DestinationRepository.php'; Feature = 'IA Search Destinations'; Why = 'findAssistantMatches: scoring SQL intelligent pour cartes destinations.' },
    @{ Path = 'src/Repository/Boutique/MaterielRepository.php'; Feature = 'IA Search Produits'; Why = 'findAssistantMatches cote boutique (stock>0 + score).' },
    @{ Path = 'templates/tuni_bot/index.html.twig'; Feature = 'IA Front'; Why = 'Interface complete Tuni-Bot: historique, prompts, rendu cartes, fetch ask.' }
)

function HtmlEncode([string]$value) {
    return [System.Net.WebUtility]::HtmlEncode([string]$value)
}

function ExplainLine([string]$line, [string]$path, [int]$lineNumber) {
    $raw = ''
    if ($null -ne $line) {
        $raw = [string]$line
    }
    $trim = $raw.Trim()
    if ($trim -eq '') {
        return 'Ligne vide de separation pour clarifier la lecture du fichier.'
    }

    $ext = [System.IO.Path]::GetExtension($path).ToLowerInvariant()

    if ($trim -match '^<\?php') { return 'Ouverture du bloc PHP. Tout le fichier est execute cote serveur.' }
    if ($trim -match '^namespace\s+') { return 'Declaration du namespace; Symfony classe cette classe sous cet espace logique.' }
    if ($trim -match '^use\s+') { return 'Import d une classe externe pour eviter d ecrire son nom complet.' }
    if ($trim -match '^#\[Route\(') { return 'Attribut Route: expose une URL HTTP reliee a cette classe ou methode.' }
    if ($trim -match '^#\[IsGranted\(') { return 'Attribut securite: force un role avant execution de la methode.' }
    if ($trim -match '^#\[CurrentUser\]') { return 'Injection automatique de l utilisateur connecte dans l argument de methode.' }
    if ($trim -match '^#\[ORM\\') { return 'Metadonnee Doctrine ORM: mapping objet <-> table/colonne SQL.' }
    if ($trim -match '^final\s+class\s+') { return 'Declaration de classe finale: pas d inheritance de cette classe.' }
    if ($trim -match '^class\s+') { return 'Declaration de classe principale du module.' }
    if ($trim -match '^public\s+function\s+__construct') { return 'Constructeur: injection de dependances par autowiring Symfony.' }
    if ($trim -match '^public\s+function\s+') { return 'Declaration d une methode publique utilisable par le controleur, service ou template.' }
    if ($trim -match '^private\s+function\s+') { return 'Declaration d une methode utilitaire interne reservee a cette classe.' }
    if ($trim -match '^protected\s+function\s+') { return 'Methode protegee utilisable par la classe et ses descendants.' }
    if ($trim -match '^return\s+') { return 'Retour de valeur vers l appelant (controller, service ou client HTTP).' }
    if ($trim -match '^if\s*\(') { return 'Condition metier: branche execution selon les donnees utilisateur/systeme.' }
    if ($trim -match '^elseif\s*\(') { return 'Branche conditionnelle alternative.' }
    if ($trim -match '^else\b') { return 'Branche de repli quand les conditions precedentes sont fausses.' }
    if ($trim -match '^foreach\s*\(') { return 'Boucle sur collection (messages, posts, users, cartes, etc.).' }
    if ($trim -match '^for\s*\(') { return 'Boucle indexee pour iterer ligne par ligne ou element par element.' }
    if ($trim -match '^try\s*\{') { return 'Debut bloc securise: capture erreur possible (API, upload, JSON, DB).' }
    if ($trim -match '^catch\s*\(') { return 'Gestion d exception: convertit l erreur technique en comportement stable.' }
    if ($trim -match '^throw\s+') { return 'Lance une erreur explicite quand la regle metier est violee.' }
    if ($trim -match '^\$[A-Za-z_][A-Za-z0-9_]*\s*=') { return 'Affectation de variable locale pour etape intermediaire du traitement.' }
    if ($trim -match '^->') { return 'Chaine d appel fluent (Doctrine/Symfony) pour configurer objet ou requete.' }
    if ($trim -match '^\$this->') { return 'Appel d un membre de la classe (service injecte ou methode interne).' }
    if ($trim -match '^\{\s*$' -or $trim -match '^\}\s*$') { return 'Delimitation de bloc de code.' }

    if ($ext -eq '.twig') {
        if ($trim -match '^\{%\s*extends') { return 'Twig: heritage de layout principal pour reutiliser structure globale.' }
        if ($trim -match '^\{%\s*block') { return 'Twig: debut de bloc surchargeable (body, js, css, title, etc.).' }
        if ($trim -match '^\{%\s*endblock') { return 'Twig: fin du bloc courant.' }
        if ($trim -match '^\{%\s*for\s+') { return 'Twig: boucle d affichage sur collection de donnees backend.' }
        if ($trim -match '^\{%\s*if\s+') { return 'Twig: condition d affichage selon role, data ou etat.' }
        if ($trim -match '^\{%\s*include\s+') { return 'Twig: inclusion de sous-template reutilisable (partial/component).' }
        if ($trim -match '^\{\{') { return 'Twig: rendu d une expression (variable, filtre, fonction path/asset/csrf).' }
        if ($trim -match '^<script') { return 'Debut script JS cote navigateur pour AJAX/interactions live.' }
        if ($trim -match '^<style') { return 'Debut style CSS local pour presentation visuelle du composant.' }
        if ($trim -match '^</script>') { return 'Fin du bloc JavaScript.' }
        if ($trim -match '^</style>') { return 'Fin du bloc CSS.' }
        if ($trim -match '^<') { return 'Structure HTML rendue au navigateur.' }
    }

    if ($ext -eq '.yaml' -or $ext -eq '.yml') {
        if ($trim -match '^[A-Za-z0-9_\-]+:') { return 'Cle de configuration YAML lue par Symfony au boot.' }
        if ($trim -match '^-') { return 'Element de liste YAML (regle, route ou option multiple).' }
    }

    if ($ext -eq '.json') {
        if ($trim -match '^"[^"]+"\s*:') { return 'Propriete JSON de configuration (package, script, version, etc.).' }
    }

    if ($trim -match 'fetch\(') { return 'Appel HTTP AJAX depuis le navigateur vers une route Symfony.' }
    if ($trim -match 'MediaRecorder') { return 'API Web du navigateur pour capturer un message vocal audio.' }
    if ($trim -match 'FormData') { return 'Objet navigateur pour envoyer texte + fichiers dans une requete multipart.' }
    if ($trim -match 'csrf_token|isCsrfTokenValid|_token') { return 'Protection CSRF contre soumissions non legitimes.' }
    if ($trim -match 'json\(' -or $trim -match 'JsonResponse') { return 'Reponse JSON destinee au front AJAX (succes/erreur/payload).' }
    if ($trim -match 'createQueryBuilder|SELECT|FROM|WHERE|JOIN|COUNT|AVG') { return 'Construction d une requete SQL/Doctrine pour lecture ou statistiques.' }

    return 'Instruction technique participant au flux metier de ce module.'
}

$now = Get-Date -Format 'yyyy-MM-dd HH:mm:ss'
$lines = New-Object System.Collections.Generic.List[string]

$lines.Add('<!DOCTYPE html>')
$lines.Add('<html lang="fr">')
$lines.Add('<head>')
$lines.Add('  <meta charset="utf-8">')
$lines.Add('  <meta name="viewport" content="width=device-width, initial-scale=1">')
$lines.Add('  <title>Guide technique ultra detaille - Validation TuniVoyage</title>')
$lines.Add('  <style>')
$lines.Add('    :root { --bg:#f4f7fb; --card:#ffffff; --ink:#1f2a37; --muted:#5f6c7b; --line:#dde5ef; --accent:#0f766e; --accent-soft:#e7f7f5; --code:#0b1320; --code-bg:#f7fafc; }')
$lines.Add('    * { box-sizing: border-box; }')
$lines.Add('    body { margin:0; font-family: "Segoe UI", Tahoma, Arial, sans-serif; background:var(--bg); color:var(--ink); line-height:1.45; }')
$lines.Add('    .wrap { max-width: 1400px; margin: 0 auto; padding: 20px; }')
$lines.Add('    .hero { background: linear-gradient(135deg,#0f766e,#115e59); color:#fff; border-radius:16px; padding:22px; box-shadow:0 10px 28px rgba(15,118,110,.22); }')
$lines.Add('    .hero h1 { margin:0 0 10px 0; font-size: 28px; }')
$lines.Add('    .hero p { margin: 6px 0; }')
$lines.Add('    .note { background:#fff3cd; color:#5b4a00; border:1px solid #f2df9d; padding:10px 12px; border-radius:10px; margin-top:14px; }')
$lines.Add('    .card { background:var(--card); border:1px solid var(--line); border-radius:14px; padding:16px; margin-top:16px; }')
$lines.Add('    h2 { margin:0 0 10px 0; font-size:22px; }')
$lines.Add('    h3 { margin:18px 0 8px 0; font-size:18px; }')
$lines.Add('    h4 { margin:14px 0 8px 0; font-size:15px; }')
$lines.Add('    ul, ol { margin: 8px 0 10px 22px; }')
$lines.Add('    li { margin: 4px 0; }')
$lines.Add('    .grid { display:grid; grid-template-columns: repeat(auto-fit,minmax(320px,1fr)); gap:12px; }')
$lines.Add('    .mini { font-size:12px; color:var(--muted); }')
$lines.Add('    .toc a { color:#0d5a56; text-decoration:none; }')
$lines.Add('    .toc a:hover { text-decoration:underline; }')
$lines.Add('    .flow-step { background:var(--accent-soft); border:1px solid #bde8e2; border-radius:10px; padding:10px; margin:8px 0; }')
$lines.Add('    table { width:100%; border-collapse: collapse; table-layout: fixed; }')
$lines.Add('    th, td { border:1px solid var(--line); padding:7px 8px; vertical-align: top; }')
$lines.Add('    th { background:#f2f6fb; text-align:left; }')
$lines.Add('    .line-table th:nth-child(1), .line-table td:nth-child(1) { width: 74px; text-align:right; font-variant-numeric: tabular-nums; }')
$lines.Add('    .line-table th:nth-child(2), .line-table td:nth-child(2) { width: 48%; }')
$lines.Add('    .line-table td.code { font-family: "Consolas","Courier New",monospace; white-space: pre-wrap; background:var(--code-bg); color:var(--code); overflow-wrap: break-word; word-break: break-all; }')
$lines.Add('    .badge { display:inline-block; font-size:11px; padding:2px 8px; border-radius:999px; background:#edf2ff; border:1px solid #cfd8ff; color:#2f3f91; margin-right:6px; }')
$lines.Add('    .feature-map td:first-child { font-weight:600; width: 240px; }')
$lines.Add('    .callout { background:#eef7ff; border:1px solid #cfe4ff; color:#143b69; border-radius:10px; padding:10px; }')
$lines.Add('    .danger { background:#fff1f1; border-color:#ffd0d0; color:#7a1f1f; }')
$lines.Add('    .ok { background:#effcf4; border-color:#c6f2d6; color:#155c2f; }')
$lines.Add('    .file-title { margin-top:24px; padding-top:12px; border-top:2px dashed #d5deea; }')
$lines.Add('    .kpi { display:flex; flex-wrap:wrap; gap:8px; margin:8px 0 0 0; }')
$lines.Add('    .kpi span { background:#f6f9fd; border:1px solid #dce6f2; border-radius:8px; padding:5px 8px; font-size:12px; }')
$lines.Add('    code.inline { font-family:"Consolas","Courier New",monospace; background:#eef3f9; border:1px solid #d8e2ef; padding:1px 5px; border-radius:6px; }')
$lines.Add('  </style>')
$lines.Add('</head>')
$lines.Add('<body>')
$lines.Add('  <div class="wrap">')
$lines.Add('    <section class="hero" id="top">')
$lines.Add('      <h1>Guide de validation technique - TuniVoyage (Forum, Messages, IA)</h1>')
$lines.Add('      <p>Version generee automatiquement le ' + (HtmlEncode $now) + '.</p>')
$lines.Add('      <p>Objectif: te preparer a une soutenance tres technique en expliquant <strong>etape par etape</strong> la logique metier et la logique code.</p>')
$lines.Add('      <div class="note">Ce document explique le projet reel de ton workspace. Les secrets (.env) ne sont pas affiches en clair pour securite.</div>')
$lines.Add('    </section>')

$lines.Add('    <section class="card toc">')
$lines.Add('      <h2>Sommaire</h2>')
$lines.Add('      <ol>')
$lines.Add('        <li><a href="#symfony">Comprendre Symfony rapidement</a></li>')
$lines.Add('        <li><a href="#features">Cartographie des fonctionnalites demandees</a></li>')
$lines.Add('        <li><a href="#flow-rating">Flow metier du rating</a></li>')
$lines.Add('        <li><a href="#flow-forum">Flow metier likes/commentaires/share/badwords</a></li>')
$lines.Add('        <li><a href="#flow-messages">Flow metier messages AJAX + vocal</a></li>')
$lines.Add('        <li><a href="#flow-ai">Flow metier IA Tuni-Bot</a></li>')
$lines.Add('        <li><a href="#provenance">Provenance technique (framework/librairies/API)</a></li>')
$lines.Add('        <li><a href="#questions">Questions probables du prof + reponses</a></li>')
$lines.Add('        <li><a href="#annexe">Annexe ligne par ligne des fichiers critiques</a></li>')
$lines.Add('      </ol>')
$lines.Add('    </section>')

$lines.Add('    <section class="card" id="symfony">')
$lines.Add('      <h2>1) Comprendre Symfony rapidement</h2>')
$lines.Add('      <div class="flow-step"><strong>Etape 1:</strong> Le navigateur appelle une URL. Symfony entre via <code class="inline">public/index.php</code> puis instancie <code class="inline">App\Kernel</code>.</div>')
$lines.Add('      <div class="flow-step"><strong>Etape 2:</strong> Le Kernel charge la config (<code class="inline">config/packages/*.yaml</code>) et toutes les classes de <code class="inline">src/</code> comme services.</div>')
$lines.Add('      <div class="flow-step"><strong>Etape 3:</strong> Le routeur lit les attributs <code class="inline">#[Route]</code> dans les controllers et choisit la methode cible.</div>')
$lines.Add('      <div class="flow-step"><strong>Etape 4:</strong> Le controller appelle les services metier (ForumService, MessagingService, GroqAiService...).</div>')
$lines.Add('      <div class="flow-step"><strong>Etape 5:</strong> Doctrine lit/ecrit la base via entites/repositories, puis Symfony rend Twig (HTML) ou JSON pour AJAX.</div>')
$lines.Add('      <div class="callout">Regle d or pour expliquer au prof: <strong>Controller = HTTP</strong>, <strong>Service = metier</strong>, <strong>Repository = SQL/lecture base</strong>, <strong>Entity = modele table</strong>, <strong>Twig+JS = UI</strong>.</div>')
$lines.Add('    </section>')

$lines.Add('    <section class="card" id="features">')
$lines.Add('      <h2>2) Cartographie des fonctionnalites demandees</h2>')
$lines.Add('      <table class="feature-map">')
$lines.Add('        <thead><tr><th>Fonctionnalite</th><th>Chemin principal</th><th>Preuve dans le code</th></tr></thead>')
$lines.Add('        <tbody>')
$lines.Add('          <tr><td>Rating (etoiles)</td><td>Route <code class="inline">POST /forum/rating/{id}</code></td><td>RatingController + Rating entity + _rating.html.twig + fetch AJAX</td></tr>')
$lines.Add('          <tr><td>Likes/Reactions + stats</td><td>Entity Reaction table <code class="inline">likes</code></td><td>ReactionService/ReactionRepository + ForumService map stats + Twig compteurs</td></tr>')
$lines.Add('          <tr><td>Commentaires + nombre commentaires</td><td>Comment entity + buildCommentTrees</td><td>ForumService + CommentRepository + _comments.html.twig</td></tr>')
$lines.Add('          <tr><td>Badwords</td><td>ContentFilterService</td><td>Filter replace/block + table bad_words + migration seed</td></tr>')
$lines.Add('          <tr><td>Partage de post en message</td><td>Route <code class="inline">POST /forum/{id}/share</code></td><td>ForumController -> ForumService -> MessagingService::sharePost + PostShare entity</td></tr>')
$lines.Add('          <tr><td>Messages AJAX</td><td>Routes <code class="inline">/messages/chat/{id}/send</code> et <code class="inline">/sync</code></td><td>MessageController + JS fetch + payload JSON</td></tr>')
$lines.Add('          <tr><td>Messages vocaux</td><td>MediaRecorder + upload audio/webm</td><td>chat.html.twig JS + MessageType mime audio/* + MessagingService metadata is_voice</td></tr>')
$lines.Add('          <tr><td>IA Tuni-Bot</td><td>Routes <code class="inline">/tuni-bot</code>, <code class="inline">/tuni-bot/ask</code></td><td>DestinationAssistantController + GroqAiService + repos matches + UI cartes</td></tr>')
$lines.Add('        </tbody>')
$lines.Add('      </table>')
$lines.Add('      <div class="kpi">')
$lines.Add('        <span>Important: pas de "bundle rating" externe dans composer.json</span>')
$lines.Add('        <span>Le rating est un module metier interne (entity+controller+twig+js)</span>')
$lines.Add('      </div>')
$lines.Add('    </section>')

$lines.Add('    <section class="card" id="flow-rating">')
$lines.Add('      <h2>3) Flow metier du rating (etape par etape)</h2>')
$lines.Add('      <ol>')
$lines.Add('        <li>Dans l interface forum, l utilisateur clique une etoile dans <code class="inline">templates/forum/_rating.html.twig</code>.</li>')
$lines.Add('        <li>Le JS envoie <code class="inline">fetch(/forum/rating/{postId})</code> en POST avec <code class="inline">value</code>.</li>')
$lines.Add('        <li><code class="inline">RatingController::rate()</code> valide la note (1..5).</li>')
$lines.Add('        <li>Si la note de l utilisateur existe deja pour ce post: update; sinon insertion.</li>')
$lines.Add('        <li>Le repository calcule la moyenne SQL via <code class="inline">AVG(r.value)</code>.</li>')
$lines.Add('        <li>Retour JSON: success, average, count, userRating.</li>')
$lines.Add('        <li>Le front met a jour instantanement les etoiles actives + moyenne + compteur.</li>')
$lines.Add('      </ol>')
$lines.Add('    </section>')

$lines.Add('    <section class="card" id="flow-forum">')
$lines.Add('      <h2>4) Flow metier forum (likes/comments/share/badwords)</h2>')
$lines.Add('      <h3>4.1 Likes et statistiques</h3>')
$lines.Add('      <ol>')
$lines.Add('        <li>Le clic like ouvre un panel de reactions (like/love/haha/grr).</li>')
$lines.Add('        <li>Le formulaire POST appelle <code class="inline">/forum/{id}/react</code> ou <code class="inline">/forum/comments/{id}/react</code>.</li>')
$lines.Add('        <li>ReactionService::toggle applique regle idempotente: meme reaction = retire, reaction differente = remplace.</li>')
$lines.Add('        <li>ReactionRepository regroupe par target et reaction pour calculer les compteurs.</li>')
$lines.Add('        <li>ForumService injecte ces stats dans le payload post/comment vers Twig.</li>')
$lines.Add('      </ol>')
$lines.Add('      <h3>4.2 Nombre de commentaires</h3>')
$lines.Add('      <ol>')
$lines.Add('        <li>ForumService::countCommentsByPost() compte les commentaires par post.</li>')
$lines.Add('        <li>Le template affiche <code class="inline">{{ comments_total }}</code> dans la card.</li>')
$lines.Add('      </ol>')
$lines.Add('      <h3>4.3 Badwords</h3>')
$lines.Add('      <ol>')
$lines.Add('        <li>ContentFilterService charge les badwords depuis DB (ou defaults si DB vide).</li>')
$lines.Add('        <li>Chaque mot a une action: <code class="inline">replace</code>, <code class="inline">block</code>, <code class="inline">moderate</code>.</li>')
$lines.Add('        <li>Dans ForumService et MessagingService, le texte est filtre avant persist.</li>')
$lines.Add('        <li>Si action block: rejection user avec message d erreur metier.</li>')
$lines.Add('      </ol>')
$lines.Add('      <h3>4.4 Partage de post dans message</h3>')
$lines.Add('      <ol>')
$lines.Add('        <li>Le panel share propose recherche multi destinataires + note libre.</li>')
$lines.Add('        <li>POST <code class="inline">/forum/{id}/share</code> avec CSRF + receiver_ids[] + share_note.</li>')
$lines.Add('        <li>ForumController valide les ids puis appelle ForumService::sharePost().</li>')
$lines.Add('        <li>ForumService delegue a MessagingService::sharePost().</li>')
$lines.Add('        <li>MessagingService cree un Message (sharedPost) pour chaque recepteur + cree PostShare de traabilite.</li>')
$lines.Add('      </ol>')
$lines.Add('    </section>')

$lines.Add('    <section class="card" id="flow-messages">')
$lines.Add('      <h2>5) Flow metier messages AJAX + vocal</h2>')
$lines.Add('      <h3>5.1 Envoi AJAX texte/fichier</h3>')
$lines.Add('      <ol>')
$lines.Add('        <li>Le formulaire chat envoie POST sur <code class="inline">/messages/chat/{id}/send</code>.</li>')
$lines.Add('        <li>MessageType valide: taille texte, presence texte/fichier/share, mime autorises.</li>')
$lines.Add('        <li>MessagingService::sendMessage applique badwords, limite 1000, stocke piece jointe, persiste message.</li>')
$lines.Add('        <li>Controller retourne JSON <code class="inline">{success, messages[]}</code>.</li>')
$lines.Add('      </ol>')
$lines.Add('      <h3>5.2 Synchronisation live</h3>')
$lines.Add('      <ol>')
$lines.Add('        <li>Le front poll <code class="inline">/messages/chat/{id}/sync?last_id=...</code> toutes les 3 secondes.</li>')
$lines.Add('        <li>MessageRepository lit uniquement les nouvelles lignes > last_id.</li>')
$lines.Add('      </ol>')
$lines.Add('      <h3>5.3 Messages vocaux</h3>')
$lines.Add('      <ol>')
$lines.Add('        <li>Le bouton micro lance <code class="inline">navigator.mediaDevices.getUserMedia({audio:true})</code>.</li>')
$lines.Add('        <li>MediaRecorder produit un blob webm, envoye comme attachment.</li>')
$lines.Add('        <li>Le backend detecte audio => metadata <code class="inline">is_voice=true</code>.</li>')
$lines.Add('        <li>Le front rend un composant voice note avec lecture/pause/duree + animation wave bars.</li>')
$lines.Add('      </ol>')
$lines.Add('    </section>')

$lines.Add('    <section class="card" id="flow-ai">')
$lines.Add('      <h2>6) Flow metier IA Tuni-Bot</h2>')
$lines.Add('      <ol>')
$lines.Add('        <li>GET <code class="inline">/tuni-bot</code> charge ou cree une conversation active en session.</li>')
$lines.Add('        <li>POST <code class="inline">/tuni-bot/ask</code> valide CSRF + message (non vide, <=500).</li>')
$lines.Add('        <li>Le controller detecte l intention (greeting/features/tunisie/destination/produit).</li>')
$lines.Add('        <li>Si besoin, il interroge <code class="inline">DestinationRepository::findAssistantMatches</code> et <code class="inline">MaterielRepository::findAssistantMatches</code>.</li>')
$lines.Add('        <li>Le fallback metier est construit localement (sans IA) pour robustesse.</li>')
$lines.Add('        <li>Si la cle Groq existe et le contexte le justifie, <code class="inline">GroqAiService::composeDestinationAssistantReply</code> reformule avec prompt strict.</li>')
$lines.Add('        <li>Le systeme sauvegarde user_message + assistant_message dans la conversation session et renvoie JSON.</li>')
$lines.Add('        <li>Le front ajoute les bulles et les cartes destinations/produits en direct.</li>')
$lines.Add('      </ol>')
$lines.Add('      <div class="callout">Filtre de perimetre: Tuni-Bot reste volontairement limite a Tunisie + catalogues TuniVoyage + fonctionnalites app.</div>')
$lines.Add('    </section>')

$lines.Add('    <section class="card" id="provenance">')
$lines.Add('      <h2>7) Provenance technique: qui fait quoi ?</h2>')
$lines.Add('      <div class="grid">')
$lines.Add('        <div class="callout ok"><strong>Code ecrit dans le projet:</strong><br>Controllers, Services, Entities, Repositories, Twig, JS metier, filtres badwords, logique Tuni-Bot.</div>')
$lines.Add('        <div class="callout"><strong>Framework Symfony:</strong><br>Routing, DI/autowire, Security, Forms, Twig bridge, HttpClient, CSRF.</div>')
$lines.Add('        <div class="callout"><strong>Doctrine ORM:</strong><br>Mapping entites, QueryBuilder, EntityManager, migrations.</div>')
$lines.Add('        <div class="callout"><strong>API externe IA:</strong><br>Groq Chat Completions appelee depuis GroqAiService.</div>')
$lines.Add('      </div>')
$lines.Add('      <p class="mini">Important oral: le "rating bundle" n est pas un bundle externe installe; c est un module interne developpe dans ce codebase.</p>')
$lines.Add('    </section>')

$lines.Add('    <section class="card" id="questions">')
$lines.Add('      <h2>8) Questions probables du prof (avec reponses techniques)</h2>')
$lines.Add('      <ol>')
$lines.Add('        <li><strong>Pourquoi utiliser un service metier au lieu de tout mettre dans le controller ?</strong><br>Pour separer HTTP et metier, faciliter tests, reusabilite, maintenance.</li>')
$lines.Add('        <li><strong>Comment eviter doublons de likes ?</strong><br>Contrainte unique user_id+target_type+target_id dans Reaction + toggle idempotent.</li>')
$lines.Add('        <li><strong>Comment tu garantis qu un message vide ne passe pas ?</strong><br>Validation formulaire + regle metier service (texte/fichier/share obligatoire).</li>')
$lines.Add('        <li><strong>Comment les badwords sont administres ?</strong><br>Table bad_words avec action; fallback interne si table vide ou indisponible.</li>')
$lines.Add('        <li><strong>Comment marche le partage de post ?</strong><br>POST share -> envoi message avec shared_post_id + entree PostShare pour audit.</li>')
$lines.Add('        <li><strong>Pourquoi AJAX ici ?</strong><br>UX instantanee: envoyer/synchroniser sans rechargement complet de page.</li>')
$lines.Add('        <li><strong>Comment securiser l API IA ?</strong><br>CSRF, IsGranted ROLE_USER, sanitization reponse, fallback local si IA indisponible.</li>')
$lines.Add('        <li><strong>Comment tu limites le cout IA ?</strong><br>Contexte compact, historique tronque, max tokens configure, appel IA conditionnel.</li>')
$lines.Add('      </ol>')
$lines.Add('      <div class="callout danger">Point a connaitre a l oral: il existe deux scripts chat (inline dans chat.html.twig et _chat_scripts.html.twig). Le script _chat_scripts est garde-fou par data-chat-shell; selon le DOM actuel il peut rester inactif, et le script inline prend le relais.</div>')
$lines.Add('    </section>')

$lines.Add('    <section class="card" id="annexe">')
$lines.Add('      <h2>9) Annexe - Explication ligne par ligne des fichiers critiques</h2>')
$lines.Add('      <p>Chaque ligne affiche: numero, code exact du projet, puis interpretation technique.</p>')
$lines.Add('      <p class="mini">Astuce revision: commence par les fichiers controllers/services, puis termine par Twig+JS.</p>')

$totalAnalyzedLines = 0

foreach ($spec in $fileSpecs) {
    $relativePath = [string]$spec.Path
    $absolutePath = Join-Path (Get-Location) $relativePath

    if (-not (Test-Path $absolutePath)) {
        $lines.Add('      <h3 class="file-title">' + (HtmlEncode $relativePath) + '</h3>')
        $lines.Add('      <div class="callout danger">Fichier introuvable dans le workspace au moment de la generation.</div>')
        continue
    }

    $content = Get-Content $absolutePath
    $lineCount = $content.Count
    $totalAnalyzedLines += $lineCount

    $anchor = ($relativePath -replace '[^A-Za-z0-9]+','-').Trim('-')
    $lines.Add('      <h3 class="file-title" id="file-' + (HtmlEncode $anchor) + '">' + (HtmlEncode $relativePath) + '</h3>')
    $lines.Add('      <div class="kpi">')
    $lines.Add('        <span><strong>Feature:</strong> ' + (HtmlEncode ([string]$spec.Feature)) + '</span>')
    $lines.Add('        <span><strong>Lignes:</strong> ' + $lineCount + '</span>')
    $lines.Add('        <span><strong>Role:</strong> ' + (HtmlEncode ([string]$spec.Why)) + '</span>')
    $lines.Add('      </div>')

    $lines.Add('      <table class="line-table">')
    $lines.Add('        <thead><tr><th>Ligne</th><th>Code</th><th>Explication technique</th></tr></thead>')
    $lines.Add('        <tbody>')

    for ($i = 0; $i -lt $content.Count; $i++) {
        $lineNo = $i + 1
        $rawLine = [string]$content[$i]
        $codeEsc = HtmlEncode $rawLine
        $exp = ExplainLine $rawLine $relativePath $lineNo
        $expEsc = HtmlEncode $exp

        $lines.Add('          <tr>')
        $lines.Add('            <td>' + $lineNo + '</td>')
        $lines.Add('            <td class="code">' + $codeEsc + '</td>')
        $lines.Add('            <td>' + $expEsc + '</td>')
        $lines.Add('          </tr>')
    }

    $lines.Add('        </tbody>')
    $lines.Add('      </table>')
}

$lines.Add('      <div class="callout ok" style="margin-top:16px;">Total lignes analysees dans cette annexe: ' + $totalAnalyzedLines + '.</div>')
$lines.Add('    </section>')

$lines.Add('    <section class="card">')
$lines.Add('      <h2>10) Plan de revision oral (3 passages)</h2>')
$lines.Add('      <ol>')
$lines.Add('        <li><strong>Passage 1:</strong> Lire uniquement controllers + routes, et raconter chaque endpoint sans regarder le texte.</li>')
$lines.Add('        <li><strong>Passage 2:</strong> Lire services et expliquer les regles metier (validation, filtrage, permissions, stats).</li>')
$lines.Add('        <li><strong>Passage 3:</strong> Simuler les questions pieges (securite CSRF, idempotence reactions, fallback IA, SQL scoring).</li>')
$lines.Add('      </ol>')
$lines.Add('      <p class="mini">Fin du document.</p>')
$lines.Add('    </section>')

$lines.Add('  </div>')
$lines.Add('</body>')
$lines.Add('</html>')

Set-Content -Path $outputPath -Value $lines -Encoding UTF8

$generatedLines = (Get-Content $outputPath).Count
Write-Output ("OUTPUT_FILE=" + $outputPath)
Write-Output ("OUTPUT_LINES=" + $generatedLines)
