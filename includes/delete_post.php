<?php
session_start();
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Giriş yapmalısınız.']);
    exit;
}

if (!isset($_POST['post_id'])) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek.']);
    exit;
}

$post_id = (int)$_POST['post_id'];
$user_id = $_SESSION['user_id'];

try {
    // Yazının sahibi kontrolü
    $stmt = $pdo->prepare("SELECT user_id FROM posts WHERE id = ?");
    $stmt->execute([$post_id]);
    $post = $stmt->fetch();
    
    if (!$post) {
        echo json_encode(['success' => false, 'message' => 'Yazı bulunamadı.']);
        exit;
    }
    
    // Sadece yazının sahibi veya admin silebilir
    if ($post['user_id'] != $user_id && $_SESSION['role'] != 'admin') {
        echo json_encode(['success' => false, 'message' => 'Bu yazıyı silme yetkiniz yok.']);
        exit;
    }
    
    // Yazıyı sil (CASCADE DELETE ile ilişkili veriler de silinir)
    $stmt = $pdo->prepare("DELETE FROM posts WHERE id = ?");
    $stmt->execute([$post_id]);
    
    echo json_encode(['success' => true, 'message' => 'Yazı başarıyla silindi.']);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
