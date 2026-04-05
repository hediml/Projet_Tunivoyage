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
        <a href="index.php?action=admin_users" class="btn btn-primary">Manage Users</a>
    </div>

    <div class="card">
        <h2 style="margin-top: 0;">Forum Posts</h2>
        <p>Review, edit, and delete forum posts. Deleting a post also deletes its comments.</p>
        <a href="index.php?action=admin_forum_posts" class="btn btn-primary">Manage Posts</a>
    </div>

    <div class="card">
        <h2 style="margin-top: 0;">Forum Comments</h2>
        <p>Moderate comments and remove content that violates policy.</p>
        <a href="index.php?action=admin_forum_comments" class="btn btn-primary">Manage Comments</a>
    </div>

    <div class="card">
        <h2 style="margin-top: 0;">Private Messages</h2>
        <p>Audit private messages and remove inappropriate entries.</p>
        <a href="index.php?action=admin_messages" class="btn btn-primary">Manage Messages</a>
    </div>
</div>
