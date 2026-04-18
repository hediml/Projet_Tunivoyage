<?php
// Face login view - uses native PHP session
$photoRaw = $_SESSION['photo_profil'] ?? '';
$profilePhotoSrc = '';

if ($photoRaw !== '') {
    $absolutePath = '';
    
    // Check if it's already an absolute Windows path
    $normalizedPhoto = str_replace('\\', '/', $photoRaw);
    if (preg_match('#^[A-Za-z]:/#', $normalizedPhoto)) {
        $absolutePath = $photoRaw;
    } else {
        // Resolve from uploads directory using our helper functions
        $relative = tunivoyage_extract_upload_relative_path($photoRaw, 'profiles');
        if ($relative !== '' && strpos($relative, 'tunivoyage_uploads/') === 0) {
            $subPath = substr($relative, strlen('tunivoyage_uploads/'));
            $absolutePath = tunivoyage_upload_root() . '/' . $subPath;
        }
    }
    
    if ($absolutePath !== '' && is_file($absolutePath)) {
        // Read file and encode as base64 data URI
        $ext = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));
        $mimeMap = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp'];
        $mime = $mimeMap[$ext] ?? 'image/jpeg';
        $imageData = @file_get_contents($absolutePath);
        if ($imageData !== false) {
            $profilePhotoSrc = 'data:' . $mime . ';base64,' . base64_encode($imageData);
        }
    }
}
$successUrl = '/face-login/success';
?>
<style>
.face-auth-container {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 40px;
    min-height: 80vh;
    background: linear-gradient(135deg, #1e1e2f 0%, #0f0f1a 100%);
    color: white;
    text-align: center;
}
.video-wrapper {
    position: relative;
    width: 640px;
    height: 480px;
    border-radius: 24px;
    overflow: hidden;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
    background: #000;
    border: 4px solid rgba(255, 255, 255, 0.1);
    margin: 2rem 0;
}
#webcam {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transform: scaleX(-1);
}
#overlay-canvas {
    position: absolute;
    top: 0; left: 0;
    width: 100%; height: 100%;
    transform: scaleX(-1);
}
.status-panel {
    background: rgba(255, 255, 255, 0.05);
    backdrop-filter: blur(12px);
    padding: 20px 40px;
    border-radius: 20px;
    border: 1px solid rgba(255, 255, 255, 0.1);
    width: 100%;
    max-width: 500px;
}
.progress-container {
    margin-top: 15px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 10px;
    height: 12px;
    width: 100%;
    overflow: hidden;
}
#match-bar {
    height: 100%;
    width: 0%;
    background: linear-gradient(90deg, #ff4b2b, #ff416c);
    transition: width 0.3s ease, background 0.3s ease;
}
.loader-spinner {
    width: 24px; height: 24px;
    border: 3px solid rgba(255,255,255,0.1);
    border-top: 3px solid #ff416c;
    border-radius: 50%;
    animation: spin 1s linear infinite;
    display: inline-block;
    margin-right: 10px;
    vertical-align: middle;
}
@keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
</style>

<div class="face-auth-container">
    <h1 style="font-size: 2.5rem; font-weight: 800; margin-bottom: 0.5rem;">Authentification Faciale</h1>
    <p style="color: #a0aec0; margin-bottom: 2rem;">Veuillez regarder la caméra pour confirmer votre identité.</p>

    <div class="video-wrapper">
        <video id="webcam" autoplay muted playsinline></video>
        <canvas id="overlay-canvas"></canvas>
        <div id="camera-overlay" style="position:absolute;top:0;left:0;width:100%;height:100%;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,0.8);z-index:100;">
            <button id="start-btn" onclick="requestCameraAccess()" style="background:#ff416c;color:white;border:none;padding:15px 30px;border-radius:10px;cursor:pointer;font-weight:bold;font-size:1.1rem;box-shadow:0 4px 15px rgba(255,65,108,0.4);">Démarrer la Caméra</button>
        </div>
    </div>

    <div class="status-panel">
        <div id="status-header">
            <div class="loader-spinner" id="loader"></div>
            <span id="status-message" style="font-weight:600;">Action requise: Cliquez sur le bouton rose.</span>
        </div>
        <div class="progress-container">
            <div id="match-bar"></div>
        </div>
        <div style="display:flex;justify-content:space-between;margin-top:8px;font-size:0.9rem;color:#a0aec0;">
            <span>Ressemblance</span>
            <span id="resemblance-percent">0%</span>
        </div>
    </div>

    <?php if($profilePhotoSrc !== ''): ?>
    <img id="ref-image" src="<?= htmlspecialchars($profilePhotoSrc) ?>" style="display:none;">
    <?php else: ?>
    <div id="no-photo-error" style="margin-top:20px;padding:16px 24px;background:rgba(255,65,108,0.15);border:1px solid #ff416c;border-radius:12px;color:#ff416c;">
        ⚠️ Aucune photo de profil trouvée. Veuillez <a href="/profile" style="color:#ff416c;text-decoration:underline;">ajouter une photo</a> avant de continuer.
    </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>
<script>
const FACE_SUCCESS_URL = <?= json_encode($successUrl) ?>;
const HAS_PHOTO = <?= json_encode($profilePhotoSrc !== '') ?>;

async function requestCameraAccess() {
    if (!HAS_PHOTO) {
        document.getElementById('status-message').innerText = 'Aucune photo de profil. Ajoutez-en une depuis votre profil.';
        return;
    }

    const video  = document.getElementById('webcam');
    const canvas = document.getElementById('overlay-canvas');
    const statusMsg = document.getElementById('status-message');
    const overlay   = document.getElementById('camera-overlay');
    const matchBar  = document.getElementById('match-bar');
    const percentText = document.getElementById('resemblance-percent');
    const loader    = document.getElementById('loader');
    const refImg    = document.getElementById('ref-image');
    const MODEL_PATH = 'https://cdn.jsdelivr.net/gh/justadudewhohacks/face-api.js@master/weights';
    let isVerifying = false;

    try {
        statusMsg.innerText = "Accès à la caméra...";
        overlay.style.display = "none";

        const stream = await navigator.mediaDevices.getUserMedia({ video: { width: 640, height: 480 } });
        video.srcObject = stream;

        statusMsg.innerText = "Chargement de l'IA...";
        await Promise.all([
            faceapi.nets.ssdMobilenetv1.loadFromUri(MODEL_PATH),
            faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_PATH),
            faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_PATH)
        ]);

        statusMsg.innerText = "Analyse du profil...";
        const refDetection = await faceapi.detectSingleFace(refImg).withFaceLandmarks().withFaceDescriptor();
        if (!refDetection) throw new Error("Visage non détecté sur votre photo de profil.");

        const faceMatcher = new faceapi.FaceMatcher(refDetection, 0.5);
        loader.style.display = 'none';
        statusMsg.innerText = "Prêt! Veuillez regarder la caméra.";

        const displaySize = { width: video.videoWidth, height: video.videoHeight };
        faceapi.matchDimensions(canvas, displaySize);

        const faceInterval = setInterval(async () => {
            if (video.paused || video.ended || isVerifying) return;

            const detections = await faceapi.detectAllFaces(video).withFaceLandmarks().withFaceDescriptors();
            const resizedDetections = faceapi.resizeResults(detections, displaySize);
            const ctx = canvas.getContext('2d');
            ctx.clearRect(0, 0, canvas.width, canvas.height);

            if (detections.length > 0) {
                const bestMatch = faceMatcher.findBestMatch(detections[0].descriptor);
                let resemblance = Math.round((1 - bestMatch.distance) * 140);
                if (resemblance > 100) resemblance = 100;
                if (resemblance < 0)   resemblance = 0;

                percentText.innerText = resemblance + "%";
                matchBar.style.width  = resemblance + "%";
                const isOk = resemblance >= 90;
                matchBar.style.background = isOk ? '#48bb78' : '#ff416c';

                const box = resizedDetections[0].detection.box;
                ctx.strokeStyle = isOk ? '#48bb78' : '#ff416c';
                ctx.lineWidth   = 4;
                ctx.strokeRect(box.x, box.y, box.width, box.height);

                if (isOk) {
                    isVerifying = true;
                    clearInterval(faceInterval);
                    statusMsg.innerText = "Succès! Connexion...";

                    const res = await fetch(FACE_SUCCESS_URL, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ resemblance: resemblance })
                    });

                    if (res.ok) {
                        const data = await res.json();
                        window.location.href = data.redirectUrl || '/';
                    } else {
                        isVerifying = false;
                        statusMsg.innerText = "Erreur de validation. Réessayez.";
                    }
                }
            }
        }, 300);

    } catch(err) {
        statusMsg.style.color = "#ff416c";
        statusMsg.innerText   = "Erreur: " + err.message;
        overlay.style.display = "flex";
        console.error(err);
    }
}
</script>
