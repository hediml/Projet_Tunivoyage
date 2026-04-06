<h1>Admin Dashboard</h1>
<p style="margin-top: -0.5rem; color: #666;">Forum and messaging moderation (ROLE_ADMIN only).</p>

<div class="admin-grid">
    <div class="card">
        <h2 style="margin-top: 0;">Destinations</h2>
        <p>Gerez les destinations, les types et l affichage cote client depuis le module voyages.</p>
        <a href="<?= htmlspecialchars(appUrl('admin/destination')) ?>" class="btn btn-primary">Manage Destinations</a>
    </div>

    <div class="card">
        <h2 style="margin-top: 0;">Reservations</h2>
        <p>Suivez les demandes client, validez les reservations et consultez les details des voyages reserves.</p>
        <a href="<?= htmlspecialchars(appUrl('admin/reservation')) ?>" class="btn btn-primary">Manage Reservations</a>
    </div>

    <div class="card">
        <h2 style="margin-top: 0;">Users</h2>
        <p>Manage registered users, verification status and delete accounts with their related forum data.</p>
        <a href="<?= htmlspecialchars(appUrl('admin/users')) ?>" class="btn btn-primary">Manage Users</a>
    </div>

    <div class="card">
        <h2 style="margin-top: 0;">Boutique</h2>
        <p>Accedez aux categories, materiels et commandes du module boutique Symfony.</p>
        <div style="display: flex; flex-wrap: wrap; gap: 12px;">
            <a href="<?= htmlspecialchars(appUrl('admin/boutique/materiels')) ?>" class="btn btn-primary">Produits</a>
            <a href="<?= htmlspecialchars(appUrl('admin/boutique/categories')) ?>" class="btn btn-secondary">Categories</a>
        </div>
    </div>

    <div class="card">
        <h2 style="margin-top: 0;">Reclamations</h2>
        <p>Consultez et traitez les reclamations client depuis le module Symfony.</p>
        <a href="<?= htmlspecialchars(appUrl('admin/reclamations')) ?>" class="btn btn-primary">Manage Reclamations</a>
    </div>

    <div class="card">
        <h2 style="margin-top: 0;">Forum Posts</h2>
        <p>Review, edit, and delete forum posts. Deleting a post also deletes its comments.</p>
        <a href="<?= htmlspecialchars(appUrl('index.php?action=admin_forum_posts')) ?>" class="btn btn-primary">Manage Posts</a>
    </div>

    <div class="card">
        <h2 style="margin-top: 0;">Forum Comments</h2>
        <p>Moderate comments and remove content that violates policy.</p>
        <a href="<?= htmlspecialchars(appUrl('index.php?action=admin_forum_comments')) ?>" class="btn btn-primary">Manage Comments</a>
    </div>

    <div class="card">
        <h2 style="margin-top: 0;">Private Messages</h2>
        <p>Audit private messages and remove inappropriate entries.</p>
        <a href="<?= htmlspecialchars(appUrl('index.php?action=admin_messages')) ?>" class="btn btn-primary">Manage Messages</a>
    </div>
</div>
