# Blog Projesi

Modern ve tam özellikli PHP tabanlı bir blog yönetim sistemidir. Bootstrap 5 ile responsive tasarım, kullanıcı dostu arayüz ve güvenli veritabanı yapısı sunar.

## 🚀 Özellikler

### Kullanıcı Yönetimi
- ✅ Kullanıcı kaydı ve girişi
- ✅ Şifre sıfırlama (email desteği)
- ✅ Profil yönetimi (avatar, bio, sosyal medya linkleri)
- ✅ Email doğrulama desteği
- ✅ İki faktörlü kimlik doğrulama (2FA) altyapısı
- ✅ Kullanıcı rolleri (Admin, Yazar, Kullanıcı)

### İçerik Yönetimi
- ✅ Blog yazısı oluşturma ve düzenleme
- ✅ CKEditor 5 ile zengin metin editörü
- ✅ Kategori yönetimi
- ✅ Etiket (tag) sistemi
- ✅ Kapak görseli yükleme
- ✅ Yazı durumları (Taslak, Yayında, Arşiv)

### Etkileşim Özellikleri
- ✅ Yorum sistemi (çoklu yorum desteği)
- ✅ Yazı ve yorum beğenileri
- ✅ Yazı paylaşma
- ✅ Görüntülenme sayacı
- ✅ Arama fonksiyonu (MySQL Full-Text Search)
- ✅ Popüler ve En Yeni yazılar

### Kullanıcı Deneyimi
- ✅ Responsive tasarım (mobil uyumlu)
- ✅ Dark/Light tema desteği
- ✅ Modern ve temiz arayüz
- ✅ SEO dostu URL yapısı (slug)
- ✅ Kullanıcı profilleri ve istatistikleri

### Güvenlik
- ✅ PDO ile hazır sorgu (SQL injection koruması)
- ✅ Şifre hash'leme (password_hash)
- ✅ XSS koruması
- ✅ CSRF koruması
- ✅ Güvenlik başlıkları (.htaccess)
- ✅ Oturum yönetimi

### Gelişmiş Özellikler
- ✅ Bildirim sistemi
- ✅ Medya kütüphanesi
- ✅ Site ayarları yönetimi
- ✅ Takipçi sistemi

## 📋 Gereksinimler

- **PHP**: 7.4 veya üzeri
- **MySQL**: 5.7 veya üzeri / MariaDB 10.3 veya üzeri
- **Web Server**: Apache (mod_rewrite ile) veya Nginx
- **Composer**: 2.0 veya üzeri
- **PHP Extensions**: PDO, PDO_MySQL, GD, mbstring

### Kurulu Bağımlılıklar
- `phpmailer/phpmailer` (^6.8) - Email gönderimi için
- `phpgangsta/googleauthenticator` (dev-master) - 2FA desteği için

## 🔧 Kurulum

### 1. Projeyi Klonlayın
```bash
git clone https://github.com/KULLANICI_ADINIZ/blog_projesi.git
cd blog_projesi
```

### 2. Composer Bağımlılıklarını Yükleyin
```bash
composer install
```

### 3. Veritabanı Ayarlarını Yapılandırın
`config/database.php` dosyasını düzenleyin:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'blog_db');
define('DB_USER', 'root');
define('DB_PASS', '');
```

### 4. Veritabanını Oluşturun

#### Yöntem 1: Tek Komutla (Önerilen)
```bash
mysql -u root -p < sql/create_complete_database.sql
```

#### Yöntem 2: phpMyAdmin Üzerinden
1. phpMyAdmin'i açın
2. "Import" sekmesine tıklayın
3. `sql/create_complete_database.sql` dosyasını seçin ve içe aktarın

#### Yöntem 3: Terminal Üzerinden
```bash
# Veritabanı oluştur
mysql -u root -p -e "CREATE DATABASE blog_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# SQL dosyasını içe aktar
mysql -u root -p blog_db < sql/create_complete_database.sql
```

### 5. Dizin İzinlerini Ayarlayın
```bash
chmod -R 755 uploads/
chmod -R 755 cache/
```

### 6. Apache Virtual Host Ayarlayın (Opsiyonel)
```apache
<VirtualHost *:80>
    ServerName blog.local
    DocumentRoot "D:/xampp/htdocs/blog_projesi"
    
    <Directory "D:/xampp/htdocs/blog_projesi">
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

## 🎯 Kullanım

### İlk Giriş
1. Tarayıcınızda `http://localhost/blog_projesi` adresine gidin
2. "Kayıt Ol" butonuna tıklayarak yeni hesap oluşturun
3. Giriş yaptıktan sonra "Yeni Yazı" butonu ile içerik oluşturmaya başlayın

### Temel İşlemler

#### Blog Yazısı Oluşturma
1. "Yeni Yazı" butonuna tıklayın
2. Başlık, kategori ve içerik alanlarını doldurun
3. İsteğe bağlı kapak görseli yükleyin
4. Etiket ekleyin (virgülle ayırarak)
5. "Yayınla" butonuna tıklayın

#### Profil Düzenleme
1. Sağ üstteki profil avatar'ına tıklayın
2. "Profilim" seçeneğini seçin
3. "Profili Düzenle" butonuna tıklayın
4. İstediğiniz bilgileri güncelleyin
5. "Kaydet" butonuna tıklayın

### Veritabanı Yapısı
Proje 16 tablodan oluşur:
- `users` - Kullanıcılar
- `posts` - Blog yazıları
- `categories` - Kategoriler
- `tags` - Etiketler
- `comments` - Yorumlar
- `post_likes` - Yazı beğenileri
- `comment_likes` - Yorum beğenileri
- `post_tags` - Yazı-etiket ilişkisi
- `post_views` - Görüntülenmeler
- `post_shares` - Paylaşımlar
- `user_follows` - Takipçi ilişkileri
- `notifications` - Bildirimler
- `media` - Medya dosyaları
- `settings` - Site ayarları
- `password_reset_tokens` - Şifre sıfırlama tokenları
- `email_verification_tokens` - Email doğrulama tokenları

## 🎨 Teknolojiler

### Backend
- **PHP** - Server-side scripting
- **MySQL/MariaDB** - Veritabanı yönetimi
- **PDO** - Veritabanı erişimi

### Frontend
- **Bootstrap 5** - CSS framework
- **Font Awesome** - İkon kütüphanesi
- **CKEditor 5** - WYSIWYG editör
- **JavaScript** - İstemci tarafı işlemler

### Güvenlik ve Yardımcı Araçlar
- **PHPMailer** - Email gönderimi
- **GoogleAuthenticator** - 2FA desteği
- **.htaccess** - Apache yapılandırması

## 📁 Proje Yapısı

```
blog_projesi/
├── admin/              # Admin panel dosyaları
├── assets/             # CSS, JS ve görseller
│   ├── css/
│   ├── js/
│   └── img/
├── cache/              # Önbellek dosyaları
├── config/             # Yapılandırma dosyaları
│   └── database.php    # Veritabanı ayarları
├── includes/           # Include edilen dosyalar
│   ├── navbar.php      # Navigasyon çubuğu
│   ├── like_post.php   # Beğenme işlemleri
│   └── delete_post.php # Silme işlemleri
├── sql/                # Veritabanı şemaları
│   └── create_complete_database.sql
├── uploads/            # Yüklenen dosyalar
│   ├── avatars/        # Profil fotoğrafları
│   ├── covers/         # Kapak görselleri
│   └── media/          # Medya dosyaları
├── vendor/             # Composer bağımlılıkları
├── index.php           # Ana sayfa
├── view_post.php       # Yazı görüntüleme
├── create_post.php     # Yazı oluşturma
├── profile.php         # Profil sayfası
├── login.php           # Giriş sayfası
├── register.php        # Kayıt sayfası
├── settings.php        # Ayarlar sayfası
├── composer.json       # Composer yapılandırması
├── .htaccess           # Apache yapılandırması
└── README.md           # Bu dosya
```

## 🔐 Güvenlik Notları

- `config/database.php` dosyası `.gitignore` listesinde olduğundan Git'e eklenmez
- Hassas bilgileri (API anahtarları, şifreler vb.) `config/database.php` içinde saklayın
- Düzenli olarak güvenlik güncellemelerini kontrol edin
- `uploads/` klasöründe PHP dosyası çalıştırma engellenmiştir
- Production ortamında `display_errors` kapatın
- HTTPS kullanmayı unutmayın

## 🛠️ Yapılandırma

### Upload Ayarları
`php.ini` dosyasını aşağıdaki ayarlarla güncelleyin:
```ini
upload_max_filesize = 10M
post_max_size = 10M
max_execution_time = 300
memory_limit = 256M
```

### .htaccess Yapılandırması
Güvenlik başlıkları ve URL yeniden yazma kuralları mevcut `.htaccess` dosyasında tanımlanmıştır.

## 🐛 Sorun Giderme

### Veritabanı Bağlantı Hatası
- `config/database.php` dosyasındaki bilgilerin doğru olduğundan emin olun
- MySQL servisinin çalıştığını kontrol edin
- Veritabanı izinlerini kontrol edin

### Upload Hatası
- `uploads/` dizininin yazılabilir olduğundan emin olun
- `php.ini` ayarlarını kontrol edin

### Composer Hataları
```bash
composer clear-cache
composer install --no-cache
```

## 📝 Geliştirme Notları

- PHP 8.0+ önerilir
- Kod standartları için PSR-12 kullanılmalıdır
- Yeni özellik eklerken mevcut kod yapısına uygun olmalı
- Güvenlik testleri yapılmadan production'a alınmamalı

## 🤝 Katkıda Bulunma

1. Bu repository'yi fork edin
2. Feature branch'i oluşturun (`git checkout -b feature/YeniOzellik`)
3. Değişikliklerinizi commit edin (`git commit -am 'Yeni özellik: Açıklama'`)
4. Branch'inizi push edin (`git push origin feature/YeniOzellik`)
5. Pull Request oluşturun

### Kod Standartları
- PHP: PSR-12
- HTML: HTML5 semantic tags
- CSS: BEM methodology (isteğe bağlı)
- JavaScript: ES6+ standards

## 📄 Lisans

Bu proje MIT lisansı altında lisanslanmıştır. Daha fazla bilgi için `LICENSE` dosyasına bakın.

## 👨‍💻 Geliştirici

Bu proje açık kaynak bir blog yönetim sistemidir. Katkılarınızı bekliyoruz!

## 🔗 Yararlı Kaynaklar

- [Bootstrap 5 Dokümantasyonu](https://getbootstrap.com/docs/5.0/)
- [PHPMailer Dokümantasyonu](https://github.com/PHPMailer/PHPMailer)
- [CKEditor 5 Dokümantasyonu](https://ckeditor.com/docs/ckeditor5/)
- [PHP PDO Dokümantasyonu](https://www.php.net/manual/en/book.pdo.php)

## 📊 Özellik Yol Haritası

- [ ] Email bildirimleri
- [ ] RSS feed
- [ ] Sitemap.xml oluşturma
- [ ] API entegrasyonu
- [ ] Çoklu dil desteği
- [ ] İleri seviye arama filtreleri
- [ ] Yazı planlama (schedule)
- [ ] Widget sistemi
- [ ] Eklenti mimarisi

---

⭐ Bu projeyi beğendiyseniz yıldız vermeyi unutmayın!
