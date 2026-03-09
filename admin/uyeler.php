<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

$error   = '';
$success = '';

// Handle role change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Geçersiz güvenlik token.';
    } elseif ($_POST['action'] === 'role_change') {
        $uid  = (int)($_POST['user_id'] ?? 0);
        $role = in_array($_POST['role'] ?? '', ['user', 'vip', 'admin'], true) ? $_POST['role'] : 'user';
        if ($uid > 0 && $uid !== (int)$_SESSION['user_id']) {
            $pdo->prepare('UPDATE users SET role=:r WHERE id=:id')
                ->execute([':r' => $role, ':id' => $uid]);
            $success = 'Kullanıcı rolü güncellendi.';
        } else {
            $error = 'Kendi rolünüzü değiştiremezsiniz.';
        }
    } elseif ($_POST['action'] === 'delete_user') {
        $uid = (int)($_POST['user_id'] ?? 0);
        if ($uid > 0 && $uid !== (int)$_SESSION['user_id']) {
            $pdo->prepare('DELETE FROM users WHERE id=:id AND role != "admin"')
                ->execute([':id' => $uid]);
            $success = 'Kullanıcı silindi.';
        } else {
            $error = 'Bu işlemi gerçekleştiremezsiniz.';
        }
    }
}

// Fetch users
$search = trim($_GET['q'] ?? '');
if ($search !== '') {
    $usersStmt = $pdo->prepare('SELECT * FROM users WHERE username LIKE :s OR email LIKE :s ORDER BY created_at DESC');
    $usersStmt->execute([':s' => '%' . $search . '%']);
} else {
    $usersStmt = $pdo->query('SELECT * FROM users ORDER BY created_at DESC');
}
$users = $usersStmt->fetchAll();

$pageTitle = 'Üye Yönetimi';
require_once __DIR__ . '/admin_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <h4 class="section-title mb-0"><i class="fas fa-users me-2"></i>Üye Yönetimi</h4>
    <div class="d-flex gap-2">
        <!-- Client-side search (JS-powered) -->
        <input type="text" id="adminUserSearch" class="form-control form-control-sm" placeholder="Kullanıcı adı / e-posta ara..." style="width:250px">
        <!-- Server-side search fallback -->
        <form method="GET" class="d-flex gap-2">
            <button type="submit" class="btn btn-gold btn-sm" style="display:none"></button>
        </form>
        <?php if ($search): ?><a href="<?php echo SITE_URL; ?>/admin/uyeler.php" class="btn btn-outline-gold btn-sm">Temizle</a><?php endif; ?>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert-danger-dark mb-4 alert-auto-dismiss"><i class="fas fa-exclamation-triangle me-2"></i><?php echo e($error); ?></div>
<?php endif; ?>
<?php if ($success): ?>
    <div class="alert-success-dark mb-4 alert-auto-dismiss"><i class="fas fa-check-circle me-2"></i><?php echo e($success); ?></div>
<?php endif; ?>

<div class="card-coupon">
    <div class="table-responsive">
        <table class="table table-dark-custom mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Kullanıcı</th>
                    <th>E-posta</th>
                    <th>Rol</th>
                    <th>Kayıt Tarihi</th>
                    <th>Rol Değiştir</th>
                    <th>İşlem</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Kullanıcı bulunamadı.</td></tr>
                <?php endif; ?>
                <?php foreach ($users as $u): ?>
                <tr data-user="<?php echo e(strtolower($u['username'] . ' ' . $u['email'])); ?>">
                    <td class="text-muted"><?php echo (int)$u['id']; ?></td>
                    <td class="fw-semibold">
                        <?php echo e($u['username']); ?>
                        <?php if ((int)$u['id'] === (int)$_SESSION['user_id']): ?>
                            <span class="text-muted small">(siz)</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-muted small"><?php echo e($u['email']); ?></td>
                    <td class="role-badge-cell">
                        <?php
                        echo match ($u['role']) {
                            'admin' => '<span class="badge-admin">ADMIN</span>',
                            'vip'   => '<span class="badge-vip">VIP</span>',
                            default => '<span style="background:rgba(255,255,255,.08);color:#bbb;border:1px solid #444;font-size:.7rem;padding:2px 8px;border-radius:4px">NORMAL</span>',
                        };
                        ?>
                    </td>
                    <td class="text-muted small"><?php echo e(date('d.m.Y', strtotime($u['created_at']))); ?></td>
                    <td>
                        <?php if ((int)$u['id'] !== (int)$_SESSION['user_id']): ?>
                        <form class="ajax-role-form d-flex gap-1 align-items-center">
                            <input type="hidden" name="csrf_token" value="<?php echo e(generateCsrfToken()); ?>">
                            <input type="hidden" name="action" value="role_change">
                            <input type="hidden" name="user_id" value="<?php echo (int)$u['id']; ?>">
                            <select name="role" class="form-select form-select-sm" style="width:100px">
                                <option value="user"  <?php echo $u['role'] === 'user'  ? 'selected' : ''; ?>>Normal</option>
                                <option value="vip"   <?php echo $u['role'] === 'vip'   ? 'selected' : ''; ?>>VIP</option>
                                <option value="admin" <?php echo $u['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                            </select>
                            <button type="submit" class="btn btn-outline-gold btn-sm"><i class="fas fa-save"></i></button>
                        </form>
                        <?php else: ?>
                            <span class="text-muted small">-</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ((int)$u['id'] !== (int)$_SESSION['user_id'] && $u['role'] !== 'admin'): ?>
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo e(generateCsrfToken()); ?>">
                            <input type="hidden" name="action" value="delete_user">
                            <input type="hidden" name="user_id" value="<?php echo (int)$u['id']; ?>">
                            <button type="submit" class="btn btn-sm" data-confirm="Bu kullanıcıyı silmek istediğinizden emin misiniz?" style="background:rgba(255,68,68,.1);color:#ff8888;border:1px solid #ff4444">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                        <?php else: ?>
                            <span class="text-muted small">-</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/admin_footer.php'; ?>
