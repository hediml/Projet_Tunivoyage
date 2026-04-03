<h1>Tous les Utilisateurs</h1>
<p style="color: #666; margin-bottom: 2rem;">Selectionnez un membre pour demarrer une conversation privee.</p>

<div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 20px;">
    <?php foreach ($users as $u): ?>
        <?php if((int) $u['id_user'] === (int) ($_SESSION['user_id'] ?? 0)) continue; ?>
        <div class="card" style="text-align:center;">
            <div style="background: var(--primary-light); color: white; width: 60px; height: 60px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; font-size: 1.5rem; font-weight: 700;">
                <?= strtoupper(substr($u['username'], 0, 1)) ?>
            </div>
            <h3 style="margin-bottom: 1rem;"><?= htmlspecialchars($u['username']) ?></h3>
            <a href="index.php?action=chat&with=<?= (int) $u['id_user'] ?>" class="btn btn-primary">Message</a>
        </div>
    <?php endforeach; ?>
</div>
