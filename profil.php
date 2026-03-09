<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

requireLogin();

$userId = (int)$_SESSION['user_id'];
$stmt = $pdo->prepare('SELECT * FROM users WHERE id=:id');
$stmt->execute([':id' => $userId]);
$user = $stmt->fetch();

// Coupon count for user is not applicable (users don't post), show liked coupons
$likedStmt = $pdo->prepare(
    'SELECT k.id, k.mac_adi, k.tahmin, k.oran, k.sonuc, k.mac_tarihi FROM begeniler b
     JOIN kuponlar k ON k.id=b.kupon_id
     WHERE b.user_id=:u ORDER BY b.created_at DESC LIMIT 5'
);
$likedStmt->execute([':u' => $userId]);
$liked = $likedStmt->fetchAll();

$pageTitle = 'Profilim';
require_once __DIR__ . '/includes/header.php';
?>

<main class="flex-grow-1 py-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card-coupon p-4 text-center">
                    <div class="profile-avatar mx-auto mb-3">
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
                            <span class="badge" style="background:rgba(255,255,255,.1);color:#ccc;border:1px solid #444;font-size:.75rem;padding:4px 10px;border-radius:20px;">NORMAL ÜYE</span>
                        <?php endif; ?>
                    </div>
                    <p class="text-muted small">
                        <i class="fas fa-calendar-check me-1"></i>
                        Üyelik: <?php echo e(date('d.m.Y', strtotime($user['created_at']))); ?>
                    </p>
                    <?php if ($user['role'] === 'user'): ?>
                    <div class="alert-danger-dark mt-3 text-start" style="font-size:.85rem;">
                        <i class="fas fa-crown me-1 text-gold"></i>
                        VIP üyelik ile yorum yapabilirsiniz. Admin ile iletişime geçin.
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-8">
                <h5 class="section-title"><i class="fas fa-heart me-2"></i>Beğendiklerim</h5>
                <?php if (empty($liked)): ?>
                    <p class="text-muted">Henüz hiçbir kuponu beğenmediniz.</p>
                <?php else: ?>
                    <div class="card-coupon">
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
