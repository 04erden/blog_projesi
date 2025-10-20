<?php
session_start();
require_once 'config/database.php';

// En popüler yazıları getir (beğeni + yorum + görüntülenme sayısına göre)
$stmt = $pdo->prepare("
    SELECT posts.*, 
           users.username, 
           users.avatar,
           categories.name as category_name,
           categories.slug as category_slug,
           (SELECT COUNT(*) FROM post_likes WHERE post_id = posts.id) as like_count,
           (SELECT COUNT(*) FROM comments WHERE post_id = posts.id) as comment_count
    FROM posts 
    JOIN users ON posts.user_id = users.id
    LEFT JOIN categories ON posts.category_id = categories.id
    WHERE posts.status = 'published'
    ORDER BY (
        posts.views * 0.4 + 
        (SELECT COUNT(*) FROM post_likes WHERE post_id = posts.id) * 0.4 +
        (SELECT COUNT(*) FROM comments WHERE post_id = posts.id) * 0.2
    ) DESC
    LIMIT 12
");
$stmt->execute();
$posts = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="tr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Popüler Yazılar - Blog</title>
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
        <h2 class="mb-4">
            <i class="fas fa-fire me-2"></i>
            Popüler Yazılar
        </h2>

        <div class="row">
            <?php if (empty($posts)): ?>
                <div class="col-12">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        Henüz hiç yazı yok.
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
                                        <span class="me-3">
                                            <i class="far fa-comment"></i> <?php echo $post['comment_count']; ?>
                                        </span>
                                        <span>
                                            <i class="far fa-eye"></i> <?php echo $post['views']; ?>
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

</body>
</html>