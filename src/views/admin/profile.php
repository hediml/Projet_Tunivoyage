<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Profil Admin - Tunivoyage</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/public/css/style.css">
</head>
<body>
    <header class="dashboard-header">
        <h2 style="font-weight:800; color:var(--primary);">Tunivoyage <span style="font-size:0.9rem; color:var(--text-muted); font-weight:400;">ADMIN</span></h2>
        <div style="display:flex; align-items:center; gap:2rem;">
            <a href="<?= BASE_URL ?>/admin" class="btn-secondary" style="text-decoration:none;">Retour au Tableau de Bord</a>
            <a href="<?= BASE_URL ?>/logout" class="btn-secondary" style="text-decoration:none; color:var(--danger); border:1px solid #f9d6d6;">Déconnexion</a>
        </div>
    </header>

    <div class="auth-container">
        <div class="card">
            <h2 class="title">Modifier mon profil</h2>
            
            <?php if(!empty($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <?php if(!empty($success)): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <form action="<?= BASE_URL ?>/admin/profile" method="POST" id="profileForm">
                <div style="text-align:center; margin-bottom:2rem;">
                    <?php $photo = !empty($admin['PhotoProfil']) ? BASE_URL . "/uploads/" . $admin['PhotoProfil'] : "https://ui-avatars.com/api/?name=" . urlencode($admin['Username']); ?>
                    <img id="profile-preview" src="<?= $photo ?>" alt="Profile" class="user-avatar" style="width:120px; height:120px;">
                    <p style="color:var(--text-muted); font-size:0.85rem; margin-top:0.5rem;">Cliquer sur "Activer Caméra" pour changer de photo</p>
                </div>

                <div class="form-group">
                    <label>Nom d'utilisateur</label>
                    <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($admin['Username']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Email (Non modifiable)</label>
                    <input type="email" class="form-control" value="<?= htmlspecialchars($admin['Email']) ?>" disabled style="background:#f8f9fa; border:none; color:var(--text-muted);">
                </div>
                <div class="form-group">
                    <label>Nouveau mot de passe (Laisser vide pour ne pas changer)</label>
                    <input type="password" name="password" class="form-control" placeholder="••••••••">
                </div>

                <div class="form-group">
                    <label>Changer ma photo (<span id="statusText" style="color:var(--text-muted);">Optionnel</span>)</label>
                    <div class="webcam-section">
                        <video id="video" width="320" height="240" autoplay muted playsinline style="display:none;"></video>
                        <canvas id="snapshot" width="320" height="240" style="display:none;"></canvas>
                        
                        <div class="camera-controls">
                            <button type="button" id="startBtn" class="btn-secondary">Activer Caméra</button>
                            <button type="button" id="snapBtn" class="btn-primary" style="display:none; margin:0; padding:0.5rem 1rem;">Prendre Photo</button>
                        </div>
                    </div>
                    <input type="hidden" name="photo_data" id="photo_data">
                </div>

                <button type="submit" class="btn-primary">Enregistrer les modifications</button>
            </form>
        </div>
    </div>

    <script>
        const video = document.getElementById('video');
        const snapshot = document.getElementById('snapshot');
        const photoPreview = document.getElementById('profile-preview');
        const startBtn = document.getElementById('startBtn');
        const snapBtn = document.getElementById('snapBtn');
        const photoData = document.getElementById('photo_data');
        const statusText = document.getElementById('statusText');

        startBtn.addEventListener('click', async () => {
            try {
                const stream = await navigator.mediaDevices.getUserMedia({ video: true });
                video.srcObject = stream;
                video.style.display = 'block';
                startBtn.style.display = 'none';
                snapBtn.style.display = 'block';
            } catch (err) {
                alert("Erreur: " + err);
            }
        });

        snapBtn.addEventListener('click', () => {
            const context = snapshot.getContext('2d');
            context.drawImage(video, 0, 0, 320, 240);
            const dataURL = snapshot.toDataURL('image/jpeg');
            photoPreview.src = dataURL;
            photoData.value = dataURL;
            video.style.display = 'none';
            snapBtn.style.display = 'none';
            startBtn.style.display = 'block';
            startBtn.textContent = "Reprendre photo";
            
            if (video.srcObject) {
                video.srcObject.getTracks().forEach(track => track.stop());
            }
        });
    </script>
</body>
</html>
