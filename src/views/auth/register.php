<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - Tunivoyage</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/public/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api/dist/face-api.min.js"></script>
</head>
<body>
    <div class="auth-container">
        <div class="card">
            <h2 class="title">S'inscrire à Tunivoyage</h2>
            
            <?php if(!empty($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form action="<?= BASE_URL ?>/register" method="POST" id="registerForm">
                <div class="form-group">
                    <label>Nom d'utilisateur</label>
                    <input type="text" name="username" class="form-control" placeholder="Ex: JeanDupont" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" placeholder="exemple@mail.com" required>
                </div>
                <div class="form-group">
                    <label>Mot de passe</label>
                    <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                </div>
                <div class="form-group">
                    <label>Confirmer le mot de passe</label>
                    <input type="password" name="confirm_password" class="form-control" placeholder="••••••••" required>
                </div>

                <div class="form-group">
                    <label>Photo de profil (<span id="statusText" style="color:var(--danger);">Détection de visage requise</span>)</label>
                    <div class="webcam-section">
                        <video id="video" width="320" height="240" autoplay muted playsinline></video>
                        <canvas id="overlay" style="position:absolute; top:0; left:0;"></canvas>
                        <canvas id="snapshot" width="320" height="240" style="display:none;"></canvas>
                        <img id="photo-preview" style="display:none; width:100%; border-radius:12px;" />
                        
                        <div class="camera-controls">
                            <button type="button" id="startBtn" class="btn-secondary">Activer Caméra</button>
                            <button type="button" id="snapBtn" class="btn-primary" disabled style="display:none; margin-top:0;">Prendre Photo</button>
                        </div>
                    </div>
                    <input type="hidden" name="photo_data" id="photo_data">
                </div>

                <button type="submit" class="btn-primary" id="submitBtn">Créer mon compte</button>
                <div style="text-align:center; margin-top:1.5rem;">
                    <a href="<?= BASE_URL ?>/login" style="color:var(--text-muted); text-decoration:none; font-size:0.9rem;">Déjà inscrit ? <span style="color:var(--primary); font-weight:600;">Se connecter</span></a>
                </div>
            </form>
        </div>
    </div>

    <script>
        const video = document.getElementById('video');
        const overlay = document.getElementById('overlay');
        const snapshot = document.getElementById('snapshot');
        const photoPreview = document.getElementById('photo-preview');
        const startBtn = document.getElementById('startBtn');
        const snapBtn = document.getElementById('snapBtn');
        const photoData = document.getElementById('photo_data');
        const statusText = document.getElementById('statusText');
        const form = document.getElementById('registerForm');

        let isFaceDetected = false;
        let modelsLoaded = false;

        async function loadModels() {
            const MODEL_URL = 'https://raw.githubusercontent.com/vladmandic/face-api/master/model/';
            await faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL);
            modelsLoaded = true;
            console.log("Models loaded");
        }

        loadModels();

        startBtn.addEventListener('click', async () => {
            try {
                const stream = await navigator.mediaDevices.getUserMedia({ video: true });
                video.srcObject = stream;
                startBtn.style.display = 'none';
                snapBtn.style.display = 'block';
                
                video.addEventListener('play', () => {
                    const displaySize = { width: video.width, height: video.height };
                    faceapi.matchDimensions(overlay, displaySize);

                    setInterval(async () => {
                        if (!modelsLoaded) return;
                        const detections = await faceapi.detectAllFaces(video, new faceapi.TinyFaceDetectorOptions());
                        const resizedDetections = faceapi.resizeResults(detections, displaySize);
                        
                        const context = overlay.getContext('2d');
                        context.clearRect(0, 0, overlay.width, overlay.height);
                        
                        if (detections.length > 0) {
                            isFaceDetected = true;
                            snapBtn.disabled = false;
                            statusText.textContent = "Visage détecté !";
                            statusText.style.color = "var(--success)";
                            
                            // Draw green circle
                            resizedDetections.forEach(detection => {
                                const box = detection.box;
                                const centerX = box.x + box.width / 2;
                                const centerY = box.y + box.height / 2;
                                const radius = Math.max(box.width, box.height) / 1.5;

                                context.beginPath();
                                context.arc(centerX, centerY, radius, 0, 2 * Math.PI);
                                context.lineWidth = 5;
                                context.strokeStyle = '#2ecc71';
                                context.stroke();
                            });
                        } else {
                            isFaceDetected = false;
                            snapBtn.disabled = true;
                            statusText.textContent = "Recherche de visage...";
                            statusText.style.color = "var(--danger)";
                        }
                    }, 100);
                });
            } catch (err) {
                alert("Impossible d'accéder à la caméra: " + err);
            }
        });

        snapBtn.addEventListener('click', () => {
            if (!isFaceDetected) return;
            
            const context = snapshot.getContext('2d');
            context.drawImage(video, 0, 0, 320, 240);
            const dataURL = snapshot.toDataURL('image/jpeg');
            
            photoPreview.src = dataURL;
            photoPreview.style.display = 'block';
            video.style.display = 'none';
            overlay.style.display = 'none';
            photoData.value = dataURL;
            snapBtn.style.display = 'none';
            statusText.textContent = "Photo capturée !";

            if (video.srcObject) {
                video.srcObject.getTracks().forEach(track => track.stop());
            }
        });

        form.addEventListener('submit', (e) => {
            if(!photoData.value) {
                e.preventDefault();
                alert('Veuillez capturer une photo de profil avec votre visage détecté !');
            }
        });
    </script>
</body>
</html>
