<?php
session_start();
require_once '../config/databese.php';

// POST verilerini al
$data = json_decode(file_get_contents('php://input'), true);
$post_id = $data['post_id'] ?? null;
$platform = $data['platform'] ?? null;

if (!$post_id || !$platform) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek.']);
    exit;
}

try {
    // Yazı bilgilerini getir
    $stmt = $pdo->prepare("
        SELECT title, SUBSTRING(content, 1, 200) as excerpt 
        FROM posts 
        WHERE id = ?
    ");
    $stmt->execute([$post_id]);
    $post = $stmt->fetch();
    
    if (!$post) {
        throw new Exception('Yazı bulunamadı.');
    }
    
    // Paylaşım URL'i
    $share_url = "http://" . $_SERVER['HTTP_HOST'] . "/blog_projesi/view_post.php?id=" . $post_id;
    
    // Platform'a göre paylaşım URL'i oluştur
    switch ($platform) {
        case 'facebook':
            $url = "https://www.facebook.com/sharer/sharer.php?u=" . urlencode($share_url);
            break;
            
        case 'twitter':
            $text = $post['title'] . "\n\n" . substr($post['excerpt'], 0, 100) . "...";
            $url = "https://twitter.com/intent/tweet?text=" . urlencode($text) . "&url=" . urlencode($share_url);
            break;
            
        case 'linkedin':
            $url = "https://www.linkedin.com/shareArticle?mini=true&url=" . urlencode($share_url) . 
                  "&title=" . urlencode($post['title']) . 
                  "&summary=" . urlencode($post['excerpt']);
            break;
            
        case 'whatsapp':
            $text = $post['title'] . "\n\n" . $share_url;
            $url = "https://api.whatsapp.com/send?text=" . urlencode($text);
            break;
            
        default:
            throw new Exception('Desteklenmeyen platform.');
    }
    
    // Paylaşım istatistiğini kaydet
    if (isset($_SESSION['user_id'])) {
        $stmt = $pdo->prepare("
            INSERT INTO post_shares (post_id, user_id, platform) 
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$post_id, $_SESSION['user_id'], $platform]);
    }
    
    echo json_encode([
        'success' => true,
        'url' => $url
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
