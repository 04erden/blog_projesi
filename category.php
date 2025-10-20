<?php
session_start();
require_once 'config/database.php';

if (!isset($_GET['slug'])) {
    header('Location: categories.php');
    exit;
}

$slug = $_GET['slug'];

// Kategori bilgilerini getir
$stmt = $pdo->prepare("SELECT * FROM categories WHERE slug = ?");
$stmt->execute([$slug]);
$category = $stmt->fetch();

if (!$category) {
    header('Location: categories.php');
    exit;
}

// Kategorideki yazıları getir
$stmt = $pdo->prepare("
    SELECT posts.*, 
           users.username, 
           users.avatar,
           (SELECT COUNT(*) FROM post_likes WHERE post_id = posts.id) as like_count,
           (SELECT COUNT(*) FROM comments WHERE post_id = posts.id) as comment_count
    FROM posts 
    JOIN users ON posts.user_id = users.id
    WHERE posts.category_id = ? AND posts.status = 'published'
    ORDER BY posts.created_at DESC
");
$stmt->execute([$category['id']]);
$posts = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($category['name']); ?> - Blog</title>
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
        <div class="row mb-4">
            <div class="col-12">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="index.php">Ana Sayfa</a></li>
                        <li class="breadcrumb-item"><a href="categories.php">Kategoriler</a></li>
                        <li class="breadcrumb-item active"><?php echo htmlspecialchars($category['name']); ?></li>
                    </ol>
                </nav>

                <h2 class="mb-3">
                    <i class="fas fa-folder me-2"></i>
                    <?php echo htmlspecialchars($category['name']); ?>
                </h2>

                <?php if (!empty($category['description'])): ?>
                    <p class="lead text-muted">
                        <?php echo htmlspecialchars($category['description']); ?>
                    </p>
                <?php endif; ?>
            </div>
        </div>

        <div class="row">
            <?php if (empty($posts)): ?>
                <div class="col-12">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        Bu kategoride henüz yazı yok.
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($posts as $post): ?>
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="post-card fade-in">
                            <img src="<?php echo !empty($post['cover_image']) ? $post['cover_image'] : 'assets/img/default-cover.jpg'; ?>" 
                                 class="card-img-top" alt="<?php echo htmlspecialchars($post['title']); ?>">
                            <div class="card-body">
                                <h5 class="post-title"><?php echo htmlspecialchars($post['title']); ?></h5>
                                <div class="post-meta">
                                    <img src="<?php echo !empty($post['avatar']) ? $post['avatar'] : 'assets/img/default-avatar.png'; ?>" 
                                         class="rounded-circle me-2" width="24" height="24" alt="Avatar">
                                    <span><?php echo htmlspecialchars($post['username']); ?></span>
                                    <span class="mx-2">•</span>
                                    <span><?php echo date('d.m.Y', strtotime($post['created_at'])); ?></span>
                                </div>
                                <p class="card-text">
                                    <?php 
                                    $content = strip_tags($post['content']);
                                    echo strlen($content) > 150 ? substr($content, 0, 150) . '...' : $content;
                                    ?>
                                </p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="post-stats">
                                        <span class="me-3">
                                            <i class="far fa-heart"></i> <?php echo $post['like_count']; ?>
                                        </span>
                                        <span>
                                            <i class="far fa-comment"></i> <?php echo $post['comment_count']; ?>
                                        </span>
                                    </div>
                                    <a href="view_post.php?id=<?php echo $post['id']; ?>" class="btn btn-outline-primary btn-sm">
                                        Devamını Oku
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>