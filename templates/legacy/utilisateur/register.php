<div class="auth-shell auth-register-shell">
    <div class="auth-card auth-card-wide auth-register-card">
        <div class="auth-brand-chip">TuniVoyage user + forum</div>
        <h1 class="auth-title">Inscription</h1>
        <p class="auth-subtitle">Creer votre compte utilisateur pour acceder au forum et aux conversations privees.</p>

        <?php if(!empty($registerError)): ?>
            <div class="card flash flash-error">
                <?= htmlspecialchars($registerError) ?>
            </div>
        <?php endif; ?>

        <form action="<?= htmlspecialchars(appUrl('index.php?action=register')) ?>" method="POST" enctype="multipart/form-data" novalidate id="register-form">
            <div class="auth-grid">
                <div class="form-group">
                    <label for="username">Nom d'utilisateur</label>
                    <input type="text" id="username" name="username" value="<?= htmlspecialchars($registerData['username'] ?? '') ?>" placeholder="Ex: hedi_user">
                </div>

                <div class="form-group">
                    <label for="register-email">Email</label>
                    <input type="email" id="register-email" name="email" value="<?= htmlspecialchars($registerData['email'] ?? '') ?>" placeholder="email@example.com">
                </div>
            </div>

            <div class="auth-grid">
                <div class="form-group">
                    <label for="register-password">Mot de passe</label>
                    <input type="password" id="register-password" name="password" placeholder="Minimum 6 caracteres">
                </div>

                <div class="form-group">
                    <label for="confirm-password">Confirmation</label>
                    <input type="password" id="confirm-password" name="confirm_password" placeholder="Repetez le mot de passe">
                </div>
            </div>

            <div class="camera-section register-camera-section">
                <div class="camera-preview register-camera-preview">
                    <video id="register-video" autoplay muted playsinline></video>
                    <canvas id="register-snapshot" width="320" height="240"></canvas>
                    <img id="register-photo-preview" alt="Profile preview">
                </div>

                <div class="camera-actions register-camera-actions">
                    <p class="camera-hint">Vous pouvez ajouter une photo avec la camera. La photo est necessaire pour le face login.</p>
                    <button type="button" id="register-camera-start" class="btn">Activer camera</button>
                    <button type="button" id="register-camera-shot" class="btn btn-primary" style="display:none;" disabled>Prendre photo</button>
                    <button type="button" id="register-camera-retake" class="btn btn-soft" style="display:none;">Reprendre</button>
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

<script src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>
<script>
    (function() {
        const video = document.getElementById('register-video');
        const snapshot = document.getElementById('register-snapshot');
        const preview = document.getElementById('register-photo-preview');
        const startBtn = document.getElementById('register-camera-start');
        const shotBtn = document.getElementById('register-camera-shot');
        const retakeBtn = document.getElementById('register-camera-retake');
        const photoField = document.getElementById('register-photo-data');
        const fileLabel = document.getElementById('register-photo-label');
        let stream = null;
        let detectionInterval = null;
        const MODEL_PATH = 'https://cdn.jsdelivr.net/gh/justadudewhohacks/face-api.js@master/weights';
        
        let overlayCanvas = null;

        if (startBtn) {
            startBtn.addEventListener('click', async function() {
                try {
                    fileLabel.textContent = 'Chargement de la camera et de l\'IA...';
                    startBtn.disabled = true;
                    
                    await Promise.all([
                        faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_PATH)
                    ]);
                    
                    stream = await navigator.mediaDevices.getUserMedia({ video: true });
                    video.srcObject = stream;
                    video.style.display = 'block';
                    preview.style.display = 'none';
                    shotBtn.style.display = 'inline-flex';
                    retakeBtn.style.display = 'none';
                    shotBtn.disabled = true;
                    shotBtn.style.backgroundColor = 'grey';
                    shotBtn.style.borderColor = 'grey';
                    
                    if (!overlayCanvas) {
                        overlayCanvas = document.createElement('canvas');
                        overlayCanvas.style.position = 'absolute';
                        overlayCanvas.style.top = '0';
                        overlayCanvas.style.left = '0';
                        overlayCanvas.style.width = '100%';
                        overlayCanvas.style.height = '100%';
                        overlayCanvas.style.pointerEvents = 'none';
                        video.parentElement.style.position = 'relative';
                        video.parentElement.appendChild(overlayCanvas);
                    }
                    overlayCanvas.style.display = 'block';
                    fileLabel.textContent = 'Placez votre visage dans le cadre.';
                } catch (error) {
                    fileLabel.textContent = 'Erreur : ' + error.message;
                    startBtn.disabled = false;
                }
            });
        }
        
        video.addEventListener('play', () => {
            if (detectionInterval) clearInterval(detectionInterval);
            const displaySize = { width: video.videoWidth, height: video.videoHeight };
            faceapi.matchDimensions(overlayCanvas, displaySize);
            
            detectionInterval = setInterval(async () => {
                const detections = await faceapi.detectAllFaces(video, new faceapi.TinyFaceDetectorOptions());
                const resizedDetections = faceapi.resizeResults(detections, displaySize);
                const ctx = overlayCanvas.getContext('2d');
                ctx.clearRect(0, 0, overlayCanvas.width, overlayCanvas.height);
                
                if (detections.length > 0) {
                    shotBtn.disabled = false;
                    shotBtn.style.backgroundColor = '';
                    shotBtn.style.borderColor = '';
                    const box = resizedDetections[0].box;
                    ctx.strokeStyle = '#48bb78';
                    ctx.lineWidth = 4;
                    ctx.strokeRect(box.x, box.y, box.width, box.height);
                } else {
                    shotBtn.disabled = true;
                    shotBtn.style.backgroundColor = 'grey';
                    shotBtn.style.borderColor = 'grey';
                }
            }, 200);
        });

        if (shotBtn) {
            shotBtn.addEventListener('click', function() {
                const context = snapshot.getContext('2d');
                context.drawImage(video, 0, 0, snapshot.width, snapshot.height);
                const dataUrl = snapshot.toDataURL('image/jpeg', 0.92);
                photoField.value = dataUrl;
                preview.src = dataUrl;
                preview.style.display = 'block';
                video.style.display = 'none';
                if (overlayCanvas) overlayCanvas.style.display = 'none';
                fileLabel.textContent = 'Photo capturee depuis la camera.';
                if (stream) {
                    stream.getTracks().forEach(track => track.stop());
                    stream = null;
                }
                if (detectionInterval) clearInterval(detectionInterval);
                shotBtn.style.display = 'none';
                retakeBtn.style.display = 'inline-flex';
                startBtn.disabled = false;
            });
        }

        if (retakeBtn) {
            retakeBtn.addEventListener('click', async function() {
                try {
                    fileLabel.textContent = 'Reactivation de la camera...';
                    startBtn.disabled = true;
                    photoField.value = '';
                    preview.style.display = 'none';
                    video.style.display = 'block';
                    shotBtn.style.display = 'inline-flex';
                    retakeBtn.style.display = 'none';

                    stream = await navigator.mediaDevices.getUserMedia({ video: true });
                    video.srcObject = stream;
                    if (overlayCanvas) overlayCanvas.style.display = 'block';
                    fileLabel.textContent = 'Placez votre visage dans le cadre.';
                    startBtn.disabled = false;
                } catch (error) {
                    fileLabel.textContent = 'Erreur : ' + error.message;
                    startBtn.disabled = false;
                }
            });
        }
    })();
</script>
