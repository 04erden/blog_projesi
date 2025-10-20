<?php
session_start();
require_once '../config/databese.php';

// Admin kontrolü
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

// Etiket ekleme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_tag'])) {
    try {
        $name = trim($_POST['name']);
        $slug = strtolower(str_replace(' ', '-', $name));
        
        $stmt = $pdo->prepare("INSERT INTO tags (name, slug) VALUES (?, ?)");
        $stmt->execute([$name, $slug]);
        
        $_SESSION['success_message'] = 'Etiket başarıyla eklendi.';
        header('Location: tags.php');
        exit;
    } catch (PDOException $e) {
        $_SESSION['error_message'] = 'Etiket eklenirken bir hata oluştu.';
    }
}

// Etiket silme
if (isset($_GET['delete'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM tags WHERE id = ?");
        $stmt->execute([$_GET['delete']]);
        
        $_SESSION['success_message'] = 'Etiket başarıyla silindi.';
        header('Location: tags.php');
        exit;
    } catch (PDOException $e) {
        $_SESSION['error_message'] = 'Etiket silinirken bir hata oluştu.';
    }
}

// Etiketleri getir
$stmt = $pdo->query("
    SELECT tags.*, COUNT(post_tags.post_id) as post_count 
    FROM tags 
    LEFT JOIN post_tags ON tags.id = post_tags.tag_id 
    GROUP BY tags.id 
    ORDER BY tags.name
");
$tags = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Etiket Yönetimi - Admin Paneli</title>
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
                        <h5 class="mb-0">Etiketler</h5>
                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addTagModal">
                            <i class="fas fa-plus"></i> Yeni Etiket
                        </button>
                    </div>
                    <div class="card-body">
                        <?php if (empty($tags)): ?>
                            <div class="alert alert-info">
                                Henüz hiç etiket eklenmemiş.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Etiket Adı</th>
                                            <th>Slug</th>
                                            <th>Yazı Sayısı</th>
                                            <th>Oluşturulma Tarihi</th>
                                            <th>İşlemler</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($tags as $tag): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($tag['name']); ?></td>
                                                <td><?php echo htmlspecialchars($tag['slug']); ?></td>
                                                <td><?php echo $tag['post_count']; ?></td>
                                                <td><?php echo date('d.m.Y', strtotime($tag['created_at'])); ?></td>
                                                <td>
                                                    <button class="btn btn-sm btn-outline-primary me-1" 
                                                            onclick="editTag(<?php echo $tag['id']; ?>)">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <?php if ($tag['post_count'] == 0): ?>
                                                        <button class="btn btn-sm btn-outline-danger" 
                                                                onclick="deleteTag(<?php echo $tag['id']; ?>)">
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

    <!-- Etiket Ekleme Modal -->
    <div class="modal fade" id="addTagModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="tags.php" method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Yeni Etiket Ekle</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Etiket Adı</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                        <button type="submit" name="add_tag" class="btn btn-primary">Ekle</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function deleteTag(id) {
            if (confirm('Bu etiketi silmek istediğinize emin misiniz?')) {
                window.location.href = 'tags.php?delete=' + id;
            }
        }

        function editTag(id) {
            // AJAX ile etiket bilgilerini getir ve düzenleme modalını aç
            fetch('ajax/get_tag.php?id=' + id)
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
