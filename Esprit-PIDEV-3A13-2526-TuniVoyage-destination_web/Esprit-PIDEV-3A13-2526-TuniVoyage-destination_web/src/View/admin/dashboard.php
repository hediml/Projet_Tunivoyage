<section class="legacy-section-head">
    <span class="legacy-kicker">Espace gestion</span>
    <h1>Tableau de bord administration</h1>
    <p>Destinations, boutique, forum, reservations et reclamations utilisent maintenant le meme layout que l interface boutique.</p>
</section>

<div class="admin-grid legacy-admin-grid">
    <div class="card legacy-admin-card">
        <h2>Destinations</h2>
        <p>Gerez les destinations, les types et l affichage cote client depuis le module voyages.</p>
        <a href="<?= htmlspecialchars(appUrl('admin/destination')) ?>" class="btn btn-primary">Ouvrir la gestion</a>
    </div>

    <div class="card legacy-admin-card">
        <h2>Reservations</h2>
        <p>Suivez les demandes client, validez les reservations et consultez les details des voyages reserves.</p>
        <a href="<?= htmlspecialchars(appUrl('admin/reservation')) ?>" class="btn btn-primary">Ouvrir la gestion</a>
    </div>

    <div class="card legacy-admin-card">
        <h2>Utilisateurs</h2>
        <p>Gerez les comptes, le statut de verification et les donnees associees au forum.</p>
        <a href="<?= htmlspecialchars(appUrl('admin/users')) ?>" class="btn btn-primary">Ouvrir la gestion</a>
    </div>

    <div class="card legacy-admin-card">
        <h2>Boutique</h2>
        <p>Accedez aux categories, materiels et commandes du module boutique Symfony.</p>
        <div class="legacy-inline-actions">
            <a href="<?= htmlspecialchars(appUrl('admin/boutique/materiels')) ?>" class="btn btn-primary">Produits</a>
            <a href="<?= htmlspecialchars(appUrl('admin/boutique/categories')) ?>" class="btn btn-secondary">Categories</a>
        </div>
    </div>

    <div class="card legacy-admin-card">
        <h2>Reclamations</h2>
        <p>Consultez et traitez les reclamations client depuis le module Symfony.</p>
        <a href="<?= htmlspecialchars(appUrl('admin/reclamations')) ?>" class="btn btn-primary">Ouvrir la gestion</a>
    </div>

    <div class="card legacy-admin-card">
        <h2>Publications forum</h2>
        <p>Revoyez, modifiez et supprimez les publications tout en gardant le meme layout de gestion.</p>
        <a href="<?= htmlspecialchars(appUrl('index.php?action=admin_forum_posts')) ?>" class="btn btn-primary">Ouvrir la gestion</a>
    </div>

    <div class="card legacy-admin-card">
        <h2>Commentaires forum</h2>
        <p>Moderez les commentaires et retirez le contenu qui ne respecte pas les regles.</p>
        <a href="<?= htmlspecialchars(appUrl('index.php?action=admin_forum_comments')) ?>" class="btn btn-primary">Ouvrir la gestion</a>
    </div>

    <div class="card legacy-admin-card">
        <h2>Messages prives</h2>
        <p>Consultez les conversations privees et supprimez les contenus inappropries.</p>
        <a href="<?= htmlspecialchars(appUrl('index.php?action=admin_messages')) ?>" class="btn btn-primary">Ouvrir la gestion</a>
    </div>
</div>
