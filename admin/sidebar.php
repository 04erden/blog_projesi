<div class="list-group">
    <a href="dashboard.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : ''; ?>">
        <i class="fas fa-tachometer-alt me-2"></i> Dashboard
    </a>
    <a href="posts.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF']) === 'posts.php' ? 'active' : ''; ?>">
        <i class="fas fa-file-alt me-2"></i> Yazılar
    </a>
    <a href="categories.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF']) === 'categories.php' ? 'active' : ''; ?>">
        <i class="fas fa-folder me-2"></i> Kategoriler
    </a>
    <a href="tags.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF']) === 'tags.php' ? 'active' : ''; ?>">
        <i class="fas fa-tags me-2"></i> Etiketler
    </a>
    <a href="users.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF']) === 'users.php' ? 'active' : ''; ?>">
        <i class="fas fa-users me-2"></i> Kullanıcılar
    </a>
    <a href="comments.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF']) === 'comments.php' ? 'active' : ''; ?>">
        <i class="fas fa-comments me-2"></i> Yorumlar
    </a>
    <a href="media.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF']) === 'media.php' ? 'active' : ''; ?>">
        <i class="fas fa-images me-2"></i> Medya
    </a>
    <a href="settings.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF']) === 'settings.php' ? 'active' : ''; ?>">
        <i class="fas fa-cog me-2"></i> Ayarlar
    </a>
</div>
