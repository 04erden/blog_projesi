<?php
session_start();
require_once 'config/database.php';

// Kullanıcı giriş yapmamışsa login sayfasına yönlendir
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Kategorileri getir
$stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
$categories = $stmt->fetchAll();

// Slug oluşturma fonksiyonu
function createSlug($str) {
    $str = mb_strtolower($str, 'UTF-8');
    $str = str_replace(
        ['ı', 'ğ', 'ü', 'ş', 'ö', 'ç'],
        ['i', 'g', 'u', 's', 'o', 'c'],
        $str
    );
    $str = preg_replace('/[^a-z0-9]/', '-', $str);
    $str = preg_replace('/-+/', '-', $str);
    $str = trim($str, '-');
    return $str;
}

// Form gönderildiğinde
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Kapak resmi yükleme
        $cover_image = null;
        if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $filename = $_FILES['cover_image']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if (!in_array($ext, $allowed)) {
                throw new Exception('Geçersiz dosya formatı. Sadece JPG, PNG ve GIF dosyaları yükleyebilirsiniz.');
            }
            
            $new_filename = uniqid() . '.' . $ext;
            $upload_path = 'uploads/covers/' . $new_filename;
            
            // Uploads dizini yoksa oluştur
            if (!file_exists('uploads/covers')) {
                mkdir('uploads/covers', 0777, true);
            }
            
            if (!move_uploaded_file($_FILES['cover_image']['tmp_name'], $upload_path)) {
                throw new Exception('Dosya yükleme hatası.');
            }
            
            $cover_image = $upload_path;
        }
        
        // Slug oluştur
        $base_slug = createSlug($_POST['title']);
        $slug = $base_slug;
        $counter = 1;
        
        // Benzersiz slug oluştur
        while (true) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE slug = ?");
            $stmt->execute([$slug]);
            if ($stmt->fetchColumn() == 0) break;
            $slug = $base_slug . '-' . $counter;
            $counter++;
        }
        
        // Yazıyı veritabanına ekle
        $stmt = $pdo->prepare("
            INSERT INTO posts (title, slug, content, category_id, cover_image, user_id, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->execute([
            $_POST['title'],
            $slug,
            $_POST['content'],
            $_POST['category_id'],
            $cover_image,
            $_SESSION['user_id']
        ]);
        
        $post_id = $pdo->lastInsertId();
        
        // Etiketleri ekle
        if (!empty($_POST['tags'])) {
            $tags = explode(',', $_POST['tags']);
            foreach ($tags as $tag_name) {
                $tag_name = trim($tag_name);
                if (!empty($tag_name)) {
                    // Önce etiketi kontrol et
                    $stmt = $pdo->prepare("SELECT id FROM tags WHERE name = ?");
                    $stmt->execute([$tag_name]);
                    $tag = $stmt->fetch();
                    
                    if ($tag) {
                        // Etiket zaten var, mevcut ID'yi kullan
                        $tag_id = $tag['id'];
                    } else {
                        // Yeni etiket oluştur
                        $stmt = $pdo->prepare("INSERT INTO tags (name) VALUES (?)");
                        $stmt->execute([$tag_name]);
                        $tag_id = $pdo->lastInsertId();
                    }
                    
                    // Yazı-etiket ilişkisini kontrol et ve ekle
                    $stmt = $pdo->prepare("
                        INSERT IGNORE INTO post_tags (post_id, tag_id) 
                        VALUES (?, ?)
                    ");
                    $stmt->execute([$post_id, $tag_id]);
                }
            }
        }
        
        $_SESSION['success_message'] = 'Yazı başarıyla oluşturuldu.';
        header('Location: view_post.php?id=' . $post_id);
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
    <title>Yeni Yazı Oluştur</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- CKEditor 5 -->
    <script src="https://cdn.ckeditor.com/ckeditor5/40.0.0/classic/ckeditor.js"></script>
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .ck-editor__editable {
            min-height: 400px;
        }
    </style>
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
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title mb-0">Yeni Yazı Oluştur</h3>
                    </div>
                    <div class="card-body">
                        <?php if (isset($_SESSION['error_message'])): ?>
                            <div class="alert alert-danger">
                                <?php 
                                echo $_SESSION['error_message'];
                                unset($_SESSION['error_message']);
                                ?>
                            </div>
                        <?php endif; ?>

                        <form action="create_post.php" method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label class="form-label">Başlık</label>
                                <input type="text" name="title" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Kategori</label>
                                <select name="category_id" class="form-select" required>
                                    <option value="">Kategori Seçin</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category['id']; ?>">
                                            <?php echo htmlspecialchars($category['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Kapak Resmi</label>
                                <input type="file" name="cover_image" class="form-control" accept="image/*">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">İçerik</label>
                                <textarea name="content" id="editor"></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Etiketler</label>
                                <input type="text" name="tags" class="form-control" 
                                       placeholder="Etiketleri virgülle ayırarak yazın">
                                <small class="text-muted">Örnek: teknoloji, yazılım, web</small>
                            </div>

                            <div class="d-flex justify-content-between">
                                <a href="my_posts.php" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left me-2"></i>Geri
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Yayınla
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        ClassicEditor
            .create(document.querySelector('#editor'), {
                toolbar: ['heading', '|', 'bold', 'italic', 'link', 'bulletedList', 'numberedList', '|', 'outdent', 'indent', '|', 'blockQuote', 'insertTable', 'undo', 'redo'],
                language: 'tr'
            })
            .catch(error => {
                console.error(error);
            });
    </script>
</body>
</html>