<?php
session_start();
require_once 'config/database.php';

// Kullanıcı giriş yapmamışsa login sayfasına yönlendir
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Kullanıcı bilgilerini getir
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Form gönderildiğinde
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['update_profile'])) {
            // E-posta değişikliği
            if ($_POST['email'] !== $user['email']) {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
                $stmt->execute([$_POST['email']]);
                if ($stmt->fetchColumn() > 0) {
                    throw new Exception('Bu e-posta adresi zaten kullanılıyor.');
                }
            }
            
            // Profili güncelle
            $stmt = $pdo->prepare("
                UPDATE users 
                SET email = ?,
                    notifications_enabled = ?
                WHERE id = ?
            ");
            
            $stmt->execute([
                $_POST['email'],
                isset($_POST['notifications_enabled']) ? 1 : 0,
                $_SESSION['user_id']
            ]);
            
            $_SESSION['success_message'] = 'Profil ayarları güncellendi.';
            
        } elseif (isset($_POST['change_password'])) {
            // Mevcut şifreyi kontrol et
            if (!password_verify($_POST['current_password'], $user['password'])) {
                throw new Exception('Mevcut şifre yanlış.');
            }
            
            // Yeni şifre kontrolü
            if ($_POST['new_password'] !== $_POST['confirm_password']) {
                throw new Exception('Yeni şifreler eşleşmiyor.');
            }
            
            if (strlen($_POST['new_password']) < 8) {
                throw new Exception('Şifre en az 8 karakter olmalıdır.');
            }
            
            // Şifreyi güncelle
            $stmt = $pdo->prepare("
                UPDATE users 
                SET password = ? 
                WHERE id = ?
            ");
            
            $stmt->execute([
                password_hash($_POST['new_password'], PASSWORD_DEFAULT),
                $_SESSION['user_id']
            ]);
            
            $_SESSION['success_message'] = 'Şifre başarıyla değiştirildi.';
            
        } elseif (isset($_POST['delete_account'])) {
            // Şifre kontrolü
            if (!password_verify($_POST['confirm_password'], $user['password'])) {
                throw new Exception('Şifre yanlış.');
            }
            
            // Kullanıcıya ait içerikleri sil
            $pdo->beginTransaction();
            
            // Yazıları sil
            $stmt = $pdo->prepare("DELETE FROM posts WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            
            // Yorumları sil
            $stmt = $pdo->prepare("DELETE FROM comments WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            
            // Beğenileri sil
            $stmt = $pdo->prepare("DELETE FROM post_likes WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            
            // Takip ilişkilerini sil
            $stmt = $pdo->prepare("DELETE FROM follows WHERE follower_id = ? OR following_id = ?");
            $stmt->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
            
            // Kullanıcıyı sil
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            
            $pdo->commit();
            
            // Oturumu sonlandır
            session_destroy();
            header('Location: index.php');
            exit;
        }
        
        header('Location: settings.php');
        exit;
        
    } catch (Exception $e) {
        $_SESSION['error_message'] = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ayarlar</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <?php if (isset($_SESSION['success_message'])): ?>
                    <div class="alert alert-success">
                        <?php 
                        echo $_SESSION['success_message'];
                        unset($_SESSION['success_message']);
                        ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error_message'])): ?>
                    <div class="alert alert-danger">
                        <?php 
                        echo $_SESSION['error_message'];
                        unset($_SESSION['error_message']);
                        ?>
                    </div>
                <?php endif; ?>

                <!-- Profil Ayarları -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Profil Ayarları</h5>
                    </div>
                    <div class="card-body">
                        <form action="settings.php" method="POST">
                            <div class="mb-3">
                                <label class="form-label">E-posta</label>
                                <input type="email" name="email" class="form-control" 
                                       value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            </div>

                            <div class="mb-3">
                                <div class="form-check">
                                    <input type="checkbox" name="notifications_enabled" class="form-check-input" 
                                           id="notifications" <?php echo (isset($user['notifications_enabled']) && $user['notifications_enabled']) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="notifications">
                                        E-posta bildirimleri
                                    </label>
                                </div>
                            </div>

                            <button type="submit" name="update_profile" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Kaydet
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Şifre Değiştirme -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Şifre Değiştir</h5>
                    </div>
                    <div class="card-body">
                        <form action="settings.php" method="POST">
                            <div class="mb-3">
                                <label class="form-label">Mevcut Şifre</label>
                                <input type="password" name="current_password" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Yeni Şifre</label>
                                <input type="password" name="new_password" class="form-control" 
                                       minlength="8" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Yeni Şifre (Tekrar)</label>
                                <input type="password" name="confirm_password" class="form-control" 
                                       minlength="8" required>
                            </div>

                            <button type="submit" name="change_password" class="btn btn-warning">
                                <i class="fas fa-key me-2"></i>Şifreyi Değiştir
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Hesap Silme -->
                <div class="card border-danger">
                    <div class="card-header bg-danger text-white">
                        <h5 class="mb-0">Hesabı Sil</h5>
                    </div>
                    <div class="card-body">
                        <p class="text-danger mb-4">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <strong>Dikkat:</strong> Hesabınızı sildiğinizde, tüm verileriniz kalıcı olarak silinecektir.
                            Bu işlem geri alınamaz.
                        </p>

                        <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteAccountModal">
                            <i class="fas fa-user-times me-2"></i>Hesabı Sil
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Hesap Silme Modal -->
    <div class="modal fade" id="deleteAccountModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="settings.php" method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Hesabı Sil</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Bu işlem geri alınamaz! Hesabınızı silmek istediğinizden emin misiniz?
                        </p>
                        <div class="mb-3">
                            <label class="form-label">Onay için şifrenizi girin</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                        <button type="submit" name="delete_account" class="btn btn-danger">
                            <i class="fas fa-user-times me-2"></i>Hesabı Sil
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
