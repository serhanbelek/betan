<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

requireLogin();

$userId = (int)$_SESSION['user_id'];
$stmt = $pdo->prepare('SELECT * FROM users WHERE id=:id');
$stmt->execute([':id' => $userId]);
$user = $stmt->fetch();

$pwError   = '';
$pwSuccess = '';

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $pwError = 'Geçersiz güvenlik token.';
    } else {
        $current  = $_POST['current_password'] ?? '';
        $newPw    = $_POST['new_password'] ?? '';
        $newPw2   = $_POST['new_password2'] ?? '';
        if (empty($current) || empty($newPw) || empty($newPw2)) {
            $pwError = 'Tüm alanlar zorunludur.';
        } elseif (!password_verify($current, $user['password'])) {
            $pwError = 'Mevcut şifre hatalı.';
        } elseif (strlen($newPw) < 6) {
            $pwError = 'Yeni şifre en az 6 karakter olmalıdır.';
        } elseif ($newPw !== $newPw2) {
            $pwError = 'Şifreler eşleşmiyor.';
        } else {
            $hash = password_hash($newPw, PASSWORD_BCRYPT, ['cost' => 12]);
            $pdo->prepare('UPDATE users SET password=:p WHERE id=:id')
                ->execute([':p' => $hash, ':id' => $userId]);
            $pwSuccess = 'Şifreniz başarıyla güncellendi.';
        }
    }
}

// Liked coupons
$likedStmt = $pdo->prepare(
    'SELECT k.id, k.mac_adi, k.tahmin, k.oran, k.sonuc, k.mac_tarihi FROM begeniler b
     JOIN kuponlar k ON k.id=b.kupon_id
     WHERE b.user_id=:u ORDER BY b.created_at DESC LIMIT 10'
);
$likedStmt->execute([':u' => $userId]);
$liked = $likedStmt->fetchAll();

// Comment count
$commentCountStmt = $pdo->prepare('SELECT COUNT(*) FROM yorumlar WHERE user_id=:u');
$commentCountStmt->execute([':u' => $userId]);
$commentCount = (int)$commentCountStmt->fetchColumn();

// Like count
$likeCountStmt = $pdo->prepare('SELECT COUNT(*) FROM begeniler WHERE user_id=:u');
$likeCountStmt->execute([':u' => $userId]);
$likeCountTotal = (int)$likeCountStmt->fetchColumn();

function avatarColor(string $username): string {
    $colors = ['#e74c3c','#3498db','#2ecc71','#9b59b6','#e67e22','#1abc9c','#e91e63','#ff9800'];
    return $colors[ord($username[0]) % count($colors)];
}

$pageTitle = 'Profilim';
require_once __DIR__ . '/includes/header.php';
?>

<main class="flex-grow-1 py-5">
    <div class="container">
        <div class="row g-4">
            <!-- Profile card -->
            <div class="col-lg-4">
                <div class="form-card text-center mb-4">
                    <div class="profile-avatar mx-auto mb-3" style="background:<?php echo avatarColor($user['username']); ?>">
                        <?php echo strtoupper(mb_substr(e($user['username']), 0, 1)); ?>
                    </div>
                    <h4 class="fw-bold text-gold"><?php echo e($user['username']); ?></h4>
                    <p class="text-muted small mb-2"><?php echo e($user['email']); ?></p>
                    <div class="mb-3">
                        <?php if ($user['role'] === 'vip'): ?>
                            <span class="badge-vip">VIP ÜYE</span>
                        <?php elseif ($user['role'] === 'admin'): ?>
                            <span class="badge-admin">ADMİN</span>
                        <?php else: ?>
                            <span style="background:rgba(255,255,255,.1);color:#ccc;border:1px solid #444;font-size:.75rem;padding:4px 10px;border-radius:20px;">NORMAL ÜYE</span>
                        <?php endif; ?>
                    </div>
                    <p class="text-muted small">
                        <i class="fas fa-calendar-check me-1"></i>
                        Üyelik: <?php echo e(date('d.m.Y', strtotime($user['created_at']))); ?>
                    </p>

                    <!-- Stats -->
                    <div class="row g-2 mt-2">
                        <div class="col-6">
                            <div style="background:rgba(255,215,0,.06);border:1px solid var(--border-gold);border-radius:var(--radius-sm);padding:12px">
                                <div style="font-size:1.5rem;font-weight:700;color:var(--primary)"><?php echo $likeCountTotal; ?></div>
                                <div style="font-size:.72rem;color:var(--text-muted)">Beğeni</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div style="background:rgba(255,215,0,.06);border:1px solid var(--border-gold);border-radius:var(--radius-sm);padding:12px">
                                <div style="font-size:1.5rem;font-weight:700;color:var(--primary)"><?php echo $commentCount; ?></div>
                                <div style="font-size:.72rem;color:var(--text-muted)">Yorum</div>
                            </div>
                        </div>
                    </div>

                    <!-- Membership progress -->
                    <div class="membership-bar mt-3 text-start">
                        <div class="d-flex justify-content-between mb-1" style="font-size:.78rem">
                            <span class="text-muted">Üyelik Seviyesi</span>
                            <span class="text-gold"><?php echo $user['role'] === 'admin' ? 'Admin' : ($user['role'] === 'vip' ? 'VIP' : 'Normal'); ?></span>
                        </div>
                        <div class="progress-gold">
                            <div class="progress-fill" style="width:<?php echo $user['role'] === 'admin' ? 100 : ($user['role'] === 'vip' ? 75 : 25); ?>%"></div>
                        </div>
                        <div class="d-flex justify-content-between mt-1" style="font-size:.65rem;color:var(--text-muted)">
                            <span>Normal</span><span>VIP</span><span>Admin</span>
                        </div>
                    </div>

                    <?php if ($user['role'] === 'user'): ?>
                    <div class="alert-danger-dark mt-3 text-start" style="font-size:.82rem;">
                        <i class="fas fa-crown me-1 text-gold"></i>
                        VIP üyelik ile yorum yapabilirsiniz. Admin ile iletişime geçin.
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Password change form -->
                <div class="form-card">
                    <h6 class="text-gold mb-3"><i class="fas fa-key me-2"></i>Şifre Değiştir</h6>

                    <?php if ($pwError): ?>
                        <div class="alert-danger-dark mb-3 alert-auto-dismiss"><i class="fas fa-exclamation-triangle me-2"></i><?php echo e($pwError); ?></div>
                    <?php endif; ?>
                    <?php if ($pwSuccess): ?>
                        <div class="alert-success-dark mb-3 alert-auto-dismiss"><i class="fas fa-check-circle me-2"></i><?php echo e($pwSuccess); ?></div>
                    <?php endif; ?>

                    <form method="POST" novalidate>
                        <input type="hidden" name="csrf_token" value="<?php echo e(generateCsrfToken()); ?>">
                        <input type="hidden" name="action" value="change_password">
                        <div class="mb-3">
                            <label class="form-label" style="font-size:.82rem">Mevcut Şifre</label>
                            <div class="password-toggle">
                                <input type="password" name="current_password" class="form-control form-control-sm" placeholder="••••••••" style="padding-right:36px">
                                <i class="toggle-eye fas fa-eye-slash"></i>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" style="font-size:.82rem">Yeni Şifre</label>
                            <div class="password-toggle">
                                <input type="password" id="passwordInput" name="new_password" class="form-control form-control-sm" placeholder="En az 6 karakter" style="padding-right:36px">
                                <i class="toggle-eye fas fa-eye-slash"></i>
                            </div>
                            <div class="mt-1">
                                <div class="progress-gold">
                                    <div class="progress-fill" id="passwordStrength" style="width:0%;height:3px"></div>
                                </div>
                                <small id="strengthLabel" style="font-size:.7rem"></small>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" style="font-size:.82rem">Şifre Tekrar</label>
                            <div class="password-toggle">
                                <input type="password" id="password2Input" name="new_password2" class="form-control form-control-sm" placeholder="Şifrenizi tekrar girin" style="padding-right:36px">
                                <i class="toggle-eye fas fa-eye-slash"></i>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-outline-gold btn-sm w-100">
                            <i class="fas fa-save me-1"></i>Şifreyi Güncelle
                        </button>
                    </form>
                </div>
            </div>

            <div class="col-lg-8">
                <h5 class="section-title"><i class="fas fa-heart me-2"></i>Beğendiklerim</h5>
                <?php if (empty($liked)): ?>
                    <p class="text-muted">Henüz hiçbir kuponu beğenmediniz.</p>
                <?php else: ?>
                    <div class="card-coupon visible">
                        <div class="table-responsive">
                            <table class="table table-dark-custom mb-0">
                                <thead>
                                    <tr>
                                        <th>Maç</th>
                                        <th>Tahmin</th>
                                        <th>Oran</th>
                                        <th>Tarih</th>
                                        <th>Sonuç</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($liked as $k): ?>
                                    <tr>
                                        <td><?php echo e($k['mac_adi']); ?></td>
                                        <td><span class="badge-tahmin"><?php echo e($k['tahmin']); ?></span></td>
                                        <td><span class="oran-box small"><?php echo e(number_format((float)$k['oran'], 2)); ?></span></td>
                                        <td><?php echo e(date('d.m.Y', strtotime($k['mac_tarihi']))); ?></td>
                                        <td>
                                            <?php
                                            echo match ($k['sonuc']) {
                                                'kazandi'  => '<span class="badge-kazandi" style="font-size:.7rem">✅ Kazandı</span>',
                                                'kaybetti' => '<span class="badge-kaybetti" style="font-size:.7rem">❌ Kaybetti</span>',
                                                default    => '<span class="badge-bekliyor" style="font-size:.7rem">⏳ Bekliyor</span>',
                                            };
                                            ?>
                                        </td>
                                        <td><a href="<?php echo SITE_URL; ?>/kupon-detay.php?id=<?php echo (int)$k['id']; ?>" class="btn btn-outline-gold btn-sm">Detay</a></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
