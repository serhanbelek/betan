<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . SITE_URL . '/admin/index.php');
    exit;
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    header('Location: ' . SITE_URL . '/admin/index.php?err=csrf');
    exit;
}

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    header('Location: ' . SITE_URL . '/admin/index.php');
    exit;
}

// Verify coupon exists
$stmt = $pdo->prepare('SELECT id FROM kuponlar WHERE id=:id');
$stmt->execute([':id' => $id]);
if (!$stmt->fetch()) {
    header('Location: ' . SITE_URL . '/admin/index.php');
    exit;
}

$pdo->prepare('DELETE FROM kuponlar WHERE id=:id')->execute([':id' => $id]);

header('Location: ' . SITE_URL . '/admin/index.php?deleted=1');
exit;
