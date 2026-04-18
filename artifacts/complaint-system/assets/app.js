// Modal helpers
function openModal(id) {
    document.getElementById(id).classList.add('active');
}

function closeModal(id) {
    document.getElementById(id).classList.remove('active');
}

// Close modal on overlay click
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.classList.remove('active');
    }
});

// Auto-dismiss alerts
setTimeout(function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(a) {
        a.style.transition = 'opacity 0.5s';
        a.style.opacity = '0';
        setTimeout(() => a.remove(), 500);
    });
}, 4000);

// Image preview on file select
const imgInput = document.getElementById('complaint-image');
if (imgInput) {
    imgInput.addEventListener('change', function() {
        const preview = document.getElementById('img-preview');
        if (this.files && this.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                if (!preview) {
                    const img = document.createElement('img');
                    img.id = 'img-preview';
                    img.style.cssText = 'max-width:120px;margin-top:8px;border-radius:8px;border:1px solid #ddd;';
                    imgInput.parentNode.appendChild(img);
                }
                const p = document.getElementById('img-preview') || document.createElement('img');
                p.src = e.target.result;
                p.style.cssText = 'max-width:120px;margin-top:8px;border-radius:8px;border:1px solid #ddd;display:block;';
                if (!document.getElementById('img-preview')) {
                    p.id = 'img-preview';
                    imgInput.parentNode.appendChild(p);
                }
            };
            reader.readAsDataURL(this.files[0]);
        }
    });
}

// Admin: populate update modal
function openUpdateModal(id, status, remark) {
    document.getElementById('update-id').value = id;
    document.getElementById('update-status').value = status;
    document.getElementById('update-remark').value = remark || '';
    openModal('updateModal');
}

// Confirm delete / action
function confirmAction(msg) {
    return confirm(msg);
}
