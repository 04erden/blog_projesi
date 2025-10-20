# Blog Projesi

Bu proje, PHP tabanlı modern bir blog sistemidir.

## Özellikler

- Kullanıcı yönetimi
- Blog yazıları yönetimi
- Kategori sistemi
- Yorum sistemi
- Responsive tasarım
- SEO dostu URL yapısı

## Gereksinimler

- PHP 7.4 veya üzeri
- MySQL/MariaDB
- Apache Web Server
- Composer

## Kurulum

1. Projeyi klonlayın:
```bash
git clone https://github.com/KULLANICI_ADINIZ/blog_projesi.git
cd blog_projesi
```

2. Composer bağımlılıklarını yükleyin:
```bash
composer install
```

3. Veritabanı ayarlarını yapılandırın:
   - `config/database.php` dosyasını düzenleyin
   - Veritabanı bağlantı bilgilerinizi girin

4. Veritabanını oluşturun:
   - MySQL/MariaDB'de yeni bir veritabanı oluşturun
   - SQL dosyasını içe aktarın

## Kullanım

1. Admin paneline erişim:
   - `/admin` yolunu kullanarak admin paneline erişebilirsiniz
   - Varsayılan kullanıcı bilgileri:
     - Kullanıcı adı: admin
     - Şifre: admin123

2. Blog yazısı ekleme:
   - Admin panelinden "Yazılar" bölümüne gidin
   - "Yeni Yazı Ekle" butonuna tıklayın
   - Gerekli alanları doldurun ve yayınlayın

## Güvenlik

- `.env` dosyasını `.gitignore` listesine ekleyin
- Hassas bilgileri (API anahtarları, şifreler vb.) `.env` dosyasında saklayın
- Düzenli olarak güvenlik güncellemelerini kontrol edin

## Katkıda Bulunma

1. Bu repository'yi fork edin
2. Feature branch'i oluşturun (`git checkout -b feature/YeniOzellik`)
3. Değişikliklerinizi commit edin (`git commit -am 'Yeni özellik: Açıklama'`)
4. Branch'inizi push edin (`git push origin feature/YeniOzellik`)
5. Pull Request oluşturun

## Lisans

Bu proje MIT lisansı altında lisanslanmıştır. Daha fazla bilgi için `LICENSE` dosyasına bakın.
