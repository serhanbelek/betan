<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? e($pageTitle) . ' | Admin | ' . SITE_NAME : 'Admin | ' . SITE_NAME; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="<?php echo SITE_URL; ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-nav sticky-top">
    <div class="container-fluid px-4">
        <a class="navbar-brand fw-bold" href="<?php echo SITE_URL; ?>/admin/index.php">
            <i class="fas fa-cog text-gold me-2"></i><?php echo SITE_NAME; ?> <span class="badge-admin ms-1">ADMIN</span>
        </a>
        <div class="ms-auto d-flex align-items-center gap-3">
            <a href="<?php echo SITE_URL; ?>/index.php" class="btn btn-outline-gold btn-sm">
                <i class="fas fa-home me-1"></i>Siteye Dön
            </a>
            <a href="<?php echo SITE_URL; ?>/logout.php" class="btn btn-sm" style="background:rgba(255,68,68,.15);color:#ff8888;border:1px solid #ff4444;">
                <i class="fas fa-sign-out-alt me-1"></i>Çıkış
            </a>
        </div>
    </div>
</nav>
<div class="d-flex">
    <!-- Sidebar -->
    <div class="admin-sidebar" style="width:230px;min-width:230px;">
        <nav class="nav flex-column pt-3">
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : ''; ?>" href="<?php echo SITE_URL; ?>/admin/index.php">
                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
            </a>
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'kupon-ekle.php' ? 'active' : ''; ?>" href="<?php echo SITE_URL; ?>/admin/kupon-ekle.php">
                <i class="fas fa-plus-circle me-2"></i>Kupon Ekle
            </a>
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'sonuc-guncelle.php' ? 'active' : ''; ?>" href="<?php echo SITE_URL; ?>/admin/sonuc-guncelle.php">
                <i class="fas fa-check-double me-2"></i>Sonuç Güncelle
            </a>
            <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) === 'uyeler.php' ? 'active' : ''; ?>" href="<?php echo SITE_URL; ?>/admin/uyeler.php">
                <i class="fas fa-users me-2"></i>Üyeler
            </a>
        </nav>
    </div>
    <!-- Main -->
    <div class="flex-grow-1 p-4">
