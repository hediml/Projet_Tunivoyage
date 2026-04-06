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
$homeUrl = appUrl('index.php?action=home');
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
$userPhotoUrl = profilePhotoUrl($_SESSION['photo_profil'] ?? '');
$heroTitle = $isLoggedIn
    ? "Bonjour, " . ($displayName !== '' ? $displayName : $displayEmail) . "!"
    : "Bienvenue sur votre espace client TuniVoyage";
$heroText = $isLoggedIn
    ? "Retrouvez vos destinations, boutique, reservations, reclamations, profil, forum et messages depuis cette page d'accueil."
    : "Consultez l'accueil librement, puis choisissez Connexion pour acceder a vos reservations, reclamations, profil, forum et messagerie.";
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
        'text' => 'Consultez et gerez vos reservations.',
        'icon' => '&#128197;',
        'href' => $reservationsUrl,
        'note' => ($isLoggedIn ? $reservationsCount . ' reservation(s)' : 'Connectez-vous'),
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
        'title' => 'Boutique',
        'text' => 'Achetez des souvenirs et produits tuniens.',
        'icon' => '&#128717;',
        'href' => $boutiqueUrl,
        'note' => 'Acces direct',
        'disabled' => false
    ],
    [
        'title' => 'Reclamations',
        'text' => 'Signalez un probleme ou faites une reclamation.',
        'icon' => '&#9888;',
        'href' => $reclamationsUrl,
        'note' => ($isLoggedIn ? 'Acces direct' : 'Connexion requise'),
        'disabled' => false
    ],
    [
        'title' => 'Chatbot IA',
        'text' => 'Assistant virtuel disponible 24h/24.',
        'icon' => '&#129302;',
        'href' => $homeUrl . '#services',
        'note' => 'Bientot disponible',
        'disabled' => true
    ]
];
?>

<div class="home-dashboard">
    <header class="home-topbar">
        <div class="home-brand">
            <a href="<?= htmlspecialchars($homeUrl) ?>" class="home-brand-link">TuniVoyage</a>
        </div>

        <nav class="home-nav">
            <a href="<?= htmlspecialchars($homeUrl) ?>" class="home-nav-link">Accueil</a>
            <?php if(!$isAdmin): ?>
                <a href="<?= htmlspecialchars($destinationsUrl) ?>" class="home-nav-link">Destinations</a>
                <a href="<?= htmlspecialchars($boutiqueUrl) ?>" class="home-nav-link">Boutique</a>
                <?php if($isLoggedIn): ?>
                    <a href="<?= htmlspecialchars($reservationsUrl) ?>" class="home-nav-link">Reservations</a>
                <?php endif; ?>
                <a href="<?= htmlspecialchars($forumUrl) ?>" class="home-nav-link">Forum</a>
                <?php if($isLoggedIn): ?>
                    <a href="<?= htmlspecialchars($messagesUrl) ?>" class="home-nav-link">Messages</a>
                    <a href="<?= htmlspecialchars($reclamationsUrl) ?>" class="home-nav-link">Reclamations</a>
                <?php endif; ?>
            <?php endif; ?>
            <?php if($isAdmin): ?>
                <a href="<?= htmlspecialchars(appUrl('index.php?action=admin_dashboard')) ?>" class="home-nav-link">Admin</a>
            <?php endif; ?>
        </nav>

        <div class="home-account">
            <?php if($isLoggedIn): ?>
                <a href="<?= htmlspecialchars($profileUrl) ?>" class="home-profile-link">
                    <?php if($userPhotoUrl !== ''): ?>
                        <img src="<?= htmlspecialchars($userPhotoUrl) ?>" alt="Profile photo" class="home-avatar">
                    <?php else: ?>
                        <span class="home-avatar home-avatar-fallback">
                            <?= htmlspecialchars(strtoupper(substr(($displayName !== '' ? $displayName : 'U'), 0, 1))) ?>
                        </span>
                    <?php endif; ?>
                    <span class="home-profile-text">
                        <strong><?= htmlspecialchars($displayName !== '' ? $displayName : 'Utilisateur') ?></strong>
                        <?php if($displayEmail !== ''): ?>
                            <small><?= htmlspecialchars($displayEmail) ?></small>
                        <?php endif; ?>
                    </span>
                </a>
                <a href="<?= htmlspecialchars(appUrl('logout/')) ?>" class="home-action-btn home-action-btn-danger">Deconnexion</a>
            <?php else: ?>
                <a href="<?= htmlspecialchars($loginHomeUrl) ?>" class="home-action-btn">Connexion</a>
                <a href="<?= htmlspecialchars(appUrl('index.php?action=register')) ?>" class="home-action-btn home-action-btn-light">Inscription</a>
            <?php endif; ?>
        </div>
    </header>

    <main class="home-shell">
        <section class="home-hero">
            <h1><?= htmlspecialchars($heroTitle) ?></h1>
            <p><?= htmlspecialchars($heroText) ?></p>
        </section>

        <section class="home-stats">
            <article class="home-stat-card">
                <div class="home-stat-copy">
                    <h2>Reservations</h2>
                    <strong><?= $isLoggedIn ? (int) $reservationsCount : 0 ?></strong>
                </div>
                <span class="home-stat-icon">&#128197;</span>
            </article>

            <article class="home-stat-card">
                <div class="home-stat-copy">
                    <h2>Messages</h2>
                    <strong><?= $isLoggedIn ? (int) $messagesCount : 0 ?></strong>
                </div>
                <span class="home-stat-icon">&#9993;</span>
            </article>

            <article class="home-stat-card">
                <div class="home-stat-copy">
                    <h2>Points fidelite</h2>
                    <strong><?= $isLoggedIn ? (int) $loyaltyPoints : 0 ?></strong>
                </div>
                <span class="home-stat-icon">&#11088;</span>
            </article>
        </section>

        <section class="home-section-title" id="services">
            <h2>Services disponibles</h2>
            <p>
                <?= $isLoggedIn
                    ? 'Ouvrez vos destinations, reservations, votre profil et les espaces communautaires depuis le menu.'
                    : 'La page est publique. Utilisez Connexion pour revenir ici avec votre espace personnel actif.' ?>
            </p>
        </section>

        <section class="home-services">
            <?php foreach($services as $service): ?>
                <a
                    href="<?= htmlspecialchars($service['href']) ?>"
                    class="home-service-card<?= !empty($service['disabled']) ? ' is-disabled' : '' ?>"
                >
                    <span class="home-service-icon"><?= $service['icon'] ?></span>
                    <h3><?= htmlspecialchars($service['title']) ?></h3>
                    <p><?= htmlspecialchars($service['text']) ?></p>
                    <span class="home-service-note"><?= htmlspecialchars($service['note']) ?></span>
                </a>
            <?php endforeach; ?>
        </section>

        <footer class="home-footer">
            <p>&copy; 2026 TuniVoyage - L aventure vous attend.</p>
            <p>Cette page se charge d abord sans compte, puis revient ici apres une connexion reussie.</p>
        </footer>
    </main>
</div>
