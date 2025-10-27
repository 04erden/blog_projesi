<?php
session_start();
require_once '../config/database.php';

// Admin kontrolü kullanıcı oturum açmiş olmalı kayıt olacak sonar giriş yapabilir.
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

// Kategori ekleme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    try {
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $slug = strtolower(str_replace(' ', '-', $name));
        
        $stmt = $pdo->prepare("INSERT INTO categories (name, slug, description) VALUES (?, ?, ?)");
        $stmt->execute([$name, $slug, $description]);
        
        $_SESSION['success_message'] = 'Kategori başarıyla eklendi.';
        header('Location: categories.php');
        exit;
    } catch (PDOException $e) {
        $_SESSION['error_message'] = 'Kategori eklenirken bir hata oluştu.';
    }
}

// Kategori silme
if (isset($_GET['delete'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->execute([$_GET['delete']]);
        
        $_SESSION['success_message'] = 'Kategori başarıyla silindi.';
        header('Location: categories.php');
        exit;
    } catch (PDOException $e) {
        $_SESSION['error_message'] = 'Kategori silinirken bir hata oluştu.';
    }
}

// Kategorileri getir 
$stmt = $pdo->query("
    SELECT categories.*, COUNT(posts.id) as post_count 
    FROM categories 
    LEFT JOIN posts ON categories.id = posts.category_id 
    GROUP BY categories.id 
    ORDER BY categories.name
");
$categories = $stmt->fetchAll();//Bu metot, çalıştırılan sorgu sonucu elde edilen tüm satırları (kayıtları) alır.
?>
<!DOCTYPE html>
<html lang="tr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kategori Yönetimi - Admin Paneli</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="container py-5">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3">
                <?php include 'sidebar.php'; ?>
            </div>

            <!-- Ana İçerik -->
            <div class="col-md-9">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Kategoriler</h5>
                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                            <i class="fas fa-plus"></i> Yeni Kategori
                        </button>
                    </div>
                    <div class="card-body">
                        <?php if (empty($categories)): ?>
                            <div class="alert alert-info">
                                Henüz hiç kategori eklenmemiş.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Kategori Adı</th>
                                            <th>Slug</th>
                                            <th>Yazı Sayısı</th>
                                            <th>Oluşturulma Tarihi</th>
                                            <th>İşlemler</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($categories as $category): ?>
                                            <tr>
                                                <td>
                                                    <span class="fw-medium"><?php echo htmlspecialchars($category['name']); ?></span>
                                                    <?php if (!empty($category['description'])): ?>
                                                        <br>
                                                        <small class="text-muted"><?php echo htmlspecialchars($category['description']); ?></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($category['slug']); ?></td>
                                                <td><?php echo $category['post_count']; ?></td>
                                                <td><?php echo date('d.m.Y', strtotime($category['created_at'])); ?></td>
                                                <td>
                                                    <button class="btn btn-sm btn-outline-primary me-1" 
                                                            onclick="editCategory(<?php echo $category['id']; ?>)">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <?php if ($category['post_count'] == 0): ?>
                                                        <button class="btn btn-sm btn-outline-danger" 
                                                                onclick="deleteCategory(<?php echo $category['id']; ?>)">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Kategori Ekleme Modal -->
    <div class="modal fade" id="addCategoryModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="categories.php" method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Yeni Kategori Ekle</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Kategori Adı</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Açıklama</label>
                            <textarea name="description" class="form-control" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                        <button type="submit" name="add_category" class="btn btn-primary">Ekle</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function deleteCategory(id) {
            if (confirm('Bu kategoriyi silmek istediğinize emin misiniz?')) {
                window.location.href = 'categories.php?delete=' + id;
            }
        }

        function editCategory(id) {
            // AJAX ile kategori bilgilerini getir ve düzenleme modalını aç
            fetch('ajax/get_category.php?id=' + id)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Modal içeriğini doldur ve göster
                        // Bu kısmı daha sonra implement edeceğiz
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
