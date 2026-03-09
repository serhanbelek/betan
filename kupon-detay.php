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
        } elseif (mb_strlen($yorumText) > 500) {
            $commentError = 'Yorum en fazla 500 karakter olabilir.';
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

function relativeTime(string $datetime): string {
    $diff = time() - strtotime($datetime);
    if ($diff < 60)           return $diff . ' saniye önce';
    if ($diff < 3600)         return floor($diff / 60) . ' dakika önce';
    if ($diff < 86400)        return floor($diff / 3600) . ' saat önce';
    if ($diff < 2592000)      return floor($diff / 86400) . ' gün önce';
    if ($diff < 31536000)     return floor($diff / 2592000) . ' ay önce';
    return floor($diff / 31536000) . ' yıl önce';
}

function avatarColor(string $username): string {
    $colors = ['#e74c3c','#3498db','#2ecc71','#9b59b6','#e67e22','#1abc9c','#e91e63','#ff9800'];
    return $colors[ord($username[0]) % count($colors)];
}
?>

<main class="flex-grow-1 py-4">
    <div class="container">

        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>/index.php"><i class="fas fa-home me-1"></i>Ana Sayfa</a></li>
                <li class="breadcrumb-item active"><?php echo e($kupon['mac_adi']); ?></li>
            </ol>
        </nav>

        <div class="row">
            <!-- Main content -->
            <div class="col-lg-8">
                <!-- Coupon detail card -->
                <div class="card-coupon visible mb-4">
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

                        <!-- Score placeholder -->
                        <?php if ($kupon['sonuc'] === 'bekliyor'): ?>
                        <div class="mb-4 text-center">
                            <div class="score-placeholder d-inline-flex">
                                <span style="font-size:1rem;color:var(--text-muted)"><?php echo e(explode(' vs ', $kupon['mac_adi'])[0] ?? 'Ev'); ?></span>
                                <span class="score-sep">?</span>
                                <span style="font-size:1.4rem;color:var(--text-muted)">-</span>
                                <span class="score-sep">?</span>
                                <span style="font-size:1rem;color:var(--text-muted)"><?php echo e(explode(' vs ', $kupon['mac_adi'])[1] ?? 'Deplasman'); ?></span>
                            </div>
                        </div>
                        <?php endif; ?>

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
                            <i class="fas fa-clock me-1"></i><?php echo relativeTime($kupon['created_at']); ?>
                        </small>
                    </div>
                    <div class="card-footer">
                        <div class="d-flex align-items-center gap-3 flex-wrap">
                            <button id="likeBtn"
                                    class="btn-like <?php echo $userLiked ? 'liked' : ''; ?>"
                                    data-kupon-id="<?php echo (int)$kupon['id']; ?>">
                                <i class="fas fa-heart me-2"></i>
                                <span id="likeCount"><?php echo $likeCount; ?></span> Beğeni
                            </button>
                            <?php if (!isLoggedIn()): ?>
                                <small class="text-muted"><a href="<?php echo SITE_URL; ?>/login.php" class="text-gold">Giriş yaparak</a> beğenebilirsiniz.</small>
                            <?php endif; ?>
                            <!-- Share buttons -->
                            <div class="d-flex gap-2 ms-auto flex-wrap">
                                <button class="btn-share twitter" data-share="twitter" title="X'te Paylaş">
                                    <i class="fab fa-x-twitter"></i> Paylaş
                                </button>
                                <button class="btn-share whatsapp" data-share="whatsapp" title="WhatsApp'ta Paylaş">
                                    <i class="fab fa-whatsapp"></i> Paylaş
                                </button>
                                <button class="btn-share" data-share="copy" title="Linki Kopyala">
                                    <i class="fas fa-link"></i> Kopyala
                                </button>
                            </div>
                        </div>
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
                            <form method="POST" novalidate>
                                <input type="hidden" name="csrf_token" value="<?php echo e(generateCsrfToken()); ?>">
                                <div class="mb-3">
                                    <textarea name="yorum" class="form-control" rows="3" placeholder="Analizinizi paylaşın..." maxlength="500"></textarea>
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
                            <div class="d-flex align-items-start gap-3">
                                <!-- Avatar -->
                                <div class="comment-avatar" style="background:<?php echo avatarColor($y['username']); ?>">
                                    <?php echo strtoupper(mb_substr(e($y['username']), 0, 1)); ?>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="comment-user">
                                            <?php echo e($y['username']); ?>
                                            <?php if ($y['role'] === 'vip'): ?>
                                                <span class="badge-vip ms-1">VIP</span>
                                            <?php elseif ($y['role'] === 'admin'): ?>
                                                <span class="badge-admin ms-1">ADMIN</span>
                                            <?php endif; ?>
                                        </span>
                                        <span class="comment-date" title="<?php echo e(date('d.m.Y H:i', strtotime($y['created_at']))); ?>">
                                            <i class="fas fa-clock me-1"></i><?php echo relativeTime($y['created_at']); ?>
                                        </span>
                                    </div>
                                    <div class="comment-text"><?php echo nl2br(e($y['yorum'])); ?></div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <div style="position:sticky;top:80px">
                    <div class="card-coupon visible p-4 mb-4">
                        <h6 class="text-gold mb-3"><i class="fas fa-info-circle me-2"></i>Kupon Özeti</h6>
                        <table class="table table-sm mb-0 table-dark-custom">
                            <tr><td class="text-muted">Maç</td><td class="fw-semibold"><?php echo e($kupon['mac_adi']); ?></td></tr>
                            <tr><td class="text-muted">Tarih</td><td><?php echo e(date('d.m.Y H:i', strtotime($kupon['mac_tarihi']))); ?></td></tr>
                            <tr><td class="text-muted">Tahmin</td><td><span class="badge-tahmin"><?php echo e($kupon['tahmin']); ?></span></td></tr>
                            <tr><td class="text-muted">Oran</td><td><span class="oran-box"><?php echo e(number_format((float)$kupon['oran'], 2)); ?></span></td></tr>
                            <tr><td class="text-muted">Sonuç</td><td><?php echo sonucBadge($kupon['sonuc']); ?></td></tr>
                            <tr><td class="text-muted">Beğeni</td><td><span id="sidebarLikeCount"><?php echo $likeCount; ?></span> <i class="fas fa-heart text-gold ms-1"></i></td></tr>
                        </table>
                    </div>

                    <a href="<?php echo SITE_URL; ?>/index.php" class="btn btn-outline-gold w-100 mb-3">
                        <i class="fas fa-arrow-left me-2"></i>Tüm Kuponlar
                    </a>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
