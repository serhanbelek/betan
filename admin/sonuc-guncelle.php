<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: ' . SITE_URL . '/admin/index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM kuponlar WHERE id=:id');
$stmt->execute([':id' => $id]);
$kupon = $stmt->fetch();
if (!$kupon) {
    header('Location: ' . SITE_URL . '/admin/index.php');
    exit;
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Geçersiz güvenlik token.';
    } else {
        $sonuc = in_array($_POST['sonuc'] ?? '', ['bekliyor', 'kazandi', 'kaybetti'], true) ? $_POST['sonuc'] : 'bekliyor';
        $pdo->prepare('UPDATE kuponlar SET sonuc=:s WHERE id=:id')
            ->execute([':s' => $sonuc, ':id' => $id]);
        $kupon['sonuc'] = $sonuc;
        $success = 'Sonuç güncellendi.';
    }
}

$pageTitle = 'Sonuç Güncelle';
require_once __DIR__ . '/admin_header.php';
?>

<h4 class="section-title mb-4"><i class="fas fa-check-double me-2"></i>Sonuç Güncelle</h4>

<?php if ($error): ?>
    <div class="alert-danger-dark mb-4 alert-auto-dismiss"><i class="fas fa-exclamation-triangle me-2"></i><?php echo e($error); ?></div>
<?php endif; ?>
<?php if ($success): ?>
    <div class="alert-success-dark mb-4 alert-auto-dismiss"><i class="fas fa-check-circle me-2"></i><?php echo e($success); ?></div>
<?php endif; ?>

<div class="form-card" style="max-width:500px">
    <div class="mb-4">
        <p class="text-muted small mb-1">Maç</p>
        <p class="fw-bold text-gold fs-5 mb-0"><?php echo e($kupon['mac_adi']); ?></p>
        <p class="text-muted small"><?php echo e(date('d.m.Y H:i', strtotime($kupon['mac_tarihi']))); ?></p>
    </div>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo e(generateCsrfToken()); ?>">
        <div class="mb-4">
            <label class="form-label">Sonuç Seçin</label>
            <select name="sonuc" class="form-select form-select-lg">
                <option value="bekliyor" <?php echo $kupon['sonuc'] === 'bekliyor' ? 'selected' : ''; ?>>⏳ Bekliyor</option>
                <option value="kazandi"  <?php echo $kupon['sonuc'] === 'kazandi'  ? 'selected' : ''; ?>>✅ Kazandı</option>
                <option value="kaybetti" <?php echo $kupon['sonuc'] === 'kaybetti' ? 'selected' : ''; ?>>❌ Kaybetti</option>
            </select>
        </div>
        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-gold px-4"><i class="fas fa-save me-2"></i>Güncelle</button>
            <a href="<?php echo SITE_URL; ?>/admin/index.php" class="btn btn-outline-gold">İptal</a>
        </div>
    </form>
</div>

<!-- Quick links for other coupons pending -->
<?php
$pendingStmt = $pdo->query('SELECT id, mac_adi, mac_tarihi FROM kuponlar WHERE sonuc="bekliyor" ORDER BY mac_tarihi ASC LIMIT 10');
$pending = $pendingStmt->fetchAll();
if (!empty($pending)):
?>
<div class="mt-5">
    <h5 class="section-title"><i class="fas fa-clock me-2"></i>Bekleyen Diğer Kuponlar</h5>
    <div class="card-coupon">
        <div class="table-responsive">
            <table class="table table-dark-custom mb-0">
                <thead><tr><th>Maç</th><th>Tarih</th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($pending as $p): if ((int)$p['id'] === $id) continue; ?>
                    <tr>
                        <td><?php echo e($p['mac_adi']); ?></td>
                        <td><?php echo e(date('d.m.Y H:i', strtotime($p['mac_tarihi']))); ?></td>
                        <td><a href="<?php echo SITE_URL; ?>/admin/sonuc-guncelle.php?id=<?php echo (int)$p['id']; ?>" class="btn btn-outline-gold btn-sm">Güncelle</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/admin_footer.php'; ?>
