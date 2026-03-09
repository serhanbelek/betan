<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#FFD700">
    <title><?php echo isset($pageTitle) ? e($pageTitle) . ' | ' . SITE_NAME : SITE_NAME; ?></title>
    <!-- Favicon -->
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🏆</text></svg>">
    <!-- Open Graph -->
    <meta property="og:type"        content="website">
    <meta property="og:site_name"   content="<?php echo SITE_NAME; ?>">
    <meta property="og:title"       content="<?php echo isset($pageTitle) ? e($pageTitle) . ' | ' . SITE_NAME : SITE_NAME; ?>">
    <meta property="og:description" content="Premium maç analizleri ve kupon tahminleri. Uzman kadromuzun hazırladığı detaylı analizlerle kazanma şansınızı artırın.">
    <meta property="og:url"         content="<?php echo SITE_URL; ?>">
    <meta property="og:image"       content="<?php echo SITE_URL; ?>/assets/og-image.png">
    <meta name="description"        content="Premium maç analizleri ve kupon tahminleri. Uzman kadromuzun hazırladığı detaylı analizlerle kazanma şansınızı artırın.">
    <!-- Fonts & Libraries -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="<?php echo SITE_URL; ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-nav sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?php echo SITE_URL; ?>/index.php">
            <i class="fas fa-trophy text-gold me-2"></i><?php echo SITE_NAME; ?>
        </a>
        <button class="navbar-toggler border-gold" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navMenu">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo SITE_URL; ?>/index.php"><i class="fas fa-home me-1"></i>Ana Sayfa</a>
                </li>
                <li class="nav-item">
                    <?php
                    // Pending coupon count for badge
                    $pendingCount = 0;
                    if (isset($pdo)) {
                        try {
                            $pendingCount = (int)$pdo->query('SELECT COUNT(*) FROM kuponlar WHERE sonuc="bekliyor"')->fetchColumn();
                        } catch (Exception $e) { $pendingCount = 0; }
                    }
                    ?>
                    <a class="nav-link" href="<?php echo SITE_URL; ?>/index.php">
                        <i class="fas fa-ticket-alt me-1"></i>Kuponlar
                        <?php if ($pendingCount > 0): ?>
                            <span class="badge rounded-pill ms-1" style="background:var(--primary);color:#000;font-size:.6rem;padding:2px 6px;"><?php echo $pendingCount; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <?php if (isLoggedIn()): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/profil.php">
                            <i class="fas fa-user-circle me-1"></i><?php echo e($_SESSION['username']); ?>
                            <?php if ($_SESSION['role'] === 'vip'): ?>
                                <span class="badge-vip ms-1">VIP</span>
                            <?php elseif ($_SESSION['role'] === 'admin'): ?>
                                <span class="badge-admin ms-1">ADMIN</span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <?php if (isAdmin()): ?>
                    <li class="nav-item">
                        <a class="nav-link text-gold fw-semibold" href="<?php echo SITE_URL; ?>/admin/index.php">
                            <i class="fas fa-cog me-1"></i>Admin Panel
                        </a>
                    </li>
                    <?php endif; ?>
                    <li class="nav-item">
                        <a class="btn btn-outline-gold btn-sm px-3" href="<?php echo SITE_URL; ?>/logout.php">
                            <i class="fas fa-sign-out-alt me-1"></i>Çıkış
                        </a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/login.php"><i class="fas fa-sign-in-alt me-1"></i>Giriş</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-gold btn-sm px-3" href="<?php echo SITE_URL; ?>/register.php">
                            <i class="fas fa-user-plus me-1"></i>Kayıt Ol
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
