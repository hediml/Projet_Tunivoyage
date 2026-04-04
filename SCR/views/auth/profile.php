<?php $currentPhotoUrl = profilePhotoUrl($currentUser['PhotoProfil'] ?? ($currentUser['profile_picture'] ?? '')); ?>

<div class="auth-shell">
    <div class="auth-card auth-card-wide">
        <div class="auth-brand-chip">Mon profil</div>
        <h1 class="auth-title">Modifier mon compte</h1>
        <p class="auth-subtitle">Mettez a jour votre nom d'utilisateur, votre mot de passe ou votre photo.</p>

        <form action="<?= htmlspecialchars(appUrl('index.php?action=profile')) ?>" method="POST" enctype="multipart/form-data" data-validate>
            <div class="profile-summary">
                <?php if($currentPhotoUrl !== ''): ?>
                    <img src="<?= htmlspecialchars($currentPhotoUrl) ?>" alt="Current profile photo" class="profile-avatar-large" id="profile-preview">
                <?php else: ?>
                    <div class="profile-avatar-large profile-avatar-fallback" id="profile-preview-fallback"><?= htmlspecialchars(strtoupper(substr((string) ($currentUser['username'] ?? 'U'), 0, 1))) ?></div>
                    <img src="" alt="Current profile photo" class="profile-avatar-large" id="profile-preview" style="display:none;">
                <?php endif; ?>
                <div>
                    <div class="profile-name"><?= htmlspecialchars($currentUser['username'] ?? 'Utilisateur') ?></div>
                    <div class="profile-meta"><?= htmlspecialchars($currentUser['email'] ?? '') ?></div>
                    <div class="profile-meta">Role: <?= htmlspecialchars(normalizeRoleValue($currentUser['role'] ?? 'ROLE_USER')) ?></div>
                </div>
            </div>

            <div class="auth-grid">
                <div class="form-group">
                    <label for="profile-username">Nom d'utilisateur</label>
                    <input type="text" id="profile-username" name="username" required maxlength="100" value="<?= htmlspecialchars($currentUser['username'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="profile-email">Email</label>
                    <input type="email" id="profile-email" value="<?= htmlspecialchars($currentUser['email'] ?? '') ?>" disabled>
                </div>
            </div>

            <div class="form-group">
                <label for="profile-password">Nouveau mot de passe</label>
                <input type="password" id="profile-password" name="password" minlength="6" maxlength="100" placeholder="Laisser vide pour garder le mot de passe actuel">
            </div>

            <div class="camera-section">
                <div class="camera-preview">
                    <video id="profile-video" autoplay muted playsinline></video>
                    <canvas id="profile-snapshot" width="320" height="240"></canvas>
                </div>

                <div class="camera-actions">
                    <p class="camera-hint">Ajoutez une nouvelle photo avec la camera ou un fichier image.</p>
                    <button type="button" id="profile-camera-start" class="btn">Activer camera</button>
                    <button type="button" id="profile-camera-shot" class="btn btn-primary" style="display:none;">Prendre photo</button>
                    <label class="btn btn-soft" for="profile_file">Choisir un fichier</label>
                    <input type="file" id="profile_file" name="photo_file" accept="image/jpeg,image/png,image/webp" style="display:none;">
                    <input type="hidden" id="profile-photo-data" name="photo_data">
                    <div id="profile-photo-label" class="camera-file-label"></div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary auth-submit">Enregistrer les modifications</button>
        </form>
    </div>
</div>

<script>
    (function() {
        const video = document.getElementById('profile-video');
        const snapshot = document.getElementById('profile-snapshot');
        const preview = document.getElementById('profile-preview');
        const previewFallback = document.getElementById('profile-preview-fallback');
        const startBtn = document.getElementById('profile-camera-start');
        const shotBtn = document.getElementById('profile-camera-shot');
        const photoField = document.getElementById('profile-photo-data');
        const fileInput = document.getElementById('profile_file');
        const fileLabel = document.getElementById('profile-photo-label');
        let stream = null;

        if (startBtn) {
            startBtn.addEventListener('click', async function() {
                try {
                    stream = await navigator.mediaDevices.getUserMedia({ video: true });
                    video.srcObject = stream;
                    video.style.display = 'block';
                    shotBtn.style.display = 'inline-flex';
                    fileLabel.textContent = 'Camera active.';
                } catch (error) {
                    fileLabel.textContent = 'Camera unavailable: ' + error.message;
                }
            });
        }

        if (shotBtn) {
            shotBtn.addEventListener('click', function() {
                const context = snapshot.getContext('2d');
                context.drawImage(video, 0, 0, snapshot.width, snapshot.height);
                const dataUrl = snapshot.toDataURL('image/jpeg', 0.92);
                photoField.value = dataUrl;
                preview.src = dataUrl;
                preview.style.display = 'block';
                if (previewFallback) {
                    previewFallback.style.display = 'none';
                }
                video.style.display = 'none';
                fileLabel.textContent = 'Photo captured from camera.';
                if (stream) {
                    stream.getTracks().forEach(track => track.stop());
                    stream = null;
                }
                shotBtn.style.display = 'none';
            });
        }

        if (fileInput) {
            fileInput.addEventListener('change', function() {
                if (!fileInput.files || fileInput.files.length === 0) {
                    fileLabel.textContent = '';
                    return;
                }

                fileLabel.textContent = 'Selected file: ' + fileInput.files[0].name;
                photoField.value = '';
                const reader = new FileReader();
                reader.onload = function(event) {
                    preview.src = event.target.result;
                    preview.style.display = 'block';
                    if (previewFallback) {
                        previewFallback.style.display = 'none';
                    }
                };
                reader.readAsDataURL(fileInput.files[0]);
            });
        }
    })();
</script>
