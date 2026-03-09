<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    header('Location: ' . SITE_URL . '/index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Geçersiz güvenlik token. Lütfen tekrar deneyin.';
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $error = 'E-posta ve şifre zorunludur.';
        } else {
            $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id']  = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role']     = $user['role'];

                header('Location: ' . SITE_URL . '/index.php');
                exit;
            } else {
                $error = 'E-posta veya şifre hatalı.';
            }
        }
    }
}

$pageTitle = 'Giriş Yap';
require_once __DIR__ . '/includes/header.php';
?>

<main class="flex-grow-1 d-flex align-items-center py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5 col-lg-4">
                <div class="form-card">
                    <div class="text-center mb-4">
                        <i class="fas fa-trophy fa-2x text-gold mb-3"></i>
                        <h2 class="fw-bold mb-1"><?php echo SITE_NAME; ?></h2>
                        <p class="text-muted small">Hesabınıza giriş yapın</p>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert-danger-dark mb-4 alert-auto-dismiss"><i class="fas fa-exclamation-triangle me-2"></i><?php echo e($error); ?></div>
                    <?php endif; ?>

                    <form method="POST" novalidate>
                        <input type="hidden" name="csrf_token" value="<?php echo e(generateCsrfToken()); ?>">

                        <div class="mb-3">
                            <label class="form-label"><i class="fas fa-envelope me-1"></i>E-posta</label>
                            <input type="email" name="email" class="form-control" placeholder="ornek@mail.com"
                                   value="<?php echo e($_POST['email'] ?? ''); ?>" required>
                        </div>

                        <div class="mb-4">
                            <label class="form-label"><i class="fas fa-lock me-1"></i>Şifre</label>
                            <div class="password-toggle">
                                <input type="password" id="loginPassword" name="password" class="form-control" placeholder="••••••••" required style="padding-right:40px">
                                <i class="toggle-eye fas fa-eye-slash"></i>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-gold w-100 py-2">
                            <i class="fas fa-sign-in-alt me-2"></i>Giriş Yap
                        </button>
                    </form>

                    <hr class="my-4" style="border-color: #2a2a2a;">
                    <p class="text-center text-muted small mb-1">
                        Hesabınız yok mu?
                        <a href="<?php echo SITE_URL; ?>/register.php" class="text-gold text-decoration-none fw-semibold">Kayıt Ol</a>
                    </p>
                    <p class="text-center text-muted small mb-0">
                        <a href="#" class="text-muted text-decoration-none" style="font-size:.82rem"><i class="fas fa-question-circle me-1"></i>Şifremi Unuttum</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
