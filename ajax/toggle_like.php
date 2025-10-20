<?php
session_start();
require_once '../config/databese.php';

// Kullanıcı girişi kontrolü
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Oturum açmanız gerekiyor.']);
    exit;
}

// POST verilerini al
$data = json_decode(file_get_contents('php://input'), true);
$post_id = $data['post_id'] ?? null;

if (!$post_id) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz yazı.']);
    exit;
}

try {
    // Mevcut beğeni durumunu kontrol et
    $stmt = $pdo->prepare("SELECT * FROM post_likes WHERE post_id = ? AND user_id = ?");
    $stmt->execute([$post_id, $_SESSION['user_id']]);
    $existing = $stmt->fetch();
    
    $pdo->beginTransaction();
    
    if ($existing) {
        // Beğeniyi kaldır
        $stmt = $pdo->prepare("DELETE FROM post_likes WHERE post_id = ? AND user_id = ?");
        $stmt->execute([$post_id, $_SESSION['user_id']]);
        
        // Bildirimi sil
        $stmt = $pdo->prepare("
            DELETE FROM notifications 
            WHERE user_id = (SELECT user_id FROM posts WHERE id = ?) 
            AND type = 'like' 
            AND related_id = ? 
            AND created_by = ?
        ");
        $stmt->execute([$post_id, $post_id, $_SESSION['user_id']]);
        
        $action = 'unliked';
    } else {
        // Beğeni ekle
        $stmt = $pdo->prepare("INSERT INTO post_likes (post_id, user_id) VALUES (?, ?)");
        $stmt->execute([$post_id, $_SESSION['user_id']]);
        
        // Yazı sahibine bildirim gönder
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, type, related_id, message, created_by) 
            SELECT user_id, 'like', ?, ?, ? 
            FROM posts 
            WHERE id = ? AND user_id != ?
        ");
        $stmt->execute([
            $post_id,
            $_SESSION['username'] . ' yazınızı beğendi.',
            $_SESSION['user_id'],
            $post_id,
            $_SESSION['user_id']
        ]);
        
        $action = 'liked';
    }
    
    // Toplam beğeni sayısını getir
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM post_likes WHERE post_id = ?");
    $stmt->execute([$post_id]);
    $count = $stmt->fetch()['count'];
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'action' => $action,
        'count' => $count
    ]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
