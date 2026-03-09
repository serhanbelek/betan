// AJAX Like functionality
document.addEventListener('DOMContentLoaded', function () {
    // Like button handler
    const likeBtn = document.getElementById('likeBtn');
    if (likeBtn) {
        likeBtn.addEventListener('click', function () {
            const kuponId = this.dataset.kuponId;
            const countEl = document.getElementById('likeCount');

            fetch('?ajax=like', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                credentials: 'same-origin',
                body: 'kupon_id=' + encodeURIComponent(kuponId)
            })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data.success) {
                    if (countEl) countEl.textContent = data.count;
                    if (data.action === 'liked') {
                        likeBtn.classList.add('liked');
                    } else {
                        likeBtn.classList.remove('liked');
                    }
                } else if (data.redirect) {
                    window.location.href = data.redirect;
                } else if (data.error) {
                    showToast(data.error, 'danger');
                }
            })
            .catch(function () {
                showToast('Bir hata oluştu.', 'danger');
            });
        });
    }

    // Auto-dismiss alerts
    document.querySelectorAll('.alert-auto-dismiss').forEach(function (el) {
        setTimeout(function () {
            el.style.transition = 'opacity .5s';
            el.style.opacity = '0';
            setTimeout(function () { el.remove(); }, 500);
        }, 4000);
    });
});

function showToast(message, type) {
    type = type || 'info';
    var container = document.getElementById('toastContainer');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toastContainer';
        container.style.cssText = 'position:fixed;bottom:20px;right:20px;z-index:9999;display:flex;flex-direction:column;gap:8px;';
        document.body.appendChild(container);
    }
    var bg = type === 'danger' ? '#ff4444' : (type === 'success' ? '#00c851' : '#FFD700');
    var color = type === 'warning' ? '#000' : '#fff';
    var toast = document.createElement('div');
    toast.style.cssText = 'background:' + bg + ';color:' + color + ';padding:12px 20px;border-radius:8px;font-family:Poppins,sans-serif;font-size:.9rem;font-weight:500;box-shadow:0 4px 12px rgba(0,0,0,.4);max-width:300px;';
    toast.textContent = message;
    container.appendChild(toast);
    setTimeout(function () {
        toast.style.transition = 'opacity .4s';
        toast.style.opacity = '0';
        setTimeout(function () { toast.remove(); }, 400);
    }, 3500);
}
