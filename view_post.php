<?php
session_start();
require_once 'config/database.php';

// Post ID'sini al
$post_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$post_id) {
    header('Location: index.php');
    exit;
}

// Yazıyı getir
$stmt = $pdo->prepare("
    SELECT posts.*, 
           users.username, users.avatar,
           categories.name as category_name, categories.slug as category_slug,
           COUNT(DISTINCT post_likes.user_id) as like_count
    FROM posts 
    JOIN users ON posts.user_id = users.id
    JOIN categories ON posts.category_id = categories.id
    LEFT JOIN post_likes ON posts.id = post_likes.post_id
    WHERE posts.id = ?
    GROUP BY posts.id
");
$stmt->execute([$post_id]);
$post = $stmt->fetch();

if (!$post) {
    header('Location: index.php');
    exit;
}

// Görüntülenme sayısını artır
if (!isset($_SESSION['viewed_posts'][$post_id])) {
    $stmt = $pdo->prepare("UPDATE posts SET views = views + 1 WHERE id = ?");
    $stmt->execute([$post_id]);
    $_SESSION['viewed_posts'][$post_id] = true;
}

// Yorumları getir
$stmt = $pdo->prepare("
    SELECT comments.*, 
           users.username, users.avatar,
           COUNT(DISTINCT comment_likes.user_id) as like_count
    FROM comments
    JOIN users ON comments.user_id = users.id
    LEFT JOIN comment_likes ON comments.id = comment_likes.comment_id
    WHERE comments.post_id = ? AND comments.parent_id IS NULL
    GROUP BY comments.id
    ORDER BY comments.created_at DESC
");
$stmt->execute([$post_id]);
$comments = $stmt->fetchAll();

// Etiketleri getir
$stmt = $pdo->prepare("
    SELECT tags.name, tags.slug
    FROM post_tags
    JOIN tags ON post_tags.tag_id = tags.id
    WHERE post_tags.post_id = ?
");
$stmt->execute([$post_id]);
$tags = $stmt->fetchAll();

// Beğeni durumunu kontrol et
$is_liked = false;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM post_likes 
        WHERE post_id = ? AND user_id = ?
    ");
    $stmt->execute([$post_id, $_SESSION['user_id']]);
    $is_liked = $stmt->fetchColumn() > 0;
}

// Yorum ekleme işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_comment'])) {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }

    try {
        $stmt = $pdo->prepare("
            INSERT INTO comments (post_id, user_id, content, created_at)
            VALUES (?, ?, ?, NOW())
        ");
        
        $stmt->execute([
            $post_id,
            $_SESSION['user_id'],
            $_POST['comment']
        ]);
        
        header('Location: view_post.php?id=' . $post_id . '#comments');
        exit;
        
    } catch (Exception $e) {
        $_SESSION['error_message'] = 'Yorum eklenirken bir hata oluştu.';
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($post['title']); ?></title>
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
        <div class="row">
            <!-- Ana İçerik -->
            <div class="col-lg-8">
                <!-- Yazı Başlığı -->
                <h1 class="mb-4"><?php echo htmlspecialchars($post['title']); ?></h1>

                <!-- Yazar Bilgisi ve Meta -->
                <div class="d-flex align-items-center mb-4">
                    <img src="<?php echo !empty($post['avatar']) ? $post['avatar'] : 'assets/img/default-avatar.svg'; ?>" 
                         class="rounded-circle me-2" width="40" height="40" alt="Avatar">
                    <div>
                        <div class="fw-bold"><?php echo htmlspecialchars($post['username']); ?></div>
                        <div class="text-muted">
                            <small>
                                <i class="far fa-calendar me-1"></i>
                                <?php echo date('d.m.Y H:i', strtotime($post['created_at'])); ?>
                                <span class="mx-2">•</span>
                                <i class="far fa-eye me-1"></i><?php echo $post['views']; ?> görüntülenme
                                <span class="mx-2">•</span>
                                <i class="far fa-heart me-1"></i><?php echo $post['like_count']; ?> beğeni
                            </small>
                        </div>
                    </div>
                </div>

                <!-- Kapak Resmi -->
                <?php if (!empty($post['cover_image'])): ?>
                    <img src="<?php echo $post['cover_image']; ?>" 
                         class="img-fluid rounded mb-4" 
                         alt="<?php echo htmlspecialchars($post['title']); ?>">
                <?php endif; ?>

                <!-- İçerik -->
                <div class="post-content mb-4">
                    <?php echo $post['content']; ?>
                </div>

                <!-- Etiketler -->
                <?php if (!empty($tags)): ?>
                    <div class="mb-4">
                        <?php foreach ($tags as $tag): ?>
                            <a href="tag.php?slug=<?php echo $tag['slug']; ?>" 
                               class="btn btn-sm btn-outline-secondary me-2 mb-2">
                                #<?php echo htmlspecialchars($tag['name']); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Beğen/Paylaş -->
                <div class="d-flex align-items-center mb-5">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <button class="btn <?php echo $is_liked ? 'btn-danger' : 'btn-outline-danger'; ?> me-3" 
                                onclick="likePost(<?php echo $post_id; ?>)">
                            <i class="far fa-heart me-2"></i>Beğen
                        </button>
                    <?php endif; ?>
                    <button class="btn btn-outline-primary" onclick="sharePost()">
                        <i class="fas fa-share-alt me-2"></i>Paylaş
                    </button>
                </div>

                <!-- Yorumlar -->
                <div id="comments">
                    <h3 class="mb-4">Yorumlar (<?php echo count($comments); ?>)</h3>

                    <?php if (isset($_SESSION['user_id'])): ?>
                        <form action="view_post.php?id=<?php echo $post_id; ?>" method="POST" class="mb-4">
                            <div class="mb-3">
                                <textarea name="comment" class="form-control" rows="3" 
                                          placeholder="Yorumunuzu yazın..." required></textarea>
                            </div>
                            <button type="submit" name="add_comment" class="btn btn-primary">
                                <i class="far fa-comment me-2"></i>Yorum Yap
                            </button>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-info">
                            Yorum yapmak için <a href="login.php">giriş yapın</a>.
                        </div>
                    <?php endif; ?>

                    <?php foreach ($comments as $comment): ?>
                        <div class="comment mb-4">
                            <div class="d-flex">
                                <img src="<?php echo !empty($comment['avatar']) ? $comment['avatar'] : 'assets/img/default-avatar.svg'; ?>" 
                                     class="rounded-circle me-3" width="40" height="40" alt="Avatar">
                                <div class="flex-grow-1">
                                    <div class="d-flex align-items-center mb-2">
                                        <h6 class="mb-0 me-2"><?php echo htmlspecialchars($comment['username']); ?></h6>
                                        <small class="text-muted">
                                            <?php echo date('d.m.Y H:i', strtotime($comment['created_at'])); ?>
                                        </small>
                                    </div>
                                    <p class="mb-2"><?php echo nl2br(htmlspecialchars($comment['content'])); ?></p>
                                    <div class="d-flex align-items-center">
                                        <button class="btn btn-sm btn-link text-muted me-3" 
                                                onclick="likeComment(<?php echo $comment['id']; ?>)">
                                            <i class="far fa-heart me-1"></i><?php echo $comment['like_count']; ?>
                                        </button>
                                        <button class="btn btn-sm btn-link text-muted" 
                                                onclick="replyComment(<?php echo $comment['id']; ?>)">
                                            <i class="far fa-comment me-1"></i>Yanıtla
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Yan Panel -->
            <div class="col-lg-4">
                <!-- Kategori -->
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title">Kategori</h5>
                        <a href="category.php?slug=<?php echo $post['category_slug']; ?>" 
                           class="btn btn-outline-primary">
                            <?php echo htmlspecialchars($post['category_name']); ?>
                        </a>
                    </div>
                </div>

                <!-- Yazar Hakkında -->
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title">Yazar Hakkında</h5>
                        <div class="d-flex align-items-center mb-3">
                            <img src="<?php echo !empty($post['avatar']) ? $post['avatar'] : 'assets/img/default-avatar.svg'; ?>" 
                                 class="rounded-circle me-3" width="64" height="64" alt="Avatar">
                            <div>
                                <h6 class="mb-1"><?php echo htmlspecialchars($post['username']); ?></h6>
                                <a href="profile.php?id=<?php echo $post['user_id']; ?>" 
                                   class="btn btn-sm btn-outline-primary">
                                    Profili Görüntüle
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Benzer Yazılar -->
                <?php
                $stmt = $pdo->prepare("
                    SELECT posts.*, users.username,
                           COUNT(DISTINCT post_likes.user_id) as like_count
                    FROM posts 
                    JOIN users ON posts.user_id = users.id
                    LEFT JOIN post_likes ON posts.id = post_likes.post_id
                    WHERE posts.category_id = ? AND posts.id != ?
                    GROUP BY posts.id
                    ORDER BY posts.created_at DESC
                    LIMIT 3
                ");
                $stmt->execute([$post['category_id'], $post_id]);
                $similar_posts = $stmt->fetchAll();
                ?>

                <?php if (!empty($similar_posts)): ?>
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Benzer Yazılar</h5>
                            <?php foreach ($similar_posts as $similar): ?>
                                <div class="mb-3">
                                    <a href="view_post.php?id=<?php echo $similar['id']; ?>" 
                                       class="text-decoration-none">
                                        <h6 class="mb-1"><?php echo htmlspecialchars($similar['title']); ?></h6>
                                    </a>
                                    <small class="text-muted">
                                        <?php echo htmlspecialchars($similar['username']); ?> •
                                        <?php echo date('d.m.Y', strtotime($similar['created_at'])); ?>
                                    </small>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Beğenme işlemi
        function likePost(postId) {
            fetch('includes/like_post.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'post_id=' + postId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Bir hata oluştu.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Bir hata oluştu.');
            });
        }

        // Paylaşma işlemi
        function sharePost() {
            if (navigator.share) {
                navigator.share({
                    title: '<?php echo htmlspecialchars($post['title']); ?>',
                    url: window.location.href
                });
            } else {
                // Kopyala butonu göster
                const url = window.location.href;
                navigator.clipboard.writeText(url).then(() => {
                    alert('Bağlantı kopyalandı!');
                });
            }
        }

        // Yorum beğenme
        function likeComment(commentId) {
            fetch('includes/like_comment.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'comment_id=' + commentId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Bir hata oluştu.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Bir hata oluştu.');
            });
        }

        // Yoruma yanıt verme
        function replyComment(commentId) {
            const textarea = document.querySelector('textarea[name="comment"]');
            textarea.focus();
            textarea.value = `@${commentId} `;
        }
    </script>
</body>
</html>