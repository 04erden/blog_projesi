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
$following_id = $data['user_id'] ?? null;

if (!$following_id) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz kullanıcı.']);
    exit;
}

try {
    // Mevcut takip durumunu kontrol et
    $stmt = $pdo->prepare("SELECT * FROM follows WHERE follower_id = ? AND following_id = ?");
    $stmt->execute([$_SESSION['user_id'], $following_id]);
    $existing = $stmt->fetch();

    if ($existing) {
        // Takibi bırak
        $stmt = $pdo->prepare("DELETE FROM follows WHERE follower_id = ? AND following_id = ?");
        $stmt->execute([$_SESSION['user_id'], $following_id]);
        
        // Bildirimi sil
        $stmt = $pdo->prepare("DELETE FROM notifications WHERE user_id = ? AND type = 'follow' AND related_id = ?");
        $stmt->execute([$following_id, $_SESSION['user_id']]);
    } else {
        // Takip et
        $stmt = $pdo->prepare("INSERT INTO follows (follower_id, following_id) VALUES (?, ?)");
        $stmt->execute([$_SESSION['user_id'], $following_id]);
        
        // Bildirim oluştur
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, type, related_id, message) 
            VALUES (?, 'follow', ?, ?)
        ");
        $stmt->execute([
            $following_id,
            $_SESSION['user_id'],
            $_SESSION['username'] . ' sizi takip etmeye başladı.'
        ]);
    }

    echo json_encode(['success' => true]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Bir hata oluştu.']);
}
?>
