<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PIDEV-3A13-TUNIVOYAGE-USER-FORUM</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(appUrl('assets/css/style.css')) ?>">
</head>
<body class="<?= htmlspecialchars(trim((string) ($bodyClass ?? ''))) ?>">
    <?php
        $role = strtoupper((string) ($_SESSION['role'] ?? ''));
        $isAdmin = ($role === 'ROLE_ADMIN');
        $userPhotoUrl = profilePhotoUrl($_SESSION['photo_profil'] ?? '');
    ?>
    <?php if(empty($hideGlobalNav)): ?>
        <nav class="navbar">
            <div class="logo">
                <h2 class="logo-title">TuniVoyage</h2>
            </div>
            <div class="nav-links nav-main-links">
                <a href="<?= htmlspecialchars(appUrl('index.php?action=home')) ?>" class="nav-link">Home</a>
                <?php if(!$isAdmin): ?>
                    <a href="<?= htmlspecialchars(appUrl('destinations')) ?>" class="nav-link">Destinations</a>
                    <a href="<?= htmlspecialchars(appUrl('boutique')) ?>" class="nav-link">Boutique</a>
                    <?php if(isset($_SESSION['username'])): ?>
                        <a href="<?= htmlspecialchars(appUrl('mes-reservations')) ?>" class="nav-link">Reservations</a>
                    <?php endif; ?>
                    <a href="<?= htmlspecialchars(appUrl('forum/')) ?>" class="nav-link">Forum</a>
                    <a href="<?= htmlspecialchars(appUrl('messages/')) ?>" class="nav-link">Messages</a>
                    <?php if(isset($_SESSION['username'])): ?>
                        <a href="<?= htmlspecialchars(appUrl('reclamations')) ?>" class="nav-link">Reclamations</a>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if($isAdmin): ?>
                    <a href="<?= htmlspecialchars(appUrl('index.php?action=admin_dashboard')) ?>" class="nav-link">Admin</a>
                <?php endif; ?>
            </div>
            <div class="user-info nav-user">
                <?php if(isset($_SESSION['username'])): ?>
                    <a href="<?= htmlspecialchars(appUrl('index.php?action=profile')) ?>" class="nav-profile-link">
                        <?php if($userPhotoUrl !== ''): ?>
                            <img src="<?= htmlspecialchars($userPhotoUrl) ?>" alt="Profile photo" class="nav-avatar">
                        <?php else: ?>
                            <span class="nav-avatar nav-avatar-fallback"><?= htmlspecialchars(strtoupper(substr((string) ($_SESSION['username'] ?? 'U'), 0, 1))) ?></span>
                        <?php endif; ?>
                        <span>Bienvenue, <?= htmlspecialchars($_SESSION['username']) ?></span>
                    </a>
                    <?php if($isAdmin): ?>
                        <span class="role-chip">(ROLE_ADMIN)</span>
                    <?php endif; ?>
                    <a href="<?= htmlspecialchars(appUrl('index.php?action=profile')) ?>" class="nav-link nav-link-small">Profil</a>
                    <?php if($isAdmin): ?>
                        <a href="<?= htmlspecialchars(appUrl('admin/destination')) ?>" class="nav-link nav-link-small">Gestion voyages</a>
                        <a href="<?= htmlspecialchars(appUrl('admin/boutique/materiels')) ?>" class="nav-link nav-link-small">Boutique</a>
                        <a href="<?= htmlspecialchars(appUrl('admin/reclamations')) ?>" class="nav-link nav-link-small">Reclamations</a>
                    <?php endif; ?>
                    <a href="<?= htmlspecialchars(appUrl('logout/')) ?>" class="nav-link nav-link-small">Deconnexion</a>
                <?php else: ?>
                    <a href="<?= htmlspecialchars(appUrl('login/')) ?>" class="nav-link">Connexion</a>
                    <a href="<?= htmlspecialchars(appUrl('index.php?action=register')) ?>" class="nav-link">Inscription</a>
                <?php endif; ?>
            </div>
        </nav>
    <?php endif; ?>
    <div class="container<?= !empty($fullWidthContainer) ? ' container-fluid' : '' ?>">
        <?php if(isset($_SESSION['message'])): ?>
            <div class="card flash flash-success">
                <?= htmlspecialchars($_SESSION['message']) ?>
            </div>
            <?php unset($_SESSION['message']); ?>
        <?php endif; ?>

        <?php if(isset($_SESSION['error'])): ?>
            <div class="card flash flash-error">
                <?= htmlspecialchars($_SESSION['error']) ?>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
