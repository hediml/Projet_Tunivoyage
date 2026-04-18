<?php
    $role = strtoupper((string) ($_SESSION['role'] ?? ''));
    $isAdmin = ($role === 'ROLE_ADMIN');
    $isLoggedIn = isset($_SESSION['username']);
    $userPhotoUrl = profilePhotoUrl($_SESSION['photo_profil'] ?? '');
    $userEmail = trim((string) ($_SESSION['email'] ?? ''));
    $currentRequestUri = strtolower((string) ($_SERVER['REQUEST_URI'] ?? ''));
    $legacyHomeActive = strpos($currentRequestUri, 'action=home') !== false
        || preg_match('#/(?:index\.php|home)(?:\?.*)?$#', $currentRequestUri) === 1
        || preg_match('#^/$#', $currentRequestUri) === 1;
    $legacyIsActive = static function(array $needles) use ($currentRequestUri): bool {
        foreach($needles as $needle) {
            if($needle !== '' && strpos($currentRequestUri, strtolower($needle)) !== false) {
                return true;
            }
        }

        return false;
    };

    $isAuthPage = $legacyIsActive(['action=login', '/login', 'action=register', '/register', 'action=face_login', '/face-login']);
    $isAdminArea = $legacyIsActive(['action=admin_dashboard', 'action=admin_', '/admin']);
    $homeUrl = appUrl('index.php?action=home');
    $adminUrl = appUrl('admin/');
    $destinationsUrl = appUrl('destinations');
    $reservationsUrl = appUrl('mes-reservations');
    $calendarUrl = appUrl('calendrier-voyages');
    $shopUrl = appUrl('boutique');
    $forumUrl = appUrl('forum/');
    $messagesUrl = appUrl('messages/');
    $reclamationsUrl = appUrl('reclamations');
    $profileUrl = appUrl('index.php?action=profile');
    $loginUrl = appUrl('login/');
    $registerUrl = appUrl('index.php?action=register');
    $logoutUrl = appUrl('logout/');

    $bodyClasses = array_filter([
        'shell-body',
        $isAdminArea ? 'admin-body' : 'client-body',
        $isLoggedIn ? 'is-authenticated' : 'is-guest',
        'legacy-shell',
        trim((string) ($bodyClass ?? ''))
    ]);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>TuniVoyage</title>
    <script>
        (() => {
            try {
                const storedTheme = localStorage.getItem('tunivoyage-theme');
                const resolvedTheme = storedTheme === 'dark' || storedTheme === 'light'
                    ? storedTheme
                    : (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
                document.documentElement.dataset.theme = resolvedTheme;
                document.documentElement.style.colorScheme = resolvedTheme;
            } catch (error) {
                document.documentElement.dataset.theme = 'light';
                document.documentElement.style.colorScheme = 'light';
            }
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Sora:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= htmlspecialchars(appUrl('assets/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(appUrl('styles/app.css')) ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(appUrl('styles/eco-horizon.css')) ?>">
    <script src="<?= htmlspecialchars(appUrl('assets/js/theme-toggle.js')) ?>" defer></script>
</head>
<body class="<?= htmlspecialchars(implode(' ', $bodyClasses)) ?>">
    <div class="page-atmosphere" aria-hidden="true">
        <span class="atmosphere-layer is-forest" data-eco-depth="-0.03"></span>
        <span class="atmosphere-layer is-sea" data-eco-depth="0.02"></span>
        <span class="atmosphere-layer is-desert" data-eco-depth="0.05"></span>
        <span class="atmosphere-particles is-leaves" data-eco-depth="0.08"></span>
        <span class="atmosphere-particles is-ripples" data-eco-depth="0.03"></span>
        <span class="atmosphere-particles is-sand" data-eco-depth="0.09"></span>
    </div>
    <div class="site-backdrop" aria-hidden="true">
        <span class="site-backdrop-aurora site-backdrop-ocean"></span>
        <span class="site-backdrop-aurora site-backdrop-forest"></span>
        <span class="site-backdrop-aurora site-backdrop-desert"></span>
        <span class="site-backdrop-grid"></span>
    </div>

    <?php if(empty($hideGlobalNav)): ?>
        <header class="site-header <?= $isAdminArea ? 'site-header-admin' : 'site-header-client' ?>">
            <div class="container header-inner">
                <a class="brand" href="<?= htmlspecialchars($isAdminArea ? $adminUrl : $homeUrl) ?>">
                    <span class="brand-mark">TV</span>
                    <span class="brand-copy">
                        <small><?= $isAdminArea ? 'Espace gestion' : 'Interface boutique unifiee' ?></small>
                        <strong>TuniVoyage</strong>
                    </span>
                </a>

                <?php if(!$isAuthPage): ?>
                <div class="site-nav-shell">
                    <nav class="site-nav">
                        <?php if($isAdminArea): ?>
                            <a href="<?= htmlspecialchars($adminUrl) ?>" class="<?= $legacyIsActive(['action=admin_dashboard', '/admin']) ? 'is-active' : '' ?>">Tableau de bord</a>
                            <a href="<?= htmlspecialchars(appUrl('admin/destination')) ?>" class="<?= $legacyIsActive(['admin/destination', 'action=admin_destination']) ? 'is-active' : '' ?>">Voyages</a>
                            <a href="<?= htmlspecialchars(appUrl('admin/boutique/materiels')) ?>" class="<?= $legacyIsActive(['admin/boutique', 'action=admin_boutique']) ? 'is-active' : '' ?>">Boutique</a>
                            <a href="<?= htmlspecialchars(appUrl('admin/reclamations')) ?>" class="<?= $legacyIsActive(['admin/reclamations', 'action=admin_reclamations']) ? 'is-active' : '' ?>">Reclamations</a>
                            <a href="<?= htmlspecialchars(appUrl('admin/users/')) ?>" class="<?= $legacyIsActive(['admin/users', 'action=admin_users']) ? 'is-active' : '' ?>">Utilisateurs</a>
                            <a href="<?= htmlspecialchars($homeUrl) ?>" class="<?= $legacyHomeActive ? 'is-active' : '' ?>">Voir le site</a>
                        <?php else: ?>
                            <a href="<?= htmlspecialchars($homeUrl) ?>" class="<?= $legacyHomeActive ? 'is-active' : '' ?>">Accueil</a>
                            <?php if(!$isAdmin): ?>
                                <a href="<?= htmlspecialchars($destinationsUrl) ?>" class="<?= $legacyIsActive(['destinations']) ? 'is-active' : '' ?>">Destinations</a>
                                <?php if($isLoggedIn): ?>
                                    <a href="<?= htmlspecialchars($reservationsUrl) ?>" class="<?= $legacyIsActive(['mes-reservations']) ? 'is-active' : '' ?>">Reservations</a>
                                <?php endif; ?>
                            <?php endif; ?>
                            <a href="<?= htmlspecialchars($calendarUrl) ?>" class="<?= $legacyIsActive(['calendrier-voyages']) ? 'is-active' : '' ?>">Calendrier</a>
                            <a href="<?= htmlspecialchars(appUrl('chatbot')) ?>" class="<?= $legacyIsActive(['chatbot']) ? 'is-active' : '' ?>">Chatbot IA</a>
                            <?php if(!$isAdmin): ?>
                                <a href="<?= htmlspecialchars($shopUrl) ?>" class="<?= $legacyIsActive(['boutique']) ? 'is-active' : '' ?>">Boutique</a>
                                <a href="<?= htmlspecialchars($forumUrl) ?>" class="<?= $legacyIsActive(['forum/', 'action=posts']) ? 'is-active' : '' ?>">Forum</a>
                            <?php endif; ?>
                            <?php if($isLoggedIn): ?>
                                <?php if(!$isAdmin): ?>
                                    <a href="<?= htmlspecialchars($messagesUrl) ?>" class="<?= $legacyIsActive(['messages/', 'action=messages', 'action=chat']) ? 'is-active' : '' ?>">Messages</a>
                                    <a href="<?= htmlspecialchars($reclamationsUrl) ?>" class="<?= $legacyIsActive(['reclamations']) ? 'is-active' : '' ?>">Reclamations</a>
                                <?php endif; ?>
                                <a href="<?= htmlspecialchars($profileUrl) ?>" class="<?= $legacyIsActive(['action=profile', '/profile']) ? 'is-active' : '' ?>">Mon profil</a>
                            <?php endif; ?>
                            <?php if($isAdmin): ?>
                                <a href="<?= htmlspecialchars($adminUrl) ?>" class="<?= $legacyIsActive(['action=admin_dashboard', '/admin']) ? 'is-active' : '' ?>">Administration</a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </nav>
                </div>
                <?php endif; ?>

                <div class="header-user">
                    <?php if($isLoggedIn): ?>
                        <a class="header-profile-link" href="<?= htmlspecialchars($profileUrl) ?>">
                            <?php if($userPhotoUrl !== ''): ?>
                                <img class="header-avatar" src="<?= htmlspecialchars($userPhotoUrl) ?>" alt="<?= htmlspecialchars((string) ($_SESSION['username'] ?? 'Utilisateur')) ?>">
                            <?php else: ?>
                                <span class="header-avatar header-avatar-fallback"><?= htmlspecialchars(strtoupper(substr((string) ($_SESSION['username'] ?? 'U'), 0, 1))) ?></span>
                            <?php endif; ?>
                            <span class="header-profile-text">
                                <strong><?= htmlspecialchars((string) ($_SESSION['username'] ?? 'Utilisateur')) ?></strong>
                                <small><?= htmlspecialchars($userEmail !== '' ? $userEmail : ($isAdmin ? 'Administrateur TuniVoyage' : 'Client TuniVoyage')) ?></small>
                            </span>
                        </a>
                        <div class="header-user-actions">
                            <button type="button" class="btn btn-secondary btn-small btn-theme-toggle" data-theme-toggle aria-pressed="false">Mode sombre</button>
                            <a class="btn btn-danger btn-small" href="<?= htmlspecialchars($logoutUrl) ?>">Deconnexion</a>
                        </div>
                    <?php else: ?>
                        <div class="header-user-actions">
                            <button type="button" class="btn btn-secondary btn-small btn-theme-toggle" data-theme-toggle aria-pressed="false">Mode sombre</button>
                            <a class="btn btn-secondary btn-small" href="<?= htmlspecialchars($loginUrl) ?>">Connexion</a>
                            <a class="btn btn-primary btn-small" href="<?= htmlspecialchars($registerUrl) ?>">Inscription</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </header>
    <?php endif; ?>

    <main class="container page-shell legacy-page-shell<?= !empty($fullWidthContainer) ? ' container-fluid' : '' ?>">
        <?php if(isset($_SESSION['message'])): ?>
            <article class="flash flash-success"><?= htmlspecialchars($_SESSION['message']) ?></article>
            <?php unset($_SESSION['message']); ?>
        <?php endif; ?>

        <?php if(isset($_SESSION['error'])): ?>
            <article class="flash flash-error"><?= htmlspecialchars($_SESSION['error']) ?></article>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
