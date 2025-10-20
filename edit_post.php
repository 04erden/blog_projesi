<?php
session_start();
require_once 'config/database.php';

// Giriş kontrolü
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// ID kontrolü
if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$post_id = $_GET['id'];

// Yazıyı getir 
$stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ? AND user_id = ?");
$stmt->execute([$post_id, $_SESSION['user_id']]);
$post = $stmt->fetch();

// Yazı bulunamadı veya yetkisiz erişim
if (!$post) {
    header("Location: index.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    
    if (empty($title) || empty($content)) {
        $error = "Başlık ve içerik boş bırakılamaz!";
    } else {
        $stmt = $pdo->prepare("UPDATE posts SET title = ?, content = ? WHERE id = ? AND user_id = ?");
        
        if ($stmt->execute([$title, $content, $post_id, $_SESSION['user_id']])) {
            header("Location: view_post.php?id=" . $post_id);
            exit();
        } else {
            $error = "Yazı güncellenirken bir hata oluştu!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yazıyı Düzenle</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <div class="form-box" style="max-width: 700px;">
            <h2>Yazıyı Düzenle</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label>Başlık:</label>
                    <input type="text" name="title" value="<?php echo htmlspecialchars($post['title']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>İçerik:</label>
                    <textarea name="content" rows="10" required><?php echo htmlspecialchars($post['content']); ?></textarea>
                </div>
                
                <button type="submit" class="btn">Değişiklikleri Kaydet</button>
                <a href="view_post.php?id=<?php echo $post_id; ?>" style="display: block; text-align: center; margin-top: 15px; color: #667eea;">İptal</a>
            </form>
        </div>
    </div>
</body>
</html>