<?php $currentPhotoUrl = profilePhotoUrl($currentUser['PhotoProfil'] ?? ($currentUser['profile_picture'] ?? '')); ?>

<div class="auth-shell">
    <div class="auth-card auth-card-wide">
        <div class="auth-brand-chip">Mon profil</div>
        <h1 class="auth-title">Modifier mon compte</h1>
        <p class="auth-subtitle">Mettez à jour votre nom d'utilisateur, votre mot de passe ou votre photo.</p>

        <form action="<?= htmlspecialchars(appUrl('index.php?action=profile')) ?>" method="POST" enctype="multipart/form-data" novalidate>
            <div class="profile-summary">
                <?php if($currentPhotoUrl !== ''): ?>
                    <img src="<?= htmlspecialchars($currentPhotoUrl) ?>" alt="Photo de profil actuelle" class="profile-avatar-large" id="profile-preview">
                <?php else: ?>
                    <div class="profile-avatar-large profile-avatar-fallback" id="profile-preview-fallback"><?= htmlspecialchars(strtoupper(substr((string) ($currentUser['username'] ?? 'U'), 0, 1))) ?></div>
                    <img src="" alt="Photo de profil" class="profile-avatar-large" id="profile-preview" style="display:none;">
                <?php endif; ?>
                <div>
                    <div class="profile-name"><?= htmlspecialchars($currentUser['username'] ?? 'Utilisateur') ?></div>
                    <div class="profile-meta"><?= htmlspecialchars($currentUser['email'] ?? '') ?></div>
                    <div class="profile-meta">Role : <?= htmlspecialchars(normalizeRoleValue($currentUser['role'] ?? 'ROLE_USER')) ?></div>
                </div>
            </div>

            <div class="auth-grid">
                <div class="form-group">
                    <label for="profile-username">Nom d'utilisateur</label>
                    <input type="text" id="profile-username" name="username" value="<?= htmlspecialchars($currentUser['username'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="profile-email">Email</label>
                    <input type="email" id="profile-email" value="<?= htmlspecialchars($currentUser['email'] ?? '') ?>" disabled>
                </div>
            </div>

            <div class="form-group">
                <label for="profile-password">Nouveau mot de passe</label>
                <input type="password" id="profile-password" name="password" placeholder="Laisser vide pour garder le mot de passe actuel">
            </div>

            <!-- Camera-only photo section (same principle as registration) -->
            <div class="camera-section">
                <label style="font-weight:600; margin-bottom:0.8rem; display:block;">Photo de profil (caméra)</label>
                <div class="camera-preview" id="profile-camera-wrapper" style="display:none;">
                    <video id="profile-video" autoplay muted playsinline style="width:100%; border-radius:12px;"></video>
                    <canvas id="profile-snapshot" width="320" height="240" style="display:none;"></canvas>
                </div>

                <div class="camera-actions">
                    <p class="camera-hint" id="profile-camera-hint">Cliquez sur "Activer caméra" pour prendre une nouvelle photo de profil.</p>
                    <button type="button" id="profile-camera-start" class="btn">📷 Activer caméra</button>
                    <button type="button" id="profile-camera-shot" class="btn btn-primary" style="display:none;">📸 Prendre photo</button>
                    <button type="button" id="profile-camera-retake" class="btn btn-soft" style="display:none;">🔄 Reprendre</button>
                    <input type="hidden" id="profile-photo-data" name="photo_data">
                </div>
            </div>

            <button type="submit" class="btn btn-primary auth-submit" style="margin-top:1.5rem;">Enregistrer les modifications</button>
        </form>

        <!-- Delete Account Section -->
        <div style="margin-top: 2.5rem; padding-top: 2rem; border-top: 2px solid rgba(220,38,38,0.15);">
            <h3 style="color:#dc2626; font-size:1rem; margin-bottom:0.5rem;">⚠️ Zone dangereuse</h3>
            <p style="font-size:0.85rem; color:#666; margin-bottom:1rem;">La suppression de votre compte est irréversible. Toutes vos données (posts, messages, historique) seront définitivement effacées.</p>
            <button type="button" id="delete-account-btn" class="btn" style="background:#dc2626; color:white; border-color:#dc2626;">🗑️ Supprimer mon compte</button>
        </div>

        <!-- Delete Account Confirmation Modal -->
        <div id="delete-account-modal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.6); z-index:9999; display:none; align-items:center; justify-content:center;">
            <div style="background:white; border-radius:16px; padding:2rem; max-width:420px; width:90%; box-shadow:0 20px 60px rgba(0,0,0,0.3); text-align:center;">
                <div style="font-size:3rem; margin-bottom:1rem;">⚠️</div>
                <h2 style="color:#dc2626; margin-bottom:0.5rem;">Supprimer mon compte ?</h2>
                <p style="color:#555; margin-bottom:1.5rem; font-size:0.9rem;">Cette action est <strong>irréversible</strong>. Votre compte et toutes vos données seront supprimés définitivement.</p>
                <div style="display:flex; gap:1rem; justify-content:center;">
                    <button id="delete-cancel-btn" class="btn btn-soft" style="flex:1;">Annuler</button>
                    <form action="<?= htmlspecialchars(appUrl('index.php?action=delete_account')) ?>" method="POST" style="flex:1;">
                        <button type="submit" class="btn" style="width:100%; background:#dc2626; color:white; border-color:#dc2626;">Oui, supprimer</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    const video   = document.getElementById('profile-video');
    const canvas  = document.getElementById('profile-snapshot');
    const preview = document.getElementById('profile-preview');
    const previewFallback = document.getElementById('profile-preview-fallback');
    const wrapper = document.getElementById('profile-camera-wrapper');
    const startBtn  = document.getElementById('profile-camera-start');
    const shotBtn   = document.getElementById('profile-camera-shot');
    const retakeBtn = document.getElementById('profile-camera-retake');
    const photoField = document.getElementById('profile-photo-data');
    const hint = document.getElementById('profile-camera-hint');
    let stream = null;

    // --- Camera logic (same principle as registration) ---
    if (startBtn) {
        startBtn.addEventListener('click', async function() {
            try {
                stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' } });
                video.srcObject = stream;
                wrapper.style.display = 'block';
                shotBtn.style.display = 'inline-flex';
                startBtn.style.display = 'none';
                retakeBtn.style.display = 'none';
                hint.textContent = 'Caméra active. Positionnez-vous et prenez la photo.';
            } catch (err) {
                hint.textContent = 'Caméra indisponible : ' + err.message;
            }
        });
    }

    if (shotBtn) {
        shotBtn.addEventListener('click', function() {
            const ctx = canvas.getContext('2d');
            canvas.width = video.videoWidth || 320;
            canvas.height = video.videoHeight || 240;
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
            const dataUrl = canvas.toDataURL('image/jpeg', 0.92);
            photoField.value = dataUrl;

            // Update avatar preview
            preview.src = dataUrl;
            preview.style.display = 'block';
            if (previewFallback) previewFallback.style.display = 'none';

            // Stop stream and hide video
            if (stream) {
                stream.getTracks().forEach(t => t.stop());
                stream = null;
            }
            wrapper.style.display = 'none';
            shotBtn.style.display = 'none';
            retakeBtn.style.display = 'inline-flex';
            startBtn.style.display = 'none';
            hint.textContent = '✅ Photo capturée ! Elle sera enregistrée avec vos modifications.';
        });
    }

    if (retakeBtn) {
        retakeBtn.addEventListener('click', async function() {
            photoField.value = '';
            retakeBtn.style.display = 'none';
            startBtn.style.display = 'inline-flex';
            hint.textContent = 'Cliquez sur "Activer caméra" pour reprendre une photo.';
        });
    }

    // --- Delete account modal logic ---
    const deleteBtn    = document.getElementById('delete-account-btn');
    const modal        = document.getElementById('delete-account-modal');
    const cancelBtn    = document.getElementById('delete-cancel-btn');

    if (deleteBtn && modal) {
        deleteBtn.addEventListener('click', function() {
            modal.style.display = 'flex';
        });
        cancelBtn.addEventListener('click', function() {
            modal.style.display = 'none';
        });
        modal.addEventListener('click', function(e) {
            if (e.target === modal) modal.style.display = 'none';
        });
    }
})();
</script>
