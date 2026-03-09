-- Belekbet Analiz Pro - Veritabanı Kurulum Dosyası
-- PHP 7.4+ / MySQL 5.7+

CREATE DATABASE IF NOT EXISTS `belekbet` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `belekbet`;

-- Kullanıcılar tablosu
CREATE TABLE IF NOT EXISTS `users` (
    `id`         INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    `username`   VARCHAR(50)      NOT NULL UNIQUE,
    `email`      VARCHAR(100)     NOT NULL UNIQUE,
    `password`   VARCHAR(255)     NOT NULL,
    `role`       ENUM('admin','vip','user') NOT NULL DEFAULT 'user',
    `avatar`     VARCHAR(255)     DEFAULT NULL,
    `created_at` DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Kuponlar tablosu
CREATE TABLE IF NOT EXISTS `kuponlar` (
    `id`          INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    `baslik`      VARCHAR(200)     NOT NULL,
    `mac_adi`     VARCHAR(200)     NOT NULL,
    `mac_tarihi`  DATETIME         NOT NULL,
    `tahmin`      VARCHAR(100)     NOT NULL,
    `oran`        DECIMAL(6,2)     NOT NULL DEFAULT 1.00,
    `analiz`      TEXT             NOT NULL,
    `sonuc`       ENUM('bekliyor','kazandi','kaybetti') NOT NULL DEFAULT 'bekliyor',
    `admin_id`    INT UNSIGNED     NOT NULL,
    `created_at`  DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `fk_admin` (`admin_id`),
    CONSTRAINT `fk_kupon_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Yorumlar tablosu
CREATE TABLE IF NOT EXISTS `yorumlar` (
    `id`         INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    `kupon_id`   INT UNSIGNED     NOT NULL,
    `user_id`    INT UNSIGNED     NOT NULL,
    `yorum`      TEXT             NOT NULL,
    `created_at` DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `fk_y_kupon` (`kupon_id`),
    KEY `fk_y_user`  (`user_id`),
    CONSTRAINT `fk_yorum_kupon` FOREIGN KEY (`kupon_id`) REFERENCES `kuponlar` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_yorum_user`  FOREIGN KEY (`user_id`)  REFERENCES `users`     (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Beğeniler tablosu
CREATE TABLE IF NOT EXISTS `begeniler` (
    `id`         INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    `kupon_id`   INT UNSIGNED     NOT NULL,
    `user_id`    INT UNSIGNED     NOT NULL,
    `created_at` DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_begeni` (`kupon_id`, `user_id`),
    KEY `fk_b_kupon` (`kupon_id`),
    KEY `fk_b_user`  (`user_id`),
    CONSTRAINT `fk_begeni_kupon` FOREIGN KEY (`kupon_id`) REFERENCES `kuponlar` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_begeni_user`  FOREIGN KEY (`user_id`)  REFERENCES `users`     (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Varsayılan Admin Kullanıcısı
-- Kullanıcı adı: admin | E-posta: admin@belekbet.com | Şifre: admin123
-- ============================================================
INSERT INTO `users` (`username`, `email`, `password`, `role`) VALUES
('admin', 'admin@belekbet.com', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- ============================================================
-- Örnek Kupon Verileri
-- ============================================================
INSERT INTO `kuponlar` (`baslik`, `mac_adi`, `mac_tarihi`, `tahmin`, `oran`, `analiz`, `sonuc`, `admin_id`) VALUES
(
    'Şampiyonlar Ligi Büyük Maç',
    'Barcelona vs Real Madrid',
    DATE_ADD(NOW(), INTERVAL 2 DAY),
    'Ev Sahibi Kazanır (1)',
    2.15,
    'Barcelona son 5 maçında 4 galibiyet aldı. Real Madrid deplasmanda zayıf performans sergiledi. Ev sahibi avantajı ve form durumu göz önüne alındığında Barcelona\'nın galibiyeti kuvvetle muhtemel görünmektedir. Orta saha kontrolü Barcelona\'da.',
    'bekliyor',
    1
),
(
    'Premier Lig Üst/Alt Analizi',
    'Manchester City vs Arsenal',
    DATE_ADD(NOW(), INTERVAL 1 DAY),
    'Üst 2.5 Gol',
    1.75,
    'Her iki takım da bu sezon yüksek skorlu maçlar oynamaktadır. Manchester City son 5 iç saha maçında ortalama 3.2 gol attı. Arsenal ise hücum odaklı oyunu tercih ediyor. 2.5 üst oranı oldukça cazip görünüyor.',
    'kazandi',
    1
),
(
    'La Liga Çift Şans',
    'Atletico Madrid vs Sevilla',
    DATE_ADD(NOW(), INTERVAL -1 DAY),
    'Çift Şans (1X)',
    1.45,
    'Atletico Madrid son 8 iç saha maçında yenilmedi. Sevilla deplasman performansı zayıf. Atletico\'nun defansif gücü göz önünde bulundurulduğunda bu maçtan en az bir puan çıkarmaları bekleniyor. Güvenli bahis seçeneği.',
    'kaybetti',
    1
),
(
    'Süper Lig Derbi Tahmini',
    'Fenerbahçe vs Galatasaray',
    DATE_ADD(NOW(), INTERVAL 3 DAY),
    'KG Var',
    1.90,
    'Türk derbileri tarihsel olarak her iki takımın da gol attığı maçlardır. Son 10 derbide 8 maçta her iki takım da gol buldu. Yüksek baskı ve motivasyon her iki tarafta da golleri beraberinde getirecektir.',
    'bekliyor',
    1
);
