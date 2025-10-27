<?php
session_start();
require_once 'config/database.php';

// Kullanıcı giriş yapmamışsa login sayfasına yönlendir
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Profil bilgilerini getir
$user_id = isset($_GET['id']) ? $_GET['id'] : $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT users.*, 
           COUNT(DISTINCT posts.id) as post_count,
           COUNT(DISTINCT f1.follower_id) as followers_count,
           COUNT(DISTINCT f2.following_id) as following_count
    FROM users 
    LEFT JOIN posts ON users.id = posts.user_id
    LEFT JOIN user_follows f1 ON users.id = f1.following_id
    LEFT JOIN user_follows f2 ON users.id = f2.follower_id
    WHERE users.id = ?
    GROUP BY users.id
");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Kullanıcının son yazıları
$stmt = $pdo->prepare("
    SELECT posts.*, 
           COUNT(DISTINCT post_likes.user_id) as like_count,
           COUNT(DISTINCT comments.id) as comment_count
    FROM posts 
    LEFT JOIN post_likes ON posts.id = post_likes.post_id
    LEFT JOIN comments ON posts.id = comments.post_id
    WHERE posts.user_id = ?
    GROUP BY posts.id
    ORDER BY posts.created_at DESC
    LIMIT 6
");
$stmt->execute([$user_id]);
$posts = $stmt->fetchAll();

// Avatar yükleme işlemi (sadece avatar için)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile']) && isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
    try {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['avatar']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (!in_array($ext, $allowed)) {
            throw new Exception('Geçersiz dosya formatı. Sadece JPG, PNG ve GIF dosyaları yükleyebilirsiniz.');
        }
        
        // Dosya boyutu kontrolü (2MB)
        if ($_FILES['avatar']['size'] > 2 * 1024 * 1024) {
            throw new Exception('Dosya boyutu 2MB\'dan büyük olamaz.');
        }
        
        $new_filename = uniqid() . '.' . $ext;
        $upload_path = 'uploads/avatars/' . $new_filename;
        
        // Uploads dizini yoksa oluştur
        if (!file_exists('uploads/avatars')) {
            mkdir('uploads/avatars', 0777, true);
        }
        
        if (!move_uploaded_file($_FILES['avatar']['tmp_name'], $upload_path)) {
            throw new Exception('Dosya yükleme hatası.');
        }
        
        // Eski avatar'ı sil
        if (!empty($user['avatar']) && file_exists($user['avatar'])) {
            unlink($user['avatar']);
        }
        
        // Avatar'ı güncelle
        $stmt = $pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?");
        $stmt->execute([$upload_path, $_SESSION['user_id']]);
        
        $_SESSION['success_message'] = 'Profil fotoğrafı başarıyla güncellendi.';
        header('Location: profile.php');
        exit;
        
    } catch (Exception $e) {
        $_SESSION['error_message'] = $e->getMessage();
    }
}

// Profil güncelleme işlemi (bio ve sosyal medya için)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile']) && !isset($_FILES['avatar'])) {
    try {
        // Profil bilgilerini güncelle
        $stmt = $pdo->prepare("
            UPDATE users 
            SET bio = ?,
                social_facebook = ?,
                social_twitter = ?,
                social_instagram = ?
            WHERE id = ?
        ");
        
        $stmt->execute([
            $_POST['bio'] ?? '',
            $_POST['social_facebook'] ?? '',
            $_POST['social_twitter'] ?? '',
            $_POST['social_instagram'] ?? '',
            $_SESSION['user_id']
        ]);
        
        $_SESSION['success_message'] = 'Profil başarıyla güncellendi.';
        header('Location: profile.php');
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
    <title><?php echo htmlspecialchars($user['username']); ?> - Profil</title>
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
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $_SESSION['success_message']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $_SESSION['error_message']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>
        <div class="row">
            <!-- Profil Bilgileri -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body text-center">
                        <div class="position-relative d-inline-block mb-3">
                            <img src="<?php echo !empty($user['avatar']) ? $user['avatar'] : 'assets/img/default-avatar.svg'; ?>" 
                                 class="rounded-circle img-thumbnail" width="150" height="150" alt="Profil Fotoğrafı">
                            <?php if ($user_id == $_SESSION['user_id']): ?>
                                <button type="button" class="btn btn-sm btn-primary position-absolute bottom-0 end-0" 
                                        data-bs-toggle="modal" data-bs-target="#avatarModal">
                                    <i class="fas fa-camera"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                        <h4><?php echo htmlspecialchars($user['username']); ?></h4>
                        <p class="text-muted">
                            <?php echo $user['role'] === 'admin' ? '<span class="badge bg-danger">Admin</span>' : 
                                 ($user['role'] === 'editor' ? '<span class="badge bg-info">Editör</span>' : 
                                 '<span class="badge bg-secondary">Üye</span>'); ?>
                        </p>
                        
                        <div class="d-flex justify-content-center gap-4 mb-3">
                            <div class="text-center">
                                <h5><?php echo $user['post_count']; ?></h5>
                                <small class="text-muted">Yazı</small>
                            </div>
                            <div class="text-center">
                                <h5><?php echo $user['followers_count']; ?></h5>
                                <small class="text-muted">Takipçi</small>
                            </div>
                            <div class="text-center">
                                <h5><?php echo $user['following_count']; ?></h5>
                                <small class="text-muted">Takip</small>
                            </div>
                        </div>

                        <?php if ($user_id == $_SESSION['user_id']): ?>
                            <button class="btn btn-primary w-100 mb-2" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                                <i class="fas fa-edit me-2"></i>Profili Düzenle
                            </button>
                        <?php endif; ?>

                        <div class="social-links mt-3">
                            <?php if (!empty($user['social_facebook'])): ?>
                                <a href="<?php echo htmlspecialchars($user['social_facebook'] ?? ''); ?>" class="btn btn-outline-primary me-2" target="_blank">
                                    <i class="fab fa-facebook"></i>
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($user['social_twitter'])): ?>
                                <a href="<?php echo htmlspecialchars($user['social_twitter'] ?? ''); ?>" class="btn btn-outline-info me-2" target="_blank">
                                    <i class="fab fa-twitter"></i>
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($user['social_instagram'])): ?>
                                <a href="<?php echo htmlspecialchars($user['social_instagram'] ?? ''); ?>" class="btn btn-outline-danger" target="_blank">
                                    <i class="fab fa-instagram"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <?php if (!empty($user['bio'])): ?>
                    <div class="card mt-4">
                        <div class="card-body">
                            <h5 class="card-title">Hakkımda</h5>
                            <p class="card-text"><?php echo nl2br(htmlspecialchars($user['bio'] ?? '')); ?></p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Yazılar -->
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Son Yazılar</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($posts)): ?>
                            <p class="text-muted text-center mb-0">Henüz yazı paylaşılmamış.</p>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach ($posts as $post): ?>
                                    <div class="col-md-6 mb-4">
                                        <div class="card h-100">
                                            <?php if (!empty($post['cover_image'])): ?>
                                                <img src="<?php echo $post['cover_image']; ?>" class="card-img-top" alt="<?php echo htmlspecialchars($post['title']); ?>">
                                            <?php endif; ?>
                                            <div class="card-body">
                                                <h6 class="card-title"><?php echo htmlspecialchars($post['title']); ?></h6>
                                                <p class="card-text small">
                                                    <?php 
                                                    $content = strip_tags($post['content']);
                                                    echo strlen($content) > 100 ? substr($content, 0, 100) . '...' : $content;
                                                    ?>
                                                </p>
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <div class="small text-muted">
                                                        <i class="far fa-heart"></i> <?php echo $post['like_count']; ?>
                                                        <i class="far fa-comment ms-2"></i> <?php echo $post['comment_count']; ?>
                                                    </div>
                                                    <a href="view_post.php?id=<?php echo $post['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                        Oku
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Profil Düzenleme Modal -->
    <?php if ($user_id == $_SESSION['user_id']): ?>
    <div class="modal fade" id="editProfileModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="profile.php" method="POST" enctype="multipart/form-data">
                    <div class="modal-header">
                        <h5 class="modal-title">Profili Düzenle</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Hakkımda</label>
                            <textarea name="bio" class="form-control" rows="4"><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Facebook</label>
                            <input type="url" name="social_facebook" class="form-control" 
                                   value="<?php echo htmlspecialchars($user['social_facebook'] ?? ''); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Twitter</label>
                            <input type="url" name="social_twitter" class="form-control" 
                                   value="<?php echo htmlspecialchars($user['social_twitter'] ?? ''); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Instagram</label>
                            <input type="url" name="social_instagram" class="form-control" 
                                   value="<?php echo htmlspecialchars($user['social_instagram'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                        <button type="submit" name="update_profile" class="btn btn-primary">Kaydet</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Avatar Değiştirme Modal -->
    <div class="modal fade" id="avatarModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="profile.php" method="POST" enctype="multipart/form-data">
                    <div class="modal-header">
                        <h5 class="modal-title">Profil Fotoğrafını Değiştir</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Yeni Fotoğraf</label>
                            <input type="file" name="avatar" class="form-control" accept="image/*" required>
                            <small class="text-muted">Maksimum dosya boyutu: 2MB. Desteklenen formatlar: JPG, PNG, GIF</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                        <button type="submit" name="update_profile" class="btn btn-primary">Yükle</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>