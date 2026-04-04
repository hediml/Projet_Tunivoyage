<div class="auth-shell">
    <div class="auth-card auth-card-wide">
        <div class="auth-brand-chip">Integrated User Module</div>
        <h1 class="auth-title">Inscription</h1>
        <p class="auth-subtitle">Creer votre compte utilisateur pour acceder au forum et aux conversations privees.</p>

        <?php if(!empty($registerError)): ?>
            <div class="card flash flash-error">
                <?= htmlspecialchars($registerError) ?>
            </div>
        <?php endif; ?>

        <form action="<?= htmlspecialchars(appUrl('index.php?action=register')) ?>" method="POST" enctype="multipart/form-data" data-validate id="register-form">
            <div class="auth-grid">
                <div class="form-group">
                    <label for="username">Nom d'utilisateur</label>
                    <input type="text" id="username" name="username" required maxlength="100" value="<?= htmlspecialchars($registerData['username'] ?? '') ?>" placeholder="Ex: hedi_user">
                </div>

                <div class="form-group">
                    <label for="register-email">Email</label>
                    <input type="email" id="register-email" name="email" required maxlength="100" value="<?= htmlspecialchars($registerData['email'] ?? '') ?>" placeholder="email@example.com">
                </div>
            </div>

            <div class="auth-grid">
                <div class="form-group">
                    <label for="register-password">Mot de passe</label>
                    <input type="password" id="register-password" name="password" required minlength="6" maxlength="100" placeholder="Minimum 6 caracteres">
                </div>

                <div class="form-group">
                    <label for="confirm-password">Confirmation</label>
                    <input type="password" id="confirm-password" name="confirm_password" required minlength="6" maxlength="100" placeholder="Repetez le mot de passe">
                </div>
            </div>

            <div class="camera-section">
                <div class="camera-preview">
                    <video id="register-video" autoplay muted playsinline></video>
                    <canvas id="register-snapshot" width="320" height="240"></canvas>
                    <img id="register-photo-preview" alt="Profile preview">
                </div>

                <div class="camera-actions">
                    <p class="camera-hint">Vous pouvez ajouter une photo avec la camera ou par fichier. La photo est optionnelle.</p>
                    <button type="button" id="register-camera-start" class="btn">Activer camera</button>
                    <button type="button" id="register-camera-shot" class="btn btn-primary" style="display:none;">Prendre photo</button>
                    <label class="btn btn-soft" for="photo_file">Choisir un fichier</label>
                    <input type="file" id="photo_file" name="photo_file" accept="image/jpeg,image/png,image/webp" style="display:none;">
                    <input type="hidden" id="register-photo-data" name="photo_data">
                    <div id="register-photo-label" class="camera-file-label"></div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary auth-submit">Creer mon compte</button>
        </form>

        <div class="auth-footer-links">
            <span>Deja inscrit ?</span>
            <a href="<?= htmlspecialchars(appUrl('login/')) ?>">Se connecter</a>
        </div>
    </div>
</div>

<script>
    (function() {
        const video = document.getElementById('register-video');
        const snapshot = document.getElementById('register-snapshot');
        const preview = document.getElementById('register-photo-preview');
        const startBtn = document.getElementById('register-camera-start');
        const shotBtn = document.getElementById('register-camera-shot');
        const photoField = document.getElementById('register-photo-data');
        const fileInput = document.getElementById('photo_file');
        const fileLabel = document.getElementById('register-photo-label');
        let stream = null;

        if (startBtn) {
            startBtn.addEventListener('click', async function() {
                try {
                    stream = await navigator.mediaDevices.getUserMedia({ video: true });
                    video.srcObject = stream;
                    video.style.display = 'block';
                    preview.style.display = 'none';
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
                    video.style.display = 'none';
                };
                reader.readAsDataURL(fileInput.files[0]);
            });
        }
    })();
</script>
