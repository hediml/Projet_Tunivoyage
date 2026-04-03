import './bootstrap.js';
import './styles/app.css';

// Modal functions
function openModal(id, username, email, createdAt, photo, isVerified) {
    const modal = document.getElementById('userModal');
    if (!modal) return;

    document.getElementById('modalName').textContent = username;
    document.getElementById('modalAvatar').src = photo.trim() ? ('data:image/jpeg;base64,' + photo) : `https://ui-avatars.com/api/?name=${username}`;
    
    const badge = document.getElementById('modalBadge');
    if (isVerified) {
        badge.textContent = 'Vérifié';
        badge.style.background = '#d5f4e6';
        badge.style.color = '#27ae60';
    } else {
        badge.textContent = 'En attente';
        badge.style.background = '#fef2f2';
        badge.style.color = '#e74c3c';
    }

    const details = `
        <div><strong>Email:</strong> ${email}</div>
        <div><strong>Inscrit:</strong> ${createdAt}</div>
        <div><strong>Statut:</strong> ${isVerified ? 'Vérifié' : 'En attente'}</div>
    `;
    document.querySelector('.modal-details').innerHTML = details;

    modal.classList.add('active');
}

function closeModal() {
    const modal = document.getElementById('userModal');
    if (modal) modal.classList.remove('active');
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('userModal');
    if (modal && event.target === modal) {
        closeModal();
    }
}

// Webcam functionality for registration and admin profile
document.addEventListener('DOMContentLoaded', function() {
    const video = document.getElementById('video');
    const canvas = document.getElementById('snapshot');
    const photoData = document.getElementById('photo_data');
    const photoPreview = document.getElementById('photo-preview');
    const startBtn = document.getElementById('startBtn');
    const snapBtn = document.getElementById('snapBtn');
    const statusText = document.getElementById('statusText');

    if (startBtn && snapBtn) {
        // Registration page with face detection
        startBtn.addEventListener('click', function(e) {
            e.preventDefault();
            startCamera();
        });

        snapBtn.addEventListener('click', function(e) {
            e.preventDefault();
            takeSnapshot();
        });

        async function startCamera() {
            try {
                const stream = await navigator.mediaDevices.getUserMedia({ 
                    video: { facingMode: 'user' },
                    audio: false 
                });
                video.srcObject = stream;
                video.style.display = 'block';
                startBtn.style.display = 'none';
                snapBtn.style.display = 'inline-block';
                snapBtn.disabled = false;
                if (statusText) statusText.textContent = 'Détection en cours...';
            } catch (err) {
                console.error('Erreur accès caméra:', err);
                if (statusText) statusText.textContent = 'Erreur: caméra non accessible';
            }
        }

        function takeSnapshot() {
            if (!canvas || !video) return;
            
            const ctx = canvas.getContext('2d');
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            ctx.drawImage(video, 0, 0);

            // Convert to base64
            const imageData = canvas.toDataURL('image/jpeg');
            if (photoData) photoData.value = imageData;

            // Show preview
            if (photoPreview) {
                photoPreview.src = imageData;
                photoPreview.style.display = 'block';
            }

            // Stop video
            const tracks = video.srcObject.getTracks();
            tracks.forEach(track => track.stop());
            video.style.display = 'none';
            startBtn.style.display = 'inline-block';
            snapBtn.style.display = 'none';
            if (statusText) statusText.textContent = 'Photo capturée!';
        }
    } else if (startBtn && !snapBtn && video) {
        // Admin profile page
        let adminStream = null;

        startBtn.addEventListener('click', function(e) {
            e.preventDefault();
            
            if (startBtn.textContent === 'Activer Caméra') {
                navigator.mediaDevices.getUserMedia({ video: true })
                    .then(stream => {
                        adminStream = stream;
                        video.srcObject = stream;
                        video.style.display = 'block';
                        startBtn.textContent = 'Prendre Photo';
                    })
                    .catch(err => console.error('Erreur caméra:', err));
            } else {
                if (canvas) {
                    const ctx = canvas.getContext('2d');
                    canvas.width = video.videoWidth;
                    canvas.height = video.videoHeight;
                    ctx.drawImage(video, 0, 0);

                    const imageData = canvas.toDataURL('image/jpeg');
                    const photoDataInput = document.getElementById('photo_data');
                    if (photoDataInput) photoDataInput.value = imageData;

                    // Update preview
                    const preview = document.getElementById('profile-preview');
                    if (preview) preview.src = imageData;
                }

                // Stop stream
                if (adminStream) {
                    adminStream.getTracks().forEach(track => track.stop());
                }
                video.style.display = 'none';
                startBtn.textContent = 'Activer Caméra';
            }
        });
    }
});

// Form validation
function validateVerificationCode() {
    const code = document.querySelector('input[name="code"]');
    if (code && code.value.length !== 6) {
        alert('Le code de vérification doit contenir 6 chiffres');
        return false;
    }
    return true;
}

// Delete user confirmation
function confirmDelete(username) {
    return confirm(`Êtes-vous sûr de vouloir supprimer l'utilisateur "${username}"? Cette action est irréversible.`);
}
