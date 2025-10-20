<?php
session_start();
require_once 'config/database.php';

// Kullanıcı zaten giriş yapmışsa ana sayfaya yönlendir
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $email = trim($_POST['email']);
        
        // Kullanıcıyı kontrol et
        $stmt = $pdo->prepare("SELECT id, username FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Benzersiz token oluştur
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            // Token'ı kaydet
            $stmt = $pdo->prepare("
                UPDATE users 
                SET reset_token = ?, reset_token_expires = ? 
                WHERE id = ?
            ");
            $stmt->execute([$token, $expires, $user['id']]);
            
            // E-posta gönder
            $reset_link = "http://" . $_SERVER['HTTP_HOST'] . "/blog_projesi/reset_password.php?token=" . $token;
            
            // E-posta içeriği
            $to = $email;
            $subject = "Şifre Sıfırlama Talebi";
            $message = "
                Merhaba {$user['username']},
                
                Şifrenizi sıfırlamak için aşağıdaki bağlantıya tıklayın:
                
                {$reset_link}
                
                Bu bağlantı 1 saat süreyle geçerlidir.
                
                Eğer şifre sıfırlama talebinde bulunmadıysanız, bu e-postayı dikkate almayın.
                
                Saygılarımızla,
                Blog Platformu
            ";
            $headers = "From: noreply@blogplatformu.com";
            
            if(mail($to, $subject, $message, $headers)) {
                $success = 'Şifre sıfırlama bağlantısı e-posta adresinize gönderildi.';
            } else {
                throw new Exception('E-posta gönderilirken bir hata oluştu.');
            }
            
        } else {
            $error = 'Bu e-posta adresiyle kayıtlı bir kullanıcı bulunamadı.';
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="tr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Şifremi Unuttum - Blog</title>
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
            <div class="col-md-6 col-lg-5">
                <div class="card">
                    <div class="card-body p-4">
                        <h4 class="card-title text-center mb-4">Şifremi Unuttum</h4>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label class="form-label">E-posta Adresi</label>
                                <input type="email" name="email" class="form-control" required>
                                <div class="form-text">
                                    Kayıtlı e-posta adresinizi girin. Size şifre sıfırlama bağlantısı göndereceğiz.
                                </div>
                            </div>
                            
                            <div class="d-grid mb-3">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-paper-plane me-2"></i>Sıfırlama Bağlantısı Gönder
                                </button>
                            </div>
                            
                            <div class="text-center">
                                <a href="login.php" class="text-decoration-none">
                                    <i class="fas fa-arrow-left me-1"></i>Giriş sayfasına dön
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>