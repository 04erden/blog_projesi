<?php
session_start();
require_once 'config/database.php';

$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$posts = [];

if (!empty($search)) {
    // Yazıları ara
    $stmt = $pdo->prepare("
        SELECT posts.*, 
               users.username, 
               users.avatar,
               categories.name as category_name,
               categories.slug as category_slug,
               (SELECT COUNT(*) FROM post_likes WHERE post_id = posts.id) as like_count,
               (SELECT COUNT(*) FROM comments WHERE post_id = posts.id) as comment_count,
               MATCH(posts.title, posts.content) AGAINST(? IN BOOLEAN MODE) as relevance
        FROM posts 
        JOIN users ON posts.user_id = users.id
        LEFT JOIN categories ON posts.category_id = categories.id
        WHERE MATCH(posts.title, posts.content) AGAINST(? IN BOOLEAN MODE)
        AND posts.status = 'published'
        ORDER BY relevance DESC
    ");
    $stmt->execute([$search, $search]);
    $posts = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="tr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo !empty($search) ? htmlspecialchars($search) . ' - Arama' : 'Arama'; ?> - Blog</title>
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
        <div class="row justify-content-center mb-5">
            <div class="col-md-8">
                <form action="search.php" method="GET" class="search-form">
                    <div class="input-group input-group-lg">
                        <input type="text" name="q" class="form-control" 
                               placeholder="Ne aramak istersiniz?" 
                               value="<?php echo htmlspecialchars($search); ?>" required>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Ara
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <?php if (!empty($search)): ?>
            <div class="row">
                <div class="col-12">
                    <h2 class="mb-4">
                        "<?php echo htmlspecialchars($search); ?>" için arama sonuçları
                        <small class="text-muted">(<?php echo count($posts); ?> sonuç)</small>
                    </h2>
                </div>
            </div>

            <div class="row">
                <?php if (empty($posts)): ?>
                    <div class="col-12">
                        <div class="alert alert-info">
                            Aramanızla eşleşen sonuç bulunamadı.
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($posts as $post): ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="post-card fade-in">
                                <?php if (!empty($post['cover_image'])): ?>
                                    <img src="<?php echo $post['cover_image']; ?>" 
                                         class="card-img-top" alt="<?php echo htmlspecialchars($post['title']); ?>">
                                <?php endif; ?>
                                <div class="card-body">
                                    <h5 class="post-title"><?php echo htmlspecialchars($post['title']); ?></h5>
                                    <div class="post-meta">
                                        <img src="<?php echo !empty($post['avatar']) ? $post['avatar'] : 'assets/img/default-avatar.svg'; ?>" 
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
        <?php endif; ?>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
