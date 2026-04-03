<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TuniVoyage Forum</title>
    <link rel="stylesheet" href="/hedi_web/assets/css/style.css">
</head>
<body>
    <?php
        $role = strtoupper((string) ($_SESSION['role'] ?? ''));
        $isAdmin = ($role === 'ROLE_ADMIN');
    ?>
    <?php if(empty($hideGlobalNav)): ?>
        <nav class="navbar">
            <div class="logo">
                <h2 class="logo-title">TuniVoyage</h2>
            </div>
            <div class="nav-links nav-main-links">
                <a href="/forum/" class="nav-link">Forum</a>
                <a href="/messages/" class="nav-link">Messages</a>
                <?php if($isAdmin): ?>
                    <a href="/hedi_web/index.php?action=admin_dashboard" class="nav-link">Admin</a>
                <?php endif; ?>
            </div>
            <div class="user-info nav-user">
                <?php if(isset($_SESSION['username'])): ?>
                    <span>Bienvenue, <?= htmlspecialchars($_SESSION['username']) ?></span>
                    <?php if($isAdmin): ?>
                        <span class="role-chip">(ROLE_ADMIN)</span>
                    <?php endif; ?>
                    <a href="/logout/" class="nav-link nav-link-small">Deconnexion</a>
                <?php else: ?>
                    <a href="/login/" class="nav-link">Connexion</a>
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
