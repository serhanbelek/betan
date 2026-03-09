<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: ' . SITE_URL . '/index.php');
    exit;
}

// Handle AJAX like
if (isset($_GET['ajax']) && $_GET['ajax'] === 'like') {
    header('Content-Type: application/json');
    if (!isLoggedIn()) {
        echo json_encode(['redirect' => SITE_URL . '/login.php']);
        exit;
    }
    $kuponId = (int)($_POST['kupon_id'] ?? 0);
    if ($kuponId <= 0) {
        echo json_encode(['error' => 'Geçersiz kupon.']);
        exit;
    }
    $userId = (int)$_SESSION['user_id'];
    $check = $pdo->prepare('SELECT id FROM begeniler WHERE kupon_id=:k AND user_id=:u');
    $check->execute([':k' => $kuponId, ':u' => $userId]);
    if ($check->fetch()) {
        $pdo->prepare('DELETE FROM begeniler WHERE kupon_id=:k AND user_id=:u')
            ->execute([':k' => $kuponId, ':u' => $userId]);
        $action = 'unliked';
    } else {
        $pdo->prepare('INSERT INTO begeniler (kupon_id, user_id) VALUES (:k, :u)')
            ->execute([':k' => $kuponId, ':u' => $userId]);
        $action = 'liked';
    }
    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM begeniler WHERE kupon_id=:k');
    $countStmt->execute([':k' => $kuponId]);
    $count = (int)$countStmt->fetchColumn();
    echo json_encode(['success' => true, 'action' => $action, 'count' => $count]);
    exit;
}

// Handle comment submission
$commentError = '';
$commentSuccess = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['yorum'])) {
    if (!isLoggedIn()) {
        $commentError = 'Yorum yapmak için giriş yapmalısınız.';
    } elseif (!isVip()) {
        $commentError = 'Yorum yazmak için VIP üyelik gereklidir.';
    } elseif (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $commentError = 'Geçersiz güvenlik token.';
    } else {
        $yorumText = trim($_POST['yorum'] ?? '');
        if (empty($yorumText)) {
            $commentError = 'Yorum boş olamaz.';
        } elseif (mb_strlen($yorumText) > 1000) {
            $commentError = 'Yorum en fazla 1000 karakter olabilir.';
        } else {
            $ins = $pdo->prepare('INSERT INTO yorumlar (kupon_id, user_id, yorum) VALUES (:k, :u, :y)');
            $ins->execute([':k' => $id, ':u' => $_SESSION['user_id'], ':y' => $yorumText]);
            $commentSuccess = 'Yorumunuz eklendi.';
        }
    }
}

// Fetch coupon
$stmt = $pdo->prepare('SELECT k.*, u.username AS admin_name FROM kuponlar k JOIN users u ON u.id=k.admin_id WHERE k.id=:id');
$stmt->execute([':id' => $id]);
$kupon = $stmt->fetch();
if (!$kupon) {
    header('Location: ' . SITE_URL . '/index.php');
    exit;
}

// Like count & user liked?
$likeStmt = $pdo->prepare('SELECT COUNT(*) FROM begeniler WHERE kupon_id=:k');
$likeStmt->execute([':k' => $id]);
$likeCount = (int)$likeStmt->fetchColumn();

$userLiked = false;
if (isLoggedIn()) {
    $ulStmt = $pdo->prepare('SELECT id FROM begeniler WHERE kupon_id=:k AND user_id=:u');
    $ulStmt->execute([':k' => $id, ':u' => $_SESSION['user_id']]);
    $userLiked = (bool)$ulStmt->fetch();
}

// Comments
$yorumStmt = $pdo->prepare(
    'SELECT y.*, u.username, u.role FROM yorumlar y JOIN users u ON u.id=y.user_id WHERE y.kupon_id=:k ORDER BY y.created_at DESC'
);
$yorumStmt->execute([':k' => $id]);
$yorumlar = $yorumStmt->fetchAll();

$pageTitle = e($kupon['mac_adi']);
require_once __DIR__ . '/includes/header.php';

function sonucBadge(string $sonuc): string {
    return match ($sonuc) {
        'kazandi'  => '<span class="badge-kazandi"><i class="fas fa-check-circle me-1"></i>Kazandı</span>',
        'kaybetti' => '<span class="badge-kaybetti"><i class="fas fa-times-circle me-1"></i>Kaybetti</span>',
        default    => '<span class="badge-bekliyor"><i class="fas fa-clock me-1"></i>Bekliyor</span>',
    };
}
?>

<main class="flex-grow-1 py-5">
    <div class="container">
        <div class="row">
            <!-- Main content -->
            <div class="col-lg-8">
                <!-- Coupon detail card -->
                <div class="card-coupon mb-4">
                    <div class="card-header d-flex justify-content-between align-items-start">
                        <div>
                            <div class="match-name fs-4"><?php echo e($kupon['mac_adi']); ?></div>
                            <div class="match-date mt-1">
                                <i class="fas fa-calendar-alt me-1"></i>
                                <?php echo e(date('d.m.Y H:i', strtotime($kupon['mac_tarihi']))); ?>
                            </div>
                        </div>
                        <?php echo sonucBadge($kupon['sonuc']); ?>
                    </div>
                    <div class="card-body">
                        <h5 class="text-gold fw-bold mb-3"><?php echo e($kupon['baslik']); ?></h5>
                        <div class="d-flex align-items-center gap-3 mb-4 flex-wrap">
                            <div>
                                <small class="text-muted d-block mb-1">Tahmin</small>
                                <span class="badge-tahmin fs-6"><i class="fas fa-crosshairs me-1"></i><?php echo e($kupon['tahmin']); ?></span>
                            </div>
                            <div>
                                <small class="text-muted d-block mb-1">Oran</small>
                                <span class="oran-box fs-5"><?php echo e(number_format((float)$kupon['oran'], 2)); ?></span>
                            </div>
                            <div>
                                <small class="text-muted d-block mb-1">Sonuç</small>
                                <?php echo sonucBadge($kupon['sonuc']); ?>
                            </div>
                        </div>

                        <h6 class="text-gold mb-2"><i class="fas fa-chart-line me-2"></i>Analiz</h6>
                        <div class="analiz-box mb-4">
                            <?php echo nl2br(e($kupon['analiz'])); ?>
                        </div>

                        <small class="text-muted">
                            <i class="fas fa-user-shield me-1"></i>Yayınlayan: <span class="text-gold"><?php echo e($kupon['admin_name']); ?></span>
                            &nbsp;|&nbsp;
                            <i class="fas fa-clock me-1"></i><?php echo e(date('d.m.Y H:i', strtotime($kupon['created_at']))); ?>
                        </small>
                    </div>
                    <div class="card-footer d-flex align-items-center gap-3">
                        <button id="likeBtn"
                                class="btn-like <?php echo $userLiked ? 'liked' : ''; ?>"
                                data-kupon-id="<?php echo (int)$kupon['id']; ?>">
                            <i class="fas fa-thumbs-up me-2"></i>
                            <span id="likeCount"><?php echo $likeCount; ?></span> Beğeni
                        </button>
                        <?php if (!isLoggedIn()): ?>
                            <small class="text-muted"><a href="<?php echo SITE_URL; ?>/login.php" class="text-gold">Giriş yaparak</a> beğenebilirsiniz.</small>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Comments section -->
                <div class="mb-4">
                    <h5 class="section-title"><i class="fas fa-comments me-2"></i>Yorumlar (<?php echo count($yorumlar); ?>)</h5>

                    <?php if ($commentError): ?>
                        <div class="alert-danger-dark mb-3 alert-auto-dismiss"><i class="fas fa-exclamation-triangle me-2"></i><?php echo e($commentError); ?></div>
                    <?php endif; ?>
                    <?php if ($commentSuccess): ?>
                        <div class="alert-success-dark mb-3 alert-auto-dismiss"><i class="fas fa-check-circle me-2"></i><?php echo e($commentSuccess); ?></div>
                    <?php endif; ?>

                    <?php if (isVip()): ?>
                        <div class="form-card mb-4">
                            <h6 class="text-gold mb-3"><i class="fas fa-pen me-2"></i>Yorum Yaz</h6>
                            <form method="POST">
                                <input type="hidden" name="csrf_token" value="<?php echo e(generateCsrfToken()); ?>">
                                <div class="mb-3">
                                    <textarea name="yorum" class="form-control" rows="3" placeholder="Analizinizi paylaşın..." maxlength="1000"></textarea>
                                </div>
                                <button type="submit" class="btn btn-gold"><i class="fas fa-paper-plane me-2"></i>Gönder</button>
                            </form>
                        </div>
                    <?php elseif (isLoggedIn()): ?>
                        <div class="alert-danger-dark mb-4">
                            <i class="fas fa-crown me-2 text-gold"></i>
                            Yorum yazmak için <strong class="text-gold">VIP üyelik</strong> gereklidir.
                        </div>
                    <?php else: ?>
                        <div class="alert-danger-dark mb-4">
                            <i class="fas fa-sign-in-alt me-2"></i>
                            Yorum yazmak için <a href="<?php echo SITE_URL; ?>/login.php" class="text-gold fw-semibold">giriş yapın</a>.
                        </div>
                    <?php endif; ?>

                    <?php if (empty($yorumlar)): ?>
                        <p class="text-muted text-center py-3">Henüz yorum yapılmamış.</p>
                    <?php else: ?>
                        <?php foreach ($yorumlar as $y): ?>
                        <div class="comment-item">
                            <div class="d-flex justify-content-between">
                                <span class="comment-user">
                                    <i class="fas fa-user-circle me-1"></i><?php echo e($y['username']); ?>
                                    <?php if ($y['role'] === 'vip'): ?>
                                        <span class="badge-vip ms-1">VIP</span>
                                    <?php elseif ($y['role'] === 'admin'): ?>
                                        <span class="badge-admin ms-1">ADMIN</span>
                                    <?php endif; ?>
                                </span>
                                <span class="comment-date"><i class="fas fa-clock me-1"></i><?php echo e(date('d.m.Y H:i', strtotime($y['created_at']))); ?></span>
                            </div>
                            <div class="comment-text"><?php echo nl2br(e($y['yorum'])); ?></div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <div class="card-coupon p-4 mb-4">
                    <h6 class="text-gold mb-3"><i class="fas fa-info-circle me-2"></i>Kupon Özeti</h6>
                    <table class="table table-sm mb-0 table-dark-custom">
                        <tr><td class="text-muted">Maç</td><td class="fw-semibold"><?php echo e($kupon['mac_adi']); ?></td></tr>
                        <tr><td class="text-muted">Tarih</td><td><?php echo e(date('d.m.Y H:i', strtotime($kupon['mac_tarihi']))); ?></td></tr>
                        <tr><td class="text-muted">Tahmin</td><td><span class="badge-tahmin"><?php echo e($kupon['tahmin']); ?></span></td></tr>
                        <tr><td class="text-muted">Oran</td><td><span class="oran-box"><?php echo e(number_format((float)$kupon['oran'], 2)); ?></span></td></tr>
                        <tr><td class="text-muted">Sonuç</td><td><?php echo sonucBadge($kupon['sonuc']); ?></td></tr>
                    </table>
                </div>

                <a href="<?php echo SITE_URL; ?>/index.php" class="btn btn-outline-gold w-100">
                    <i class="fas fa-arrow-left me-2"></i>Tüm Kuponlar
                </a>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
