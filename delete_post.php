<?php
session_start();
require_once 'config/database.php';

// Giriş kontrolü
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// ID kontrolü
if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$post_id = $_GET['id'];

// Yazıyı sil (sadece kendi yazıları silebilir)
$stmt = $pdo->prepare("DELETE FROM posts WHERE id = ? AND user_id = ?");
$stmt->execute([$post_id, $_SESSION['user_id']]);

// Ana sayfaya yönlendir
header("Location: index.php");
exit();
?>