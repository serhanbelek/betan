# Belekbet Analiz Pro

Premium maç analizleri ve kupon tahminleri platformu. PHP/MySQL tabanlı, cPanel uyumlu web sitesi.

---

## 📋 Gereksinimler

- PHP 7.4 veya üzeri (PDO + PDO_MySQL eklentisi aktif olmalı)
- MySQL 5.7 veya üzeri (MariaDB 10.3+ da desteklenir)
- cPanel hosting hesabı
- mod_rewrite (isteğe bağlı)

---

## 🚀 cPanel'e Yükleme Adımları

1. cPanel'e giriş yapın.
2. **File Manager** aracını açın ve `public_html` klasörüne gidin.
3. Tüm proje dosyalarını `public_html` altına yükleyin (zip olarak yükleyip Extract edebilirsiniz).
4. Dosya izinlerini kontrol edin:
   - PHP dosyaları: `644`
   - Klasörler: `755`

---

## 🗄️ Veritabanı Kurulumu

1. cPanel → **MySQL Databases** bölümüne gidin.
2. Yeni bir veritabanı oluşturun (örn. `kullanici_belekbet`).
3. Yeni bir MySQL kullanıcısı oluşturun ve veritabanına **Tüm Yetkiler** verin.
4. cPanel → **phpMyAdmin** bölümüne gidin.
5. Sol panelden oluşturduğunuz veritabanını seçin.
6. **Import** sekmesine tıklayın ve `install/install.sql` dosyasını yükleyip çalıştırın.

---

## ⚙️ config.php Ayarları

`config.php` dosyasını açın ve aşağıdaki değerleri kendi bilgilerinizle güncelleyin:

```php
define('DB_HOST', 'localhost');          // Genellikle localhost kalır
define('DB_USER', 'kullanici_dbuser');   // MySQL kullanıcı adı
define('DB_PASS', 'guclu_sifre');        // MySQL şifresi
define('DB_NAME', 'kullanici_belekbet'); // Veritabanı adı
define('SITE_NAME', 'Belekbet Analiz Pro');
define('SITE_URL', 'https://siteniz.com'); // Trailing slash olmadan
```

---

## 🔑 İlk Giriş Bilgileri

Kurulum SQL dosyası aşağıdaki admin hesabını oluşturur:

| Alan | Değer |
|------|-------|
| **Kullanıcı Adı** | `admin` |
| **E-posta** | `admin@belekbet.com` |
| **Şifre** | `admin123` |

> ⚠️ **Önemli:** İlk girişten sonra mutlaka şifreyi değiştirin!

---

## 👥 Kullanıcı Rolleri

| Rol | Yetkiler |
|-----|----------|
| **admin** | Kupon ekle/düzenle/sil, sonuç güncelle, üye yönetimi |
| **vip** | Kuponları görüntüle, beğen, yorum yap |
| **user** | Kuponları görüntüle, beğen (yorum yapamaz) |
| **Misafir** | Sadece ana sayfa ve kupon listesini görür |

Admin paneli VIP üyelik atamak için: **Admin Panel → Üyeler → Rol Değiştir**

---

## 📁 Dosya Yapısı

```
/
├── config.php              # Site & veritabanı ayarları
├── index.php               # Ana sayfa
├── login.php               # Giriş
├── register.php            # Kayıt
├── logout.php              # Çıkış
├── profil.php              # Kullanıcı profili
├── kupon-detay.php         # Kupon detay + yorumlar
├── admin/
│   ├── index.php           # Admin dashboard
│   ├── kupon-ekle.php      # Kupon ekleme
│   ├── kupon-duzenle.php   # Kupon düzenleme
│   ├── kupon-sil.php       # Kupon silme
│   ├── sonuc-guncelle.php  # Sonuç güncelleme
│   └── uyeler.php          # Üye yönetimi
├── includes/
│   ├── db.php              # PDO veritabanı bağlantısı
│   ├── auth.php            # Oturum & CSRF yardımcıları
│   ├── header.php          # Ortak başlık/navbar
│   └── footer.php          # Ortak footer
├── assets/
│   ├── css/style.css       # Koyu altın tema
│   └── js/main.js          # AJAX beğeni & UI
└── install/
    └── install.sql         # Veritabanı kurulum dosyası
```

---

## 🔒 Güvenlik Özellikleri

- Şifreler `password_hash()` (bcrypt, cost=12) ile hashlenir
- SQL injection: PDO prepared statements
- XSS: `htmlspecialchars()` ile tüm çıktılar temizlenir
- CSRF token koruması tüm formlarda mevcuttur
- Session cookie'leri `HttpOnly` ve `SameSite=Lax` olarak ayarlanmıştır

---

## 🎨 Teknolojiler

- **PHP 7.4+** – Backend
- **MySQL / MariaDB** – Veritabanı
- **Bootstrap 5.3** – UI framework
- **Font Awesome 6** – İkonlar
- **Google Fonts (Poppins)** – Yazı tipi
- **Vanilla JS** – AJAX beğeni işlemi
