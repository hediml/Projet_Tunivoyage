// Webcam handling
let webcamStream = null;

// Initialize webcam
function initWebcam() {
    const video = document.getElementById('webcam');
    if (!video) return;

    navigator.mediaDevices.getUserMedia({ video: true })
        .then(stream => {
            webcamStream = stream;
            video.srcObject = stream;
        })
        .catch(err => {
            console.error('Error accessing webcam:', err);
            alert('Impossible d\'accéder à la webcam. Vérifiez les permissions.');
        });
}

// Capture photo from webcam
function capturePhoto() {
    const video = document.getElementById('webcam');
    const canvas = document.createElement('canvas');
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    const ctx = canvas.getContext('2d');
    ctx.drawImage(video, 0, 0);
    
    const photoDataInput = document.getElementById('photo_data');
    photoDataInput.value = canvas.toDataURL('image/jpeg');
    
    alert('Photo capturée avec succès!');
}

// Stop webcam
function stopWebcam() {
    if (webcamStream) {
        webcamStream.getTracks().forEach(track => track.stop());
        webcamStream = null;
    }
}

// File upload for photo
function handleFileUpload(input) {
    if (!input.files || !input.files[0]) return;
    
    const reader = new FileReader();
    reader.onload = (e) => {
        const photoDataInput = document.getElementById('photo_data');
        photoDataInput.value = e.target.result;
        alert('Photo sélectionnée avec succès!');
    };
    reader.readAsDataURL(input.files[0]);
}

// Code input auto-advance
function setupCodeInputs() {
    const inputs = document.querySelectorAll('.code-input-group input');
    
    inputs.forEach((input, index) => {
        input.addEventListener('keyup', (e) => {
            if (e.key >= '0' && e.key <= '9') {
                if (input.value.length === 1 && index < inputs.length - 1) {
                    inputs[index + 1].focus();
                }
            } else if (e.key === 'Backspace' && input.value.length === 0 && index > 0) {
                inputs[index - 1].focus();
            }
        });
    });
}

// Modal functions
function openModal(id, name, email, date, photo, verified) {
    const modal = document.getElementById('userModal');
    if (!modal) return;

    document.getElementById('modalName').textContent = name;
    document.getElementById('modalEmail').textContent = email;
    document.getElementById('modalDate').textContent = date;
    
    const badge = document.getElementById('modalBadge');
    if (badge) {
        badge.textContent = verified ? 'Compte Vérifié' : 'Compte Non Vérifié';
        badge.style.color = verified ? 'var(--success)' : 'var(--danger)';
        badge.style.background = verified ? '#f0fff4' : '#fef2f2';
    }

    const photoUrl = photo ? '/uploads/' + photo : 'https://ui-avatars.com/api/?name=' + encodeURIComponent(name);
    document.getElementById('modalAvatar').src = photoUrl;
    
    const deleteForm = document.getElementById('deleteForm');
    if (deleteForm) {
        deleteForm.action = '/admin/delete/' + id;
    }
    
    modal.classList.add('active');
}

function closeModal() {
    const modal = document.getElementById('userModal');
    if (modal) {
        modal.classList.remove('active');
    }
}

// Close modal on outside click
window.addEventListener('click', (event) => {
    const modal = document.getElementById('userModal');
    if (modal && event.target === modal) {
        closeModal();
    }
});

// Form validation
function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

function validatePassword(password) {
    return password.length >= 8;
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', () => {
    setupCodeInputs();
    
    // Initialize webcam only if webcam element exists
    const webcamElement = document.getElementById('webcam');
    if (webcamElement) {
        initWebcam();
    }
});

// Clean up webcam when page unloads
window.addEventListener('beforeunload', () => {
    stopWebcam();
});

// Flash message auto-hide
const alerts = document.querySelectorAll('.alert');
alerts.forEach(alert => {
    setTimeout(() => {
        alert.style.display = 'none';
    }, 5000);
});

// Smooth scroll
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({ behavior: 'smooth' });
        }
    });
});
