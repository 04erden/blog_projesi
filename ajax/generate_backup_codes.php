<?php
session_start();
require_once '../config/databese.php';

// Kullanıcı girişi kontrolü
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Oturum açmanız gerekiyor.']);
    exit;
}

try {
    // Kullanıcı kontrolü
    $stmt = $pdo->prepare("SELECT two_factor_enabled FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    if (!$user['two_factor_enabled']) {
        throw new Exception('İki faktörlü doğrulama etkin değil.');
    }
    
    // 8 adet yedek kod oluştur
    $backup_codes = [];
    for ($i = 0; $i < 8; $i++) {
        $backup_codes[] = strtoupper(bin2hex(random_bytes(4)));
    }
    
    // Kodları veritabanına kaydet (hash'lenmiş olarak)
    $stmt = $pdo->prepare("
        INSERT INTO backup_codes (user_id, code, used) 
        VALUES (?, ?, 0)
    ");
    
    foreach ($backup_codes as $code) {
        $hash = password_hash($code, PASSWORD_DEFAULT);
        $stmt->execute([$_SESSION['user_id'], $hash]);
    }
    
    echo json_encode(['success' => true, 'codes' => $backup_codes]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
