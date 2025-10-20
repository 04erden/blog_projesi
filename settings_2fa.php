<?php
session_start();
require_once 'config/databese.php';
require_once 'vendor/autoload.php';

// Kullanıcı girişi kontrolü
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Google Authenticator sınıfını başlat
$ga = new PHPGangsta_GoogleAuthenticator();

// Kullanıcı bilgilerini getir
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// 2FA Etkinleştirme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enable_2fa'])) {
    try {
        $code = $_POST['verification_code'];
        $secret = $_SESSION['temp_secret'];
        
        if ($ga->verifyCode($secret, $code, 2)) {
            // 2FA'yı etkinleştir
            $stmt = $pdo->prepare("
                UPDATE users 
                SET two_factor_secret = ?, two_factor_enabled = 1 
                WHERE id = ?
            ");
            $stmt->execute([$secret, $_SESSION['user_id']]);
            
            unset($_SESSION['temp_secret']);
            $_SESSION['success_message'] = 'İki faktörlü doğrulama başarıyla etkinleştirildi.';
            header('Location: settings_2fa.php');
            exit;
        } else {
            throw new Exception('Geçersiz doğrulama kodu.');
        }
    } catch (Exception $e) {
        $_SESSION['error_message'] = $e->getMessage();
    }
}

// 2FA Devre Dışı Bırakma
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['disable_2fa'])) {
    try {
        $code = $_POST['verification_code'];
        
        if ($ga->verifyCode($user['two_factor_secret'], $code, 2)) {
            // 2FA'yı devre dışı bırak
            $stmt = $pdo->prepare("
                UPDATE users 
                SET two_factor_secret = NULL, two_factor_enabled = 0 
                WHERE id = ?
            ");
            $stmt->execute([$_SESSION['user_id']]);
            
            $_SESSION['success_message'] = 'İki faktörlü doğrulama devre dışı bırakıldı.';
            header('Location: settings_2fa.php');
            exit;
        } else {
            throw new Exception('Geçersiz doğrulama kodu.');
        }
    } catch (Exception $e) {
        $_SESSION['error_message'] = $e->getMessage();
    }
}

// Yeni bir gizli anahtar oluştur
if (!$user['two_factor_enabled'] && !isset($_SESSION['temp_secret'])) {
    $_SESSION['temp_secret'] = $ga->createSecret();
}

$secret = $user['two_factor_enabled'] ? $user['two_factor_secret'] : $_SESSION['temp_secret'];
$qrCodeUrl = $ga->getQRCodeGoogleUrl(
    'Blog Platformu (' . $user['email'] . ')',
    $secret
);
?>
<!DOCTYPE html>
<html lang="tr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>İki Faktörlü Doğrulama Ayarları</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">İki Faktörlü Doğrulama</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!$user['two_factor_enabled']): ?>
                            <div class="text-center mb-4">
                                <img src="<?php echo $qrCodeUrl; ?>" alt="QR Code">
                                <p class="mt-3">
                                    <strong>Gizli Anahtar:</strong><br>
                                    <code><?php echo $secret; ?></code>
                                </p>
                            </div>

                            <div class="alert alert-info">
                                <h6 class="alert-heading">Nasıl Etkinleştirilir?</h6>
                                <ol class="mb-0">
                                    <li>Google Authenticator uygulamasını indirin</li>
                                    <li>QR kodu tarayın veya gizli anahtarı manuel olarak girin</li>
                                    <li>Uygulamada görünen 6 haneli kodu aşağıya girin</li>
                                </ol>
                            </div>

                            <form action="settings_2fa.php" method="POST">
                                <div class="mb-3">
                                    <label class="form-label">Doğrulama Kodu</label>
                                    <input type="text" name="verification_code" class="form-control" 
                                           pattern="[0-9]{6}" maxlength="6" required>
                                </div>
                                <button type="submit" name="enable_2fa" class="btn btn-primary">
                                    <i class="fas fa-shield-alt me-2"></i>Etkinleştir
                                </button>
                            </form>
                        <?php else: ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-2"></i>
                                İki faktörlü doğrulama etkin
                            </div>

                            <form action="settings_2fa.php" method="POST">
                                <div class="mb-3">
                                    <label class="form-label">Doğrulama Kodu</label>
                                    <input type="text" name="verification_code" class="form-control" 
                                           pattern="[0-9]{6}" maxlength="6" required>
                                    <div class="form-text">
                                        2FA'yı devre dışı bırakmak için mevcut kodunuzu girin.
                                    </div>
                                </div>
                                <button type="submit" name="disable_2fa" class="btn btn-danger">
                                    <i class="fas fa-shield-alt me-2"></i>Devre Dışı Bırak
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="mb-0">Yedek Kodlar</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($user['two_factor_enabled']): ?>
                            <p>
                                Telefonunuza erişemediğiniz durumlar için yedek kodlar oluşturabilirsiniz.
                                Bu kodları güvenli bir yerde saklayın.
                            </p>
                            <button class="btn btn-secondary" onclick="generateBackupCodes()">
                                <i class="fas fa-key me-2"></i>Yedek Kod Oluştur
                            </button>
                        <?php else: ?>
                            <p class="text-muted mb-0">
                                Yedek kodlar oluşturmak için önce iki faktörlü doğrulamayı etkinleştirin.
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function generateBackupCodes() {
            fetch('ajax/generate_backup_codes.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Modal göster ve kodları listele
                        const codes = data.codes.join('\n');
                        alert('Yedek Kodlarınız:\n\n' + codes + '\n\nBu kodları güvenli bir yerde saklayın!');
                    } else {
                        showToast('Yedek kod oluşturulurken bir hata oluştu.', 'danger');
                    }
                });
        }

        // Başarı/hata mesajları için toast
        <?php if (isset($_SESSION['success_message'])): ?>
            showToast('<?php echo $_SESSION['success_message']; ?>', 'success');
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error_message'])): ?>
            showToast('<?php echo $_SESSION['error_message']; ?>', 'danger');
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>
    </script>
</body>
</html>
