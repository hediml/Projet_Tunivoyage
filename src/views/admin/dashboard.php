<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - Tunivoyage</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/public/css/style.css">
</head>
<body>
    <header class="dashboard-header">
        <h2 style="font-weight:800; color:var(--primary);">Tunivoyage <span style="font-size:0.9rem; color:var(--text-muted); font-weight:400;">ADMIN</span></h2>
        <div style="display:flex; align-items:center; gap:2rem;">
            <a href="<?= BASE_URL ?>/admin/profile" class="admin-profile-trigger" style="text-decoration:none; color:inherit;">
                <?php $adminPhoto = !empty($admin['PhotoProfil']) ? BASE_URL . "/uploads/" . $admin['PhotoProfil'] : "https://ui-avatars.com/api/?name=" . urlencode($_SESSION['Username']); ?>
                <img src="<?= $adminPhoto ?>" alt="Admin" class="header-avatar">
                <span style="font-weight:600;"><?= htmlspecialchars($_SESSION['Username']) ?></span>
            </a>
            <a href="<?= BASE_URL ?>/logout" class="btn-secondary" style="text-decoration:none; color:var(--danger); border:1px solid #f9d6d6;">Déconnexion</a>
        </div>
    </header>

    <div class="dashboard-container">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:3rem;">
            <h1 style="font-weight:800; font-size:2.5rem;">Utilisateurs</h1>
            <p style="color:var(--text-muted); font-weight:500;"><?= count($users) ?> comptes utilisateur actifs</p>
        </div>
        
        <div class="users-grid">
            <?php foreach($users as $u): ?>
                <div class="user-card" onclick="openModal('<?= $u['UserID'] ?>', '<?= htmlspecialchars(addslashes($u['Username'])) ?>', '<?= htmlspecialchars(addslashes($u['Email'])) ?>', '<?= date('d/m/Y', strtotime($u['CreatedAt'])) ?>', '<?= htmlspecialchars($u['PhotoProfil']) ?>', <?= $u['isVerified'] ? 'true' : 'false' ?>)">
                    <?php $photo = !empty($u['PhotoProfil']) ? BASE_URL . "/uploads/" . $u['PhotoProfil'] : "https://ui-avatars.com/api/?name=" . urlencode($u['Username']); ?>
                    <img src="<?= $photo ?>" alt="Avatar" class="user-avatar">
                    <div class="user-name"><?= htmlspecialchars($u['Username']) ?></div>
                    <div style="font-size:0.85rem; font-weight:600; color: <?= $u['isVerified'] ? 'var(--success)' : 'var(--danger)' ?>; background: <?= $u['isVerified'] ? '#f0fff4' : '#fef2f2' ?>; display:inline-block; padding:0.2rem 0.8rem; border-radius:30px;">
                        <?= $u['isVerified'] ? 'Vérifié' : 'En attente' ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- User Modal -->
    <div id="userModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <img id="modalAvatar" src="" class="modal-avatar">
            <h2 id="modalName" style="font-weight:800; margin-bottom:0.5rem;"></h2>
            <div id="modalBadge" style="font-size:0.9rem; font-weight:600; margin-bottom:2rem; padding:0.3rem 1rem; border-radius:30px; display:inline-block;"></div>
            
            <div class="modal-details" style="text-align:left; background:#f8f9fa; padding:1.5rem; border-radius:15px; margin-bottom:2rem;">
                <p style="margin-bottom:0.5rem; color:var(--text-muted);">Email</p>
                <p id="modalEmail" style="font-weight:600; margin-bottom:1.5rem; color:var(--text-main);"></p>
                <p style="margin-bottom:0.5rem; color:var(--text-muted);">Membre depuis le</p>
                <p id="modalDate" style="font-weight:600; color:var(--text-main);"></p>
            </div>

            <a id="deleteLink" href="#" class="btn-primary" style="background-color:var(--danger); text-decoration:none; display:block;" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce compte ? Un email de notification sera envoyé.')">
                Supprimer le compte
            </a>
        </div>
    </div>

    <script>
        function openModal(id, name, email, date, photo, verified) {
            document.getElementById('modalName').textContent = name;
            document.getElementById('modalEmail').textContent = email;
            document.getElementById('modalDate').textContent = date;
            
            const badge = document.getElementById('modalBadge');
            badge.textContent = verified ? 'Compte Vérifié' : 'Compte Non Vérifié';
            badge.style.color = verified ? 'var(--success)' : 'var(--danger)';
            badge.style.background = verified ? '#f0fff4' : '#fef2f2';

            const url = photo ? '<?= BASE_URL ?>/uploads/' + photo : 'https://ui-avatars.com/api/?name=' + encodeURIComponent(name);
            document.getElementById('modalAvatar').src = url;
            
            document.getElementById('deleteLink').href = '<?= BASE_URL ?>/admin/delete?id=' + id;
            
            document.getElementById('userModal').classList.add('active');
        }

        function closeModal() {
            document.getElementById('userModal').classList.remove('active');
        }

        window.onclick = function(event) {
            const modal = document.getElementById('userModal');
            if (event.target == modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>
