<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Premium Maç Analizleri';

// Pagination
$perPage = 9;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;

// Total coupons
$totalStmt = $pdo->query('SELECT COUNT(*) FROM kuponlar');
$total = (int)$totalStmt->fetchColumn();
$totalPages = (int)ceil($total / $perPage);

// Coupons with stats
$stmt = $pdo->prepare(
    'SELECT k.*,
            u.username AS admin_name,
            (SELECT COUNT(*) FROM begeniler WHERE kupon_id = k.id) AS begeni_sayisi,
            (SELECT COUNT(*) FROM yorumlar WHERE kupon_id = k.id) AS yorum_sayisi
     FROM kuponlar k
     JOIN users u ON u.id = k.admin_id
     ORDER BY k.created_at DESC
     LIMIT :limit OFFSET :offset'
);
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$kuponlar = $stmt->fetchAll();

// Stats for hero
$statsStmt = $pdo->query(
    'SELECT
        (SELECT COUNT(*) FROM kuponlar) AS total_kupon,
        (SELECT COUNT(*) FROM kuponlar WHERE sonuc="kazandi") AS kazanan,
        (SELECT COUNT(*) FROM users WHERE role != "admin") AS uyeler'
);
$stats = $statsStmt->fetch();

require_once __DIR__ . '/includes/header.php';

function sonucBadge(string $sonuc): string {
    return match ($sonuc) {
        'kazandi'  => '<span class="badge-kazandi"><i class="fas fa-check-circle me-1"></i>Kazandı</span>',
        'kaybetti' => '<span class="badge-kaybetti"><i class="fas fa-times-circle me-1"></i>Kaybetti</span>',
        default    => '<span class="badge-bekliyor"><i class="fas fa-clock me-1"></i>Bekliyor</span>',
    };
}
?>

<!-- Hero Section -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-7">
                <h1 class="display-5 mb-3">
                    <i class="fas fa-trophy me-3"></i>Premium Maç Analizleri
                </h1>
                <p class="mb-4">Uzman kadromuzun hazırladığı detaylı analizler ve kupon tahminleri ile kazanma şansınızı artırın.</p>
                <?php if (!isLoggedIn()): ?>
                <a href="<?php echo SITE_URL; ?>/register.php" class="btn btn-gold me-2 px-4">
                    <i class="fas fa-user-plus me-2"></i>Ücretsiz Üye Ol
                </a>
                <a href="<?php echo SITE_URL; ?>/login.php" class="btn btn-outline-gold px-4">
                    <i class="fas fa-sign-in-alt me-2"></i>Giriş Yap
                </a>
                <?php endif; ?>
            </div>
            <div class="col-lg-5 mt-4 mt-lg-0">
                <div class="row hero-stats g-3">
                    <div class="col-4">
                        <div class="stat-item">
                            <div class="stat-number"><?php echo e((string)$stats['total_kupon']); ?></div>
                            <div class="stat-label">Toplam Kupon</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="stat-item">
                            <div class="stat-number"><?php echo e((string)$stats['kazanan']); ?></div>
                            <div class="stat-label">Kazanan</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="stat-item">
                            <div class="stat-number"><?php echo e((string)$stats['uyeler']); ?></div>
                            <div class="stat-label">Üye</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Coupon Grid -->
<main class="flex-grow-1 py-5">
    <div class="container">
        <h2 class="section-title"><i class="fas fa-ticket-alt me-2"></i>Son Kuponlar</h2>

        <?php if (empty($kuponlar)): ?>
            <div class="text-center py-5 text-muted">
                <i class="fas fa-inbox fa-3x mb-3 text-gold opacity-50"></i>
                <p>Henüz kupon eklenmedi.</p>
            </div>
        <?php else: ?>
        <div class="row g-4">
            <?php foreach ($kuponlar as $k): ?>
            <div class="col-lg-4 col-md-6">
                <div class="card-coupon h-100 d-flex flex-column">
                    <div class="card-header d-flex justify-content-between align-items-start">
                        <div>
                            <div class="match-name"><?php echo e($k['mac_adi']); ?></div>
                            <div class="match-date mt-1">
                                <i class="fas fa-calendar-alt me-1"></i>
                                <?php echo e(date('d.m.Y H:i', strtotime($k['mac_tarihi']))); ?>
                            </div>
                        </div>
                        <?php echo sonucBadge($k['sonuc']); ?>
                    </div>
                    <div class="card-body flex-grow-1">
                        <p class="fw-semibold text-gold mb-2"><?php echo e($k['baslik']); ?></p>
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <span class="badge-tahmin"><i class="fas fa-crosshairs me-1"></i><?php echo e($k['tahmin']); ?></span>
                            <span class="oran-box"><?php echo e(number_format((float)$k['oran'], 2)); ?></span>
                        </div>
                        <p class="text-muted small mb-0" style="line-height:1.5">
                            <?php echo e(mb_substr($k['analiz'], 0, 120)) . (mb_strlen($k['analiz']) > 120 ? '...' : ''); ?>
                        </p>
                    </div>
                    <div class="card-footer d-flex justify-content-between align-items-center">
                        <div class="card-stats">
                            <span class="me-3"><i class="fas fa-thumbs-up me-1"></i><?php echo e((string)$k['begeni_sayisi']); ?></span>
                            <span><i class="fas fa-comment me-1"></i><?php echo e((string)$k['yorum_sayisi']); ?></span>
                        </div>
                        <a href="<?php echo SITE_URL; ?>/kupon-detay.php?id=<?php echo (int)$k['id']; ?>" class="btn btn-gold btn-sm px-3">
                            Detay <i class="fas fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <nav class="mt-5 d-flex justify-content-center">
            <ul class="pagination">
                <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                    <a class="page-link" href="?page=<?php echo $page - 1; ?>"><i class="fas fa-chevron-left"></i></a>
                </li>
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                    <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                </li>
                <?php endfor; ?>
                <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                    <a class="page-link" href="?page=<?php echo $page + 1; ?>"><i class="fas fa-chevron-right"></i></a>
                </li>
            </ul>
        </nav>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
