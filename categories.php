<?php
session_start();
require_once 'config/database.php';

// Tüm kategorileri getir
$stmt = $pdo->prepare("
    SELECT categories.*,
           COUNT(posts.id) as post_count
    FROM categories
    LEFT JOIN posts ON categories.id = posts.category_id
    WHERE posts.status = 'published' OR posts.id IS NULL
    GROUP BY categories.id
    ORDER BY categories.name
");
$stmt->execute();
$categories = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kategoriler - Blog</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .category-card {
            transition: transform 0.3s ease;
        }
        .category-card:hover {
            transform: translateY(-5px);
        }
        .category-icon {
            font-size: 2rem;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="container py-5">
        <h2 class="mb-4">
            <i class="fas fa-folder me-2"></i>
            Kategoriler
        </h2>

        <div class="row">
            <?php if (empty($categories)): ?>
                <div class="col-12">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        Henüz hiç kategori yok.
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($categories as $category): ?>
                    <div class="col-md-6 col-lg-4 mb-4">
                        <a href="category.php?slug=<?php echo $category['slug']; ?>" 
                           class="text-decoration-none">
                            <div class="card category-card h-100">
                                <div class="card-body text-center">
                                    <div class="category-icon text-primary">
                                        <i class="fas fa-folder-open"></i>
                                    </div>
                                    <h5 class="card-title"><?php echo htmlspecialchars($category['name']); ?></h5>
                                    <?php if (!empty($category['description'])): ?>
                                        <p class="card-text text-muted">
                                            <?php echo htmlspecialchars($category['description']); ?>
                                        </p>
                                    <?php endif; ?>
                                    <div class="mt-3">
                                        <span class="badge bg-primary">
                                            <?php echo $category['post_count']; ?> yazı
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
