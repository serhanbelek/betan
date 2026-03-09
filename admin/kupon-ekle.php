<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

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

        if (empty($baslik) || empty($mac_adi) || empty($mac_tarihi) || empty($tahmin) || empty($analiz)) {
            $error = 'Tüm alanlar zorunludur.';
        } elseif ($oran <= 0) {
            $error = 'Geçerli bir oran girin.';
        } else {
            $ins = $pdo->prepare(
                'INSERT INTO kuponlar (baslik, mac_adi, mac_tarihi, tahmin, oran, analiz, sonuc, admin_id)
                 VALUES (:b, :m, :t, :th, :o, :a, "bekliyor", :ai)'
            );
            $ins->execute([
                ':b'  => $baslik,
                ':m'  => $mac_adi,
                ':t'  => $mac_tarihi,
                ':th' => $tahmin,
                ':o'  => $oran,
                ':a'  => $analiz,
                ':ai' => $_SESSION['user_id'],
            ]);
            $success = 'Kupon başarıyla eklendi.';
        }
    }
}

$pageTitle = 'Kupon Ekle';
require_once __DIR__ . '/admin_header.php';
?>

<h4 class="section-title mb-4"><i class="fas fa-plus-circle me-2"></i>Kupon Ekle</h4>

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
                <input type="text" name="baslik" class="form-control" placeholder="Örn: Şampiyonlar Ligi Büyük Maç" value="<?php echo e($_POST['baslik'] ?? ''); ?>" required>
            </div>
            <div class="col-md-8">
                <label class="form-label">Maç Adı</label>
                <input type="text" name="mac_adi" class="form-control" placeholder="Örn: Fenerbahçe vs Galatasaray" value="<?php echo e($_POST['mac_adi'] ?? ''); ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Maç Tarihi &amp; Saati</label>
                <input type="datetime-local" name="mac_tarihi" class="form-control" value="<?php echo e($_POST['mac_tarihi'] ?? ''); ?>" required>
            </div>
            <div class="col-md-8">
                <label class="form-label">Tahmin</label>
                <input type="text" name="tahmin" class="form-control" placeholder="Örn: Ev Sahibi Kazanır (1), Üst 2.5" value="<?php echo e($_POST['tahmin'] ?? ''); ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Oran</label>
                <input type="number" name="oran" class="form-control" placeholder="1.85" step="0.01" min="1" value="<?php echo e($_POST['oran'] ?? ''); ?>" required>
            </div>
            <div class="col-12">
                <label class="form-label">Analiz Metni</label>
                <textarea name="analiz" class="form-control" rows="5" placeholder="Detaylı analiz yazısı..." required><?php echo e($_POST['analiz'] ?? ''); ?></textarea>
            </div>
            <div class="col-12 d-flex gap-2">
                <button type="submit" class="btn btn-gold px-4"><i class="fas fa-save me-2"></i>Kaydet</button>
                <a href="<?php echo SITE_URL; ?>/admin/index.php" class="btn btn-outline-gold">İptal</a>
            </div>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/admin_footer.php'; ?>
