<footer class="footer mt-auto py-5">
    <div class="container">
        <div class="row g-4">
            <!-- Col 1: Brand -->
            <div class="col-md-4">
                <div class="mb-3">
                    <span class="fw-bold text-gold fs-5"><i class="fas fa-trophy me-2"></i><?php echo SITE_NAME; ?></span>
                </div>
                <p class="text-muted small mb-3">Premium maç analizleri &amp; kupon tahminleri. Uzman kadromuzun hazırladığı tahminlerle kazanma şansınızı artırın.</p>
                <div class="d-flex gap-2">
                    <a href="#" class="social-icon" title="Twitter/X"><i class="fab fa-x-twitter"></i></a>
                    <a href="#" class="social-icon" title="Instagram"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="social-icon" title="Telegram"><i class="fab fa-telegram"></i></a>
                </div>
            </div>
            <!-- Col 2: Quick links -->
            <div class="col-md-4">
                <h6 class="text-gold fw-semibold mb-3"><i class="fas fa-link me-2"></i>Hızlı Linkler</h6>
                <ul class="list-unstyled mb-0">
                    <li class="mb-2"><a href="<?php echo SITE_URL; ?>/index.php" class="footer-link"><i class="fas fa-home me-2"></i>Ana Sayfa</a></li>
                    <li class="mb-2"><a href="<?php echo SITE_URL; ?>/login.php" class="footer-link"><i class="fas fa-sign-in-alt me-2"></i>Giriş Yap</a></li>
                    <li class="mb-2"><a href="<?php echo SITE_URL; ?>/register.php" class="footer-link"><i class="fas fa-user-plus me-2"></i>Kayıt Ol</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/profil.php" class="footer-link"><i class="fas fa-user me-2"></i>Profilim</a></li>
                </ul>
            </div>
            <!-- Col 3: Disclaimer -->
            <div class="col-md-4">
                <h6 class="text-gold fw-semibold mb-3"><i class="fas fa-shield-alt me-2"></i>Sorumluluk Reddi</h6>
                <p class="text-muted small mb-2">Bu site yalnızca analiz ve tahmin paylaşım platformudur. Bahis oynamayı teşvik etmez.</p>
                <div class="d-flex align-items-center gap-2 mt-3">
                    <span style="background:var(--danger);color:#fff;font-weight:700;padding:4px 10px;border-radius:8px;font-size:.9rem;">18+</span>
                    <span class="text-muted small">Sorumlu oynayın. Kumar bağımlılığı risk yaratır.</span>
                </div>
            </div>
        </div>
        <hr style="border-color:var(--border-dark);margin: 24px 0 16px;">
        <div class="text-center">
            <p class="text-muted small mb-0">&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. Tüm hakları saklıdır.</p>
        </div>
    </div>
</footer>
<!-- Scroll to top button -->
<button id="scrollTop" title="Yukarı çık"><i class="fas fa-chevron-up"></i></button>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo SITE_URL; ?>/assets/js/main.js"></script>
</body>
</html>
