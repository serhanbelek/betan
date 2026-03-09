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

// Sidebar: last 5 winning coupons
$winnersStmt = $pdo->query(
    'SELECT k.id, k.mac_adi, k.tahmin, k.oran FROM kuponlar k
     WHERE k.sonuc = "kazandi" ORDER BY k.created_at DESC LIMIT 5'
);
$winners = $winnersStmt->fetchAll();

// Sidebar: success rate
$successRate = ($stats['total_kupon'] > 0)
    ? round(($stats['kazanan'] / $stats['total_kupon']) * 100)
    : 0;

// Pending coupons for sidebar
$pendingCount = (int)$pdo->query('SELECT COUNT(*) FROM kuponlar WHERE sonuc="bekliyor"')->fetchColumn();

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
            <div class="col-lg-6">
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
            <!-- Floating football SVG -->
            <div class="col-lg-2 text-center d-none d-lg-block">
                <svg class="hero-ball" width="100" height="100" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="50" cy="50" r="48" fill="#1a1a1a" stroke="#FFD700" stroke-width="2"/>
                    <polygon points="50,20 61,35 56,50 44,50 39,35" fill="#FFD700" opacity=".8"/>
                    <polygon points="50,80 61,65 56,50 44,50 39,65" fill="#FFD700" opacity=".5"/>
                    <polygon points="20,38 35,35 39,50 28,58 15,52" fill="#FFD700" opacity=".6"/>
                    <polygon points="80,38 65,35 61,50 72,58 85,52" fill="#FFD700" opacity=".6"/>
                    <polygon points="26,68 35,65 44,50 28,58 20,68" fill="#FFD700" opacity=".4"/>
                    <polygon points="74,68 65,65 56,50 72,58 80,68" fill="#FFD700" opacity=".4"/>
                </svg>
            </div>
            <div class="col-lg-4 mt-4 mt-lg-0">
                <div class="row hero-stats g-3">
                    <div class="col-4">
                        <div class="stat-item">
                            <div class="stat-number" data-target="<?php echo (int)$stats['total_kupon']; ?>"><?php echo e((string)$stats['total_kupon']); ?></div>
                            <div class="stat-label">Toplam Kupon</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="stat-item">
                            <div class="stat-number" data-target="<?php echo (int)$stats['kazanan']; ?>"><?php echo e((string)$stats['kazanan']); ?></div>
                            <div class="stat-label">Kazanan</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="stat-item">
                            <div class="stat-number" data-target="<?php echo (int)$stats['uyeler']; ?>"><?php echo e((string)$stats['uyeler']); ?></div>
                            <div class="stat-label">Üye</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Main Content + Sidebar -->
<main class="flex-grow-1 py-5">
    <div class="container">
        <div class="row g-4">
            <!-- Coupon List (col-lg-8) -->
            <div class="col-lg-8">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <h2 class="section-title mb-0"><i class="fas fa-ticket-alt me-2"></i>Son Kuponlar</h2>
                </div>

                <!-- Filter/Search Bar -->
                <div class="filter-bar">
                    <div class="flex-grow-1">
                        <div class="input-group">
                            <span class="input-group-text" style="background:#1a1a1a;border-color:var(--border-dark);color:var(--text-muted)"><i class="fas fa-search"></i></span>
                            <input type="text" id="couponSearch" class="form-control" placeholder="Maç adına göre ara..." style="border-left:0">
                        </div>
                    </div>
                    <div>
                        <select id="couponFilter" class="form-select" style="min-width:140px">
                            <option value="">Tüm Sonuçlar</option>
                            <option value="bekliyor">⏳ Bekliyor</option>
                            <option value="kazandi">✅ Kazandı</option>
                            <option value="kaybetti">❌ Kaybetti</option>
                        </select>
                    </div>
                </div>

                <?php if (empty($kuponlar)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="fas fa-inbox fa-3x mb-3 text-gold opacity-50"></i>
                        <p>Henüz kupon eklenmedi.</p>
                    </div>
                <?php else: ?>
                <div class="row g-4" id="couponGrid">
                    <?php foreach ($kuponlar as $idx => $k): ?>
                    <div class="col-md-6 coupon-filter-item animate-card"
                         data-index="<?php echo $idx; ?>"
                         data-mac="<?php echo e(strtolower($k['mac_adi'])); ?>"
                         data-sonuc="<?php echo e($k['sonuc']); ?>">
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

            <!-- Sticky Sidebar (col-lg-4) -->
            <div class="col-lg-4">
                <div style="position: sticky; top: 80px;">

                    <!-- Son Kazananlar -->
                    <div class="widget-card">
                        <div class="widget-title"><i class="fas fa-trophy"></i> Son Kazananlar</div>
                        <?php if (empty($winners)): ?>
                            <p class="text-muted small">Henüz kazanan kupon yok.</p>
                        <?php else: ?>
                            <?php foreach ($winners as $w): ?>
                            <div class="winner-item">
                                <i class="fas fa-check-circle text-success flex-shrink-0"></i>
                                <div class="match"><?php echo e($w['mac_adi']); ?></div>
                                <div class="result"><?php echo e($w['tahmin']); ?></div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <!-- Site İstatistikleri -->
                    <div class="widget-card">
                        <div class="widget-title"><i class="fas fa-chart-bar"></i> Site İstatistikleri</div>
                        <div class="row g-2 text-center">
                            <div class="col-4">
                                <div style="font-size:1.4rem;font-weight:700;color:var(--primary)"><?php echo (int)$stats['total_kupon']; ?></div>
                                <div style="font-size:.72rem;color:var(--text-muted)">Kupon</div>
                            </div>
                            <div class="col-4">
                                <div style="font-size:1.4rem;font-weight:700;color:var(--success)"><?php echo (int)$stats['kazanan']; ?></div>
                                <div style="font-size:.72rem;color:var(--text-muted)">Kazanan</div>
                            </div>
                            <div class="col-4">
                                <div style="font-size:1.4rem;font-weight:700;color:var(--info)"><?php echo (int)$stats['uyeler']; ?></div>
                                <div style="font-size:.72rem;color:var(--text-muted)">Üye</div>
                            </div>
                        </div>
                        <div class="mt-3">
                            <div class="d-flex justify-content-between mb-1" style="font-size:.8rem">
                                <span class="text-muted">Başarı Oranı</span>
                                <span class="text-gold fw-semibold"><?php echo $successRate; ?>%</span>
                            </div>
                            <div class="progress-gold">
                                <div class="progress-fill" style="width:<?php echo $successRate; ?>%"></div>
                            </div>
                        </div>
                    </div>

                    <!-- VIP widget (sadece normal kullanıcılara) -->
                    <?php if (!isLoggedIn() || (isLoggedIn() && $_SESSION['role'] === 'user')): ?>
                    <div class="vip-widget">
                        <div class="text-center mb-2">
                            <span class="badge-vip" style="font-size:.8rem;padding:5px 14px">👑 VIP ÜYELİK</span>
                        </div>
                        <h6 class="text-gold text-center fw-bold mb-2">Premium Avantajlar</h6>
                        <ul class="list-unstyled mb-3" style="font-size:.85rem;color:var(--text-muted)">
                            <li class="mb-1"><i class="fas fa-check text-gold me-2"></i>Tüm kuponlara yorum yap</li>
                            <li class="mb-1"><i class="fas fa-check text-gold me-2"></i>Özel analizlere erişim</li>
                            <li><i class="fas fa-check text-gold me-2"></i>Uzman bildirimleri</li>
                        </ul>
                        <?php if (!isLoggedIn()): ?>
                        <a href="<?php echo SITE_URL; ?>/register.php" class="btn btn-gold btn-sm w-100">Hemen Üye Ol</a>
                        <?php else: ?>
                        <p class="text-muted small text-center mb-0">VIP üyelik için admin ile iletişime geçin.</p>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
