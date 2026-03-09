<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    header('Location: ' . SITE_URL . '/index.php');
    exit;
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Geçersiz güvenlik token. Lütfen tekrar deneyin.';
    } else {
        $username  = trim($_POST['username'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $password  = $_POST['password'] ?? '';
        $password2 = $_POST['password2'] ?? '';

        if (empty($username) || empty($email) || empty($password) || empty($password2)) {
            $error = 'Tüm alanlar zorunludur.';
        } elseif (strlen($username) < 3 || strlen($username) > 50) {
            $error = 'Kullanıcı adı 3-50 karakter arasında olmalıdır.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Geçerli bir e-posta adresi girin.';
        } elseif (strlen($password) < 6) {
            $error = 'Şifre en az 6 karakter olmalıdır.';
        } elseif ($password !== $password2) {
            $error = 'Şifreler eşleşmiyor.';
        } else {
            // Check uniqueness
            $check = $pdo->prepare('SELECT id FROM users WHERE username = :u OR email = :e LIMIT 1');
            $check->execute([':u' => $username, ':e' => $email]);
            if ($check->fetch()) {
                $error = 'Bu kullanıcı adı veya e-posta zaten kullanılıyor.';
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
                $ins  = $pdo->prepare('INSERT INTO users (username, email, password, role) VALUES (:u, :e, :p, "user")');
                $ins->execute([':u' => $username, ':e' => $email, ':p' => $hash]);
                $success = 'Kayıt başarılı! Giriş sayfasına yönlendiriliyorsunuz...';
                header('Refresh: 2; URL=' . SITE_URL . '/login.php');
            }
        }
    }
}

$pageTitle = 'Kayıt Ol';
require_once __DIR__ . '/includes/header.php';
?>

<main class="flex-grow-1 d-flex align-items-center py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="form-card">
                    <div class="text-center mb-4">
                        <i class="fas fa-user-plus fa-2x text-gold mb-3"></i>
                        <h2 class="fw-bold mb-1">Üye Ol</h2>
                        <p class="text-muted small">Hemen ücretsiz üye olun</p>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert-danger-dark mb-4 alert-auto-dismiss"><i class="fas fa-exclamation-triangle me-2"></i><?php echo e($error); ?></div>
                    <?php endif; ?>
                    <?php if ($success): ?>
                        <div class="alert-success-dark mb-4"><i class="fas fa-check-circle me-2"></i><?php echo e($success); ?></div>
                    <?php endif; ?>

                    <form method="POST" novalidate>
                        <input type="hidden" name="csrf_token" value="<?php echo e(generateCsrfToken()); ?>">

                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-user me-1"></i>Kullanıcı Adı</label>
                            <input type="text" name="username" class="form-control" placeholder="kullanici_adi"
                                   value="<?php echo e($_POST['username'] ?? ''); ?>" required minlength="3" maxlength="50">
                        </div>

                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-envelope me-1"></i>E-posta</label>
                            <input type="email" name="email" class="form-control" placeholder="ornek@mail.com"
                                   value="<?php echo e($_POST['email'] ?? ''); ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-lock me-1"></i>Şifre</label>
                            <div class="password-toggle">
                                <input type="password" id="passwordInput" name="password" class="form-control" placeholder="En az 6 karakter" required minlength="6" style="padding-right:40px">
                                <i class="toggle-eye fas fa-eye-slash"></i>
                            </div>
                            <div class="mt-2">
                                <div class="progress-gold">
                                    <div class="progress-fill" id="passwordStrength" style="width:0%"></div>
                                </div>
                                <div class="d-flex justify-content-between mt-1">
                                    <small class="text-muted" style="font-size:.75rem">Şifre gücü</small>
                                    <small id="strengthLabel" style="font-size:.75rem"></small>
                                </div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label"><i class="fas fa-lock me-1"></i>Şifre Tekrar</label>
                            <div class="password-toggle">
                                <input type="password" id="password2Input" name="password2" class="form-control" placeholder="Şifrenizi tekrar girin" required style="padding-right:40px">
                                <i class="toggle-eye fas fa-eye-slash"></i>
                            </div>
                            <div id="pwMatchMsg" class="mt-1" style="font-size:.78rem"></div>
                        </div>

                        <button type="submit" class="btn btn-gold w-100 py-2">
                            <i class="fas fa-user-plus me-2"></i>Kayıt Ol
                        </button>
                    </form>

                    <hr class="my-4" style="border-color: #2a2a2a;">
                    <p class="text-center text-muted small mb-0">
                        Zaten hesabınız var mı?
                        <a href="<?php echo SITE_URL; ?>/login.php" class="text-gold text-decoration-none fw-semibold">Giriş Yap</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
