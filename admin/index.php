<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

$statsStmt = $pdo->query(
    'SELECT
        (SELECT COUNT(*) FROM kuponlar) AS total_kupon,
        (SELECT COUNT(*) FROM kuponlar WHERE sonuc="bekliyor") AS bekleyen,
        (SELECT COUNT(*) FROM kuponlar WHERE sonuc="kazandi") AS kazanan,
        (SELECT COUNT(*) FROM kuponlar WHERE sonuc="kaybetti") AS kaybeden,
        (SELECT COUNT(*) FROM users) AS total_uye,
        (SELECT COUNT(*) FROM users WHERE role="vip") AS vip_uye,
        (SELECT COUNT(*) FROM yorumlar) AS total_yorum,
        (SELECT COUNT(*) FROM begeniler) AS total_begeni'
);
$stats = $statsStmt->fetch();

// Latest coupons
$latestStmt = $pdo->query(
    'SELECT k.*, u.username FROM kuponlar k JOIN users u ON u.id=k.admin_id ORDER BY k.created_at DESC LIMIT 8'
);
$latest = $latestStmt->fetchAll();

$pageTitle = 'Dashboard';
require_once __DIR__ . '/admin_header.php';
?>

<h4 class="section-title mb-4"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</h4>

<!-- Quick actions -->
<div class="d-flex gap-2 mb-4 flex-wrap">
    <a href="<?php echo SITE_URL; ?>/admin/kupon-ekle.php" class="btn btn-gold btn-sm">
        <i class="fas fa-plus me-1"></i>Kupon Ekle
    </a>
    <a href="<?php echo SITE_URL; ?>/admin/sonuc-guncelle.php" class="btn btn-outline-gold btn-sm">
        <i class="fas fa-check-double me-1"></i>Sonuç Güncelle
    </a>
    <a href="<?php echo SITE_URL; ?>/admin/uyeler.php" class="btn btn-outline-gold btn-sm">
        <i class="fas fa-users me-1"></i>Üye Yönet
    </a>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-ticket-alt"></i></div>
            <div class="stat-value"><?php echo e((string)$stats['total_kupon']); ?></div>
            <div class="stat-label">Toplam Kupon</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-clock" style="color:#FFA500"></i></div>
            <div class="stat-value" style="color:#FFA500"><?php echo e((string)$stats['bekleyen']); ?></div>
            <div class="stat-label">Bekleyen Kupon</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-check-circle" style="color:#00c851"></i></div>
            <div class="stat-value" style="color:#00c851"><?php echo e((string)$stats['kazanan']); ?></div>
            <div class="stat-label">Kazanan Kupon</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-users"></i></div>
            <div class="stat-value"><?php echo e((string)$stats['total_uye']); ?></div>
            <div class="stat-label">Toplam Üye</div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-4">
        <div class="stat-card">
            <div class="stat-icon" style="font-size:1.8rem"><i class="fas fa-crown"></i></div>
            <div class="stat-value" style="font-size:1.8rem"><?php echo e((string)$stats['vip_uye']); ?></div>
            <div class="stat-label">VIP Üye</div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="stat-card">
            <div class="stat-icon" style="font-size:1.8rem"><i class="fas fa-comments"></i></div>
            <div class="stat-value" style="font-size:1.8rem"><?php echo e((string)$stats['total_yorum']); ?></div>
            <div class="stat-label">Toplam Yorum</div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="stat-card">
            <div class="stat-icon" style="font-size:1.8rem"><i class="fas fa-thumbs-up"></i></div>
            <div class="stat-value" style="font-size:1.8rem"><?php echo e((string)$stats['total_begeni']); ?></div>
            <div class="stat-label">Toplam Beğeni</div>
        </div>
    </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="section-title mb-0"><i class="fas fa-list me-2"></i>Son Kuponlar</h5>
    <a href="<?php echo SITE_URL; ?>/admin/kupon-ekle.php" class="btn btn-gold btn-sm">
        <i class="fas fa-plus me-1"></i>Yeni Kupon
    </a>
</div>

<div class="card-coupon">
    <div class="table-responsive">
        <table class="table table-dark-custom mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Maç</th>
                    <th>Tahmin</th>
                    <th>Oran</th>
                    <th>Tarih</th>
                    <th>Sonuç</th>
                    <th>İşlemler</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($latest)): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">Kupon bulunamadı.</td></tr>
                <?php endif; ?>
                <?php foreach ($latest as $k): ?>
                <tr>
                    <td class="text-muted"><?php echo (int)$k['id']; ?></td>
                    <td class="fw-semibold"><?php echo e($k['mac_adi']); ?></td>
                    <td><span class="badge-tahmin"><?php echo e($k['tahmin']); ?></span></td>
                    <td><span class="oran-box small"><?php echo e(number_format((float)$k['oran'], 2)); ?></span></td>
                    <td><?php echo e(date('d.m.Y H:i', strtotime($k['mac_tarihi']))); ?></td>
                    <td>
                        <?php
                        echo match ($k['sonuc']) {
                            'kazandi'  => '<span class="badge-kazandi" style="font-size:.72rem">✅ Kazandı</span>',
                            'kaybetti' => '<span class="badge-kaybetti" style="font-size:.72rem">❌ Kaybetti</span>',
                            default    => '<span class="badge-bekliyor" style="font-size:.72rem">⏳ Bekliyor</span>',
                        };
                        ?>
                    </td>
                    <td>
                        <div class="d-flex gap-1 flex-wrap">
                            <a href="<?php echo SITE_URL; ?>/admin/kupon-duzenle.php?id=<?php echo (int)$k['id']; ?>" class="btn btn-outline-gold btn-sm" title="Düzenle"><i class="fas fa-edit"></i></a>
                            <a href="<?php echo SITE_URL; ?>/admin/sonuc-guncelle.php?id=<?php echo (int)$k['id']; ?>" class="btn btn-sm" style="background:rgba(0,200,81,.1);color:#00c851;border:1px solid #00c851" title="Sonuç"><i class="fas fa-check-double"></i></a>
                            <form method="POST" action="<?php echo SITE_URL; ?>/admin/kupon-sil.php" style="display:inline">
                                <input type="hidden" name="csrf_token" value="<?php echo e(generateCsrfToken()); ?>">
                                <input type="hidden" name="id" value="<?php echo (int)$k['id']; ?>">
                                <button type="submit" class="btn btn-sm" data-confirm="Bu kuponu silmek istiyor musunuz?" style="background:rgba(255,68,68,.1);color:#ff8888;border:1px solid #ff4444" title="Sil"><i class="fas fa-trash"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/admin_footer.php'; ?>
