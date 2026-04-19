<?php
$isLoggedIn = isAuthenticated();
$isAdmin = $isLoggedIn && isAdminRole();
$displayName = trim((string) ($_SESSION['username'] ?? 'Voyageur'));
$displayEmail = trim((string) ($_SESSION['email'] ?? ''));
$dashboardStats = is_array($dashboardStats ?? null) ? $dashboardStats : [];
$reservationsCount = (int) ($dashboardStats['reservations'] ?? 0);
$messagesCount = (int) ($dashboardStats['messages'] ?? 0);
$loyaltyPoints = (int) ($dashboardStats['loyalty_points'] ?? 0);
$destinationsCount = (int) ($dashboardStats['destinations'] ?? 0);
$profileUrl = appUrl('index.php?action=profile');
$loginHomeUrl = appUrl('login/?next=' . urlencode('index.php?action=home'));
$forumUrl = $isLoggedIn
    ? appUrl('forum/')
    : appUrl('login/?next=' . urlencode('index.php?action=posts'));
$messagesUrl = $isLoggedIn
    ? appUrl('messages/')
    : appUrl('login/?next=' . urlencode('index.php?action=messages'));
$destinationsUrl = appUrl('destinations');
$boutiqueUrl = appUrl('boutique');
$reclamationsUrl = $isLoggedIn
    ? appUrl('reclamations')
    : appUrl('login/?next=' . urlencode('/reclamations'));
$reservationsUrl = $isLoggedIn
    ? appUrl('mes-reservations')
    : appUrl('login/?next=' . urlencode('/mes-reservations'));
$heroTitle = $isLoggedIn
    ? "Bonjour, " . ($displayName !== '' ? $displayName : $displayEmail) . "!"
    : 'Bienvenue sur votre espace client TuniVoyage';
$heroText = $isLoggedIn
    ? "Retrouvez vos destinations, boutique, reservations, reclamations, profil, forum et messages depuis cette page d accueil."
    : "Consultez l accueil librement, puis choisissez Connexion pour acceder a vos reservations, reclamations, profil, forum et messagerie.";
$services = [
    [
        'title' => 'Destinations',
        'text' => 'Decouvrez nos meilleures destinations en Tunisie.',
        'icon' => '&#128506;',
        'href' => $destinationsUrl,
        'note' => ($destinationsCount > 0 ? $destinationsCount . ' destinations' : 'Explorer maintenant'),
        'disabled' => false
    ],
    [
        'title' => 'Mes reservations',
        'text' => 'Consultez et gerez vos reservations client.',
        'icon' => '&#128197;',
        'href' => $reservationsUrl,
        'note' => ($isLoggedIn ? $reservationsCount . ' reservation(s)' : 'Connexion requise'),
        'disabled' => false
    ],
    [
        'title' => 'Forum',
        'text' => 'Partagez vos experiences avec d autres voyageurs.',
        'icon' => '&#128172;',
        'href' => $forumUrl,
        'note' => ($isLoggedIn ? 'Acces direct' : 'Connexion requise'),
        'disabled' => false
    ],
    [
        'title' => 'Messages',
        'text' => 'Suivez vos conversations et repondez en temps reel.',
        'icon' => '&#9993;',
        'href' => $messagesUrl,
        'note' => ($isLoggedIn ? $messagesCount . ' message(s)' : 'Connexion requise'),
        'disabled' => false
    ],
    [
        'title' => 'Boutique',
        'text' => 'Achetez du materiel et des accessoires pour vos sejours.',
        'icon' => '&#128717;',
        'href' => $boutiqueUrl,
        'note' => 'Acces direct',
        'disabled' => false
    ],
    [
        'title' => 'Reclamations',
        'text' => 'Envoyez une reclamation ou consultez vos demandes.',
        'icon' => '&#9888;',
        'href' => $reclamationsUrl,
        'note' => ($isLoggedIn ? 'Acces direct' : 'Connexion requise'),
        'disabled' => false
    ]
];
?>

<div class="legacy-home-shell">
    <section class="section-head legacy-section-head">
        <div>
            <span class="eyebrow"><?= $isLoggedIn ? 'Espace client' : 'Bienvenue' ?></span>
            <h1><?= htmlspecialchars($heroTitle) ?></h1>
            <p><?= htmlspecialchars($heroText) ?></p>
        </div>
        <div class="action-row">
            <a href="<?= htmlspecialchars($destinationsUrl) ?>" class="btn btn-primary">Explorer les destinations</a>
            <?php if($isLoggedIn && !$isAdmin): ?>
                <a href="<?= htmlspecialchars($reservationsUrl) ?>" class="btn btn-secondary">Mes reservations</a>
            <?php elseif($isLoggedIn): ?>
                <a href="<?= htmlspecialchars($profileUrl) ?>" class="btn btn-secondary">Mon profil</a>
            <?php else: ?>
                <a href="<?= htmlspecialchars($loginHomeUrl) ?>" class="btn btn-secondary">Connexion</a>
            <?php endif; ?>
        </div>
    </section>

    <section class="stats-grid legacy-home-stats">
        <article class="stat-card">
            <span class="eyebrow">Reservations</span>
            <strong><?= $isLoggedIn ? $reservationsCount : 0 ?></strong>
            <p>Vos reservations client suivent maintenant le meme habillage que les pages Symfony.</p>
        </article>
        <article class="stat-card">
            <span class="eyebrow">Messages</span>
            <strong><?= $isLoggedIn ? $messagesCount : 0 ?></strong>
            <p>Gardez un acces rapide a vos conversations depuis le meme layout unifie.</p>
        </article>
        <article class="stat-card">
            <span class="eyebrow">Points fidelite</span>
            <strong><?= $isLoggedIn ? $loyaltyPoints : 0 ?></strong>
            <p>Retrouvez vos indicateurs principaux dans des cartes coherentes avec reclamations et reservations.</p>
        </article>
    </section>

    <section class="panel legacy-home-services-panel" id="services">
        <div class="section-head legacy-section-head legacy-section-head-compact">
            <div>
                <span class="eyebrow">Services</span>
                <h2>Services disponibles</h2>
            </div>
            <p>
                <?= $isLoggedIn
                    ? 'Ouvrez vos destinations, reservations, votre profil et les espaces communautaires depuis la meme navigation.'
                    : 'La page reste publique, puis vous retrouvez vos espaces client apres la connexion.' ?>
            </p>
        </div>

        <div class="card-grid">
            <?php foreach($services as $service): ?>
                <?php if(empty($service['disabled'])): ?>
                    <a href="<?= htmlspecialchars($service['href']) ?>" class="trip-card legacy-home-service-card">
                        <div class="trip-body">
                            <span class="pill legacy-home-service-icon"><?= $service['icon'] ?></span>
                            <h3><?= htmlspecialchars($service['title']) ?></h3>
                            <p><?= htmlspecialchars($service['text']) ?></p>
                            <div class="action-row">
                                <span class="pill"><?= htmlspecialchars($service['note']) ?></span>
                                <span class="text-link">Ouvrir</span>
                            </div>
                        </div>
                    </a>
                <?php else: ?>
                    <article class="trip-card legacy-home-service-card is-disabled">
                        <div class="trip-body">
                            <span class="pill legacy-home-service-icon"><?= $service['icon'] ?></span>
                            <h3><?= htmlspecialchars($service['title']) ?></h3>
                            <p><?= htmlspecialchars($service['text']) ?></p>
                            <div class="action-row">
                                <span class="pill pill-soft"><?= htmlspecialchars($service['note']) ?></span>
                                <span class="text-link">Bientot</span>
                            </div>
                        </div>
                    </article>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    </section>
</div>
