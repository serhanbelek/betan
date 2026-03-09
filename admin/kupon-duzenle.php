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
        $baslik     = trim($_POST['baslik'] ?? '');
        $mac_adi    = trim($_POST['mac_adi'] ?? '');
        $mac_tarihi = trim($_POST['mac_tarihi'] ?? '');
        $tahmin     = trim($_POST['tahmin'] ?? '');
        $oran       = (float)str_replace(',', '.', $_POST['oran'] ?? '');
        $analiz     = trim($_POST['analiz'] ?? '');
        $sonuc      = in_array($_POST['sonuc'] ?? '', ['bekliyor', 'kazandi', 'kaybetti'], true) ? $_POST['sonuc'] : 'bekliyor';

        if (empty($baslik) || empty($mac_adi) || empty($mac_tarihi) || empty($tahmin) || empty($analiz)) {
            $error = 'Tüm alanlar zorunludur.';
        } elseif ($oran <= 0) {
            $error = 'Geçerli bir oran girin.';
        } else {
            $upd = $pdo->prepare(
                'UPDATE kuponlar SET baslik=:b, mac_adi=:m, mac_tarihi=:t, tahmin=:th, oran=:o, analiz=:a, sonuc=:s WHERE id=:id'
            );
            $upd->execute([
                ':b'  => $baslik,
                ':m'  => $mac_adi,
                ':t'  => $mac_tarihi,
                ':th' => $tahmin,
                ':o'  => $oran,
                ':a'  => $analiz,
                ':s'  => $sonuc,
                ':id' => $id,
            ]);
            // Refresh data
            $stmt->execute([':id' => $id]);
            $kupon = $stmt->fetch();
            $success = 'Kupon başarıyla güncellendi.';
        }
    }
}

$pageTitle = 'Kupon Düzenle';
require_once __DIR__ . '/admin_header.php';
?>

<h4 class="section-title mb-4"><i class="fas fa-edit me-2"></i>Kupon Düzenle <span class="text-muted fs-6 fw-normal">#<?php echo (int)$kupon['id']; ?></span></h4>

<?php if ($error): ?>
    <div class="alert-danger-dark mb-4 alert-auto-dismiss"><i class="fas fa-exclamation-triangle me-2"></i><?php echo e($error); ?></div>
<?php endif; ?>
<?php if ($success): ?>
    <div class="alert-success-dark mb-4 alert-auto-dismiss"><i class="fas fa-check-circle me-2"></i><?php echo e($success); ?></div>
<?php endif; ?>

<div class="form-card" style="max-width:700px">
    <form method="POST" novalidate>
        <input type="hidden" name="csrf_token" value="<?php echo e(generateCsrfToken()); ?>">

        <div class="row g-3">
            <div class="col-12">
                <label class="form-label">Kupon Başlığı</label>
                <input type="text" name="baslik" class="form-control" value="<?php echo e($kupon['baslik']); ?>" required>
            </div>
            <div class="col-md-8">
                <label class="form-label">Maç Adı</label>
                <input type="text" name="mac_adi" class="form-control" value="<?php echo e($kupon['mac_adi']); ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Maç Tarihi &amp; Saati</label>
                <input type="datetime-local" name="mac_tarihi" class="form-control"
                       value="<?php echo e(date('Y-m-d\TH:i', strtotime($kupon['mac_tarihi']))); ?>" required>
            </div>
            <div class="col-md-8">
                <label class="form-label">Tahmin</label>
                <input type="text" name="tahmin" class="form-control" value="<?php echo e($kupon['tahmin']); ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Oran</label>
                <input type="number" name="oran" class="form-control" step="0.01" min="1" value="<?php echo e((string)$kupon['oran']); ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Sonuç</label>
                <select name="sonuc" class="form-select">
                    <option value="bekliyor" <?php echo $kupon['sonuc'] === 'bekliyor' ? 'selected' : ''; ?>>⏳ Bekliyor</option>
                    <option value="kazandi"  <?php echo $kupon['sonuc'] === 'kazandi'  ? 'selected' : ''; ?>>✅ Kazandı</option>
                    <option value="kaybetti" <?php echo $kupon['sonuc'] === 'kaybetti' ? 'selected' : ''; ?>>❌ Kaybetti</option>
                </select>
            </div>
            <div class="col-12">
                <label class="form-label">Analiz Metni</label>
                <textarea name="analiz" class="form-control" rows="5" required><?php echo e($kupon['analiz']); ?></textarea>
            </div>
            <div class="col-12 d-flex gap-2">
                <button type="submit" class="btn btn-gold px-4"><i class="fas fa-save me-2"></i>Güncelle</button>
                <a href="<?php echo SITE_URL; ?>/admin/index.php" class="btn btn-outline-gold">İptal</a>
            </div>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/admin_footer.php'; ?>
