/* =========================================================
   Belekbet Analiz Pro — main.js
   ========================================================= */
document.addEventListener('DOMContentLoaded', function () {

    /* ── 1. Navbar scroll effect ──────────────────────── */
    var navbar = document.querySelector('.bg-nav');
    if (navbar) {
        window.addEventListener('scroll', function () {
            navbar.classList.toggle('scrolled', window.scrollY > 50);
        }, { passive: true });
    }

    /* ── 2. Scroll-to-top button ──────────────────────── */
    var scrollTopBtn = document.getElementById('scrollTop');
    if (scrollTopBtn) {
        window.addEventListener('scroll', function () {
            scrollTopBtn.classList.toggle('visible', window.scrollY > 300);
        }, { passive: true });
        scrollTopBtn.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    /* ── 3. Count-up animation ────────────────────────── */
    function countUp(el, target, duration) {
        duration = duration || 1500;
        var start = 0;
        var step = target / (duration / 16);
        function update() {
            start += step;
            if (start >= target) {
                el.textContent = target;
                return;
            }
            el.textContent = Math.floor(start);
            requestAnimationFrame(update);
        }
        requestAnimationFrame(update);
    }
    var statEls = document.querySelectorAll('.stat-number[data-target]');
    if (statEls.length > 0) {
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    var el = entry.target;
                    var target = parseInt(el.getAttribute('data-target'), 10);
                    countUp(el, target);
                    observer.unobserve(el);
                }
            });
        }, { threshold: 0.5 });
        statEls.forEach(function (el) { observer.observe(el); });
    }

    /* ── 4. Card lazy-load / fadeInUp ────────────────── */
    var cardEls = document.querySelectorAll('.animate-card');
    if (cardEls.length > 0) {
        var cardObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    var el = entry.target;
                    var idx = parseInt(el.getAttribute('data-index') || '0', 10);
                    setTimeout(function () {
                        el.classList.add('visible');
                    }, idx * 80);
                    cardObserver.unobserve(el);
                }
            });
        }, { threshold: 0.1 });
        cardEls.forEach(function (el) { cardObserver.observe(el); });
    }

    /* ── 5. Like button AJAX ──────────────────────────── */
    var likeBtn = document.getElementById('likeBtn');
    if (likeBtn) {
        likeBtn.addEventListener('click', function () {
            var kuponId = this.dataset.kuponId;
            var countEl = document.getElementById('likeCount');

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
                        showToast('Kupon beğenildi!', 'success');
                    } else {
                        likeBtn.classList.remove('liked');
                        showToast('Beğeni kaldırıldı.', 'info');
                    }
                    /* heart beat animation */
                    likeBtn.classList.add('heart-beat');
                    setTimeout(function () { likeBtn.classList.remove('heart-beat'); }, 800);
                } else if (data.redirect) {
                    showToast('Beğenmek için giriş yapmalısınız.', 'warning');
                    setTimeout(function () { window.location.href = data.redirect; }, 1500);
                } else if (data.error) {
                    showToast(data.error, 'error');
                }
            })
            .catch(function () {
                showToast('Bir hata oluştu. Lütfen tekrar deneyin.', 'error');
            });
        });
    }

    /* ── 6. Auto-dismiss alerts ───────────────────────── */
    document.querySelectorAll('.alert-auto-dismiss').forEach(function (el) {
        setTimeout(function () {
            el.style.transition = 'opacity .5s';
            el.style.opacity = '0';
            setTimeout(function () { el.remove(); }, 500);
        }, 4000);
    });

    /* ── 7. Textarea char counter ─────────────────────── */
    var textareas = document.querySelectorAll('textarea[maxlength]');
    textareas.forEach(function (ta) {
        var max = parseInt(ta.getAttribute('maxlength'), 10);
        var counter = document.createElement('div');
        counter.className = 'char-counter mt-1';
        counter.textContent = '0 / ' + max;
        ta.parentNode.appendChild(counter);
        ta.addEventListener('input', function () {
            var len = ta.value.length;
            counter.textContent = len + ' / ' + max;
            counter.className = 'char-counter mt-1';
            if (len > max * 0.9) counter.classList.add('danger');
            else if (len > max * 0.7) counter.classList.add('warning');
        });
    });

    /* ── 8. Client-side coupon search/filter ──────────── */
    var searchInput = document.getElementById('couponSearch');
    var filterSelect = document.getElementById('couponFilter');
    var couponCards = document.querySelectorAll('.coupon-filter-item');

    function filterCoupons() {
        var q = searchInput ? searchInput.value.toLowerCase() : '';
        var f = filterSelect ? filterSelect.value : '';
        couponCards.forEach(function (card) {
            var mac = (card.getAttribute('data-mac') || '').toLowerCase();
            var sonuc = card.getAttribute('data-sonuc') || '';
            var matchSearch = !q || mac.includes(q);
            var matchFilter = !f || sonuc === f;
            if (matchSearch && matchFilter) {
                card.style.display = '';
            } else {
                card.style.display = 'none';
            }
        });
    }
    if (searchInput) searchInput.addEventListener('input', filterCoupons);
    if (filterSelect) filterSelect.addEventListener('change', filterCoupons);

    /* ── 9. Password visibility toggle ───────────────── */
    document.querySelectorAll('.toggle-eye').forEach(function (eye) {
        eye.addEventListener('click', function () {
            var input = this.closest('.password-toggle').querySelector('input');
            if (!input) return;
            var isText = input.type === 'text';
            input.type = isText ? 'password' : 'text';
            this.className = isText
                ? 'toggle-eye fas fa-eye'
                : 'toggle-eye fas fa-eye-slash';
        });
    });

    /* ── 10. Password strength indicator ─────────────── */
    var pwInput = document.getElementById('passwordInput');
    var pwStrength = document.getElementById('passwordStrength');
    var pwLabel = document.getElementById('strengthLabel');
    if (pwInput && pwStrength) {
        pwInput.addEventListener('input', function () {
            var val = this.value;
            var strength = 0;
            if (val.length >= 6)  strength++;
            if (val.length >= 10) strength++;
            if (/[A-Z]/.test(val)) strength++;
            if (/[0-9]/.test(val)) strength++;
            if (/[^A-Za-z0-9]/.test(val)) strength++;
            var pct = (strength / 5) * 100;
            var color = '#ff4757';
            var label = 'Zayıf';
            if (strength >= 4) { color = '#00d68f'; label = 'Güçlü'; }
            else if (strength >= 2) { color = '#FFD700'; label = 'Orta'; }
            pwStrength.style.width = pct + '%';
            pwStrength.style.background = color;
            if (pwLabel) { pwLabel.textContent = label; pwLabel.style.color = color; }
        });
    }

    /* ── 11. Live password confirm check ─────────────── */
    var pw2Input = document.getElementById('password2Input');
    if (pwInput && pw2Input) {
        function checkPwMatch() {
            if (pw2Input.value === '') { pw2Input.className = 'form-control'; return; }
            if (pw2Input.value === pwInput.value) {
                pw2Input.classList.remove('is-invalid');
                pw2Input.classList.add('is-valid');
            } else {
                pw2Input.classList.remove('is-valid');
                pw2Input.classList.add('is-invalid');
            }
        }
        pw2Input.addEventListener('input', checkPwMatch);
        pwInput.addEventListener('input', checkPwMatch);
    }

    /* ── 12. Form validation visual feedback ──────────── */
    document.querySelectorAll('form[novalidate] input, form[novalidate] textarea').forEach(function (input) {
        if (input.type === 'hidden' || input.type === 'submit') return;
        input.addEventListener('blur', function () {
            if (this.validity.valid && this.value.trim() !== '') {
                this.classList.remove('is-invalid');
                this.classList.add('is-valid');
            } else if (this.value.trim() !== '') {
                this.classList.remove('is-valid');
                this.classList.add('is-invalid');
            }
        });
    });

    /* ── 13. Login shake on error ─────────────────────── */
    var formCard = document.querySelector('.form-card');
    if (formCard && document.querySelector('.alert-danger-dark')) {
        formCard.classList.add('shake');
        formCard.addEventListener('animationend', function () {
            formCard.classList.remove('shake');
        });
    }

    /* ── 14. Custom confirm dialogs ───────────────────── */
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            e.preventDefault();
            var msg = this.getAttribute('data-confirm') || 'Emin misiniz?';
            var btn = this;
            showConfirm(msg, function () {
                if (btn.tagName === 'A') {
                    window.location.href = btn.href;
                } else if (btn.type === 'submit') {
                    btn.form && btn.form.submit();
                }
            });
        });
    });

    /* ── 15. Share buttons ────────────────────────────── */
    document.querySelectorAll('.btn-share').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var type = this.getAttribute('data-share');
            var url = encodeURIComponent(window.location.href);
            var title = encodeURIComponent(document.title);
            if (type === 'copy') {
                navigator.clipboard.writeText(window.location.href).then(function () {
                    showToast('Link kopyalandı!', 'success');
                }).catch(function () {
                    showToast('Link kopyalanamadı.', 'error');
                });
            } else if (type === 'twitter') {
                window.open('https://twitter.com/intent/tweet?url=' + url + '&text=' + title, '_blank', 'width=600,height=400');
            } else if (type === 'whatsapp') {
                window.open('https://wa.me/?text=' + title + '%20' + url, '_blank');
            }
        });
    });

    /* ── 16. Admin: AJAX role change ─────────────────── */
    document.querySelectorAll('.ajax-role-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var fd = new FormData(this);
            var row = this.closest('tr');
            fetch(window.location.href, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                body: new URLSearchParams(fd)
            })
            .then(function (r) { return r.text(); })
            .then(function () {
                showToast('Rol güncellendi.', 'success');
                if (row) {
                    var sel = form.querySelector('select[name="role"]');
                    if (sel) {
                        var roleMap = { admin: 'ADMIN', vip: 'VIP', user: 'NORMAL' };
                        var badgeCell = row.querySelector('.role-badge-cell');
                        if (badgeCell) {
                            var cls = sel.value === 'admin' ? 'badge-admin' : (sel.value === 'vip' ? 'badge-vip' : '');
                            var text = roleMap[sel.value] || 'NORMAL';
                            badgeCell.innerHTML = cls
                                ? '<span class="' + cls + '">' + text + '</span>'
                                : '<span style="background:rgba(255,255,255,.08);color:#bbb;border:1px solid #444;font-size:.7rem;padding:2px 8px;border-radius:4px">' + text + '</span>';
                        }
                    }
                }
            })
            .catch(function () { showToast('Hata oluştu.', 'error'); });
        });
    });

    /* ── 17. Admin: client-side user search ──────────── */
    var adminSearch = document.getElementById('adminUserSearch');
    if (adminSearch) {
        adminSearch.addEventListener('input', function () {
            var q = this.value.toLowerCase();
            document.querySelectorAll('tbody tr[data-user]').forEach(function (row) {
                var text = row.textContent.toLowerCase();
                row.style.display = text.includes(q) ? '' : 'none';
            });
        });
    }

});

/* ============================================================
   Global helpers (accessible outside DOMContentLoaded)
   ============================================================ */

/** Show a toast notification */
function showToast(message, type) {
    type = type || 'info';
    var container = document.getElementById('toastContainer');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toastContainer';
        document.body.appendChild(container);
    }
    var icons = {
        success: 'fa-check-circle',
        error:   'fa-exclamation-circle',
        warning: 'fa-exclamation-triangle',
        info:    'fa-info-circle'
    };
    var toast = document.createElement('div');
    toast.className = 'toast-item ' + type;
    toast.innerHTML = '<i class="fas ' + (icons[type] || 'fa-info-circle') + '"></i> ' + message;
    container.appendChild(toast);
    setTimeout(function () {
        toast.style.opacity = '0';
        setTimeout(function () { toast.remove(); }, 400);
    }, 3500);
}

/** Show a custom confirm dialog */
function showConfirm(message, onConfirm) {
    var backdrop = document.createElement('div');
    backdrop.className = 'confirm-modal-backdrop';
    backdrop.innerHTML =
        '<div class="confirm-modal-box">' +
            '<p class="text-light mb-4" style="font-size:.95rem">' + message + '</p>' +
            '<div class="d-flex gap-2 justify-content-end">' +
                '<button class="btn btn-outline-gold btn-sm" id="confirmCancel">İptal</button>' +
                '<button class="btn btn-gold btn-sm" id="confirmOk">Evet, Devam Et</button>' +
            '</div>' +
        '</div>';
    document.body.appendChild(backdrop);
    document.getElementById('confirmOk').addEventListener('click', function () {
        backdrop.remove();
        if (typeof onConfirm === 'function') onConfirm();
    });
    document.getElementById('confirmCancel').addEventListener('click', function () {
        backdrop.remove();
    });
    backdrop.addEventListener('click', function (e) {
        if (e.target === backdrop) backdrop.remove();
    });
}
