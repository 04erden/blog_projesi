<?php
require_once 'config/database.php';

// Örnek kategoriler
$categories = [
    'Teknoloji',
    'Yazılım',
    'Web Geliştirme',
    'Mobil Uygulama',
    'Yapay Zeka',
    'Siber Güvenlik',
    'Veri Bilimi',
    'Dijital Pazarlama',
    'Tasarım',
    'Kişisel Gelişim'
];

function createSlug($str) {
    $str = mb_strtolower($str, 'UTF-8');
    $str = str_replace(
        ['ı', 'ğ', 'ü', 'ş', 'ö', 'ç'],
        ['i', 'g', 'u', 's', 'o', 'c'],
        $str
    );
    $str = preg_replace('/[^a-z0-9]/', '-', $str);
    $str = preg_replace('/-+/', '-', $str);
    return trim($str, '-');
}

try {
    $pdo->beginTransaction();
    
    // Kategorileri ekle
    $stmt = $pdo->prepare("INSERT INTO categories (name, slug, created_at) VALUES (?, ?, NOW())");
    
    foreach ($categories as $category) {
        $stmt->execute([$category, createSlug($category)]);
    }
    
    $pdo->commit();
    echo "Kategoriler başarıyla eklendi.";
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo "Hata: " . $e->getMessage();
}
?>