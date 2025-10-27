<nav class="navbar navbar-expand-lg sticky-top">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <i class="fas fa-blog"></i> Blog Platformu
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="categories.php">Kategoriler</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="popular.php">Popüler</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="latest.php">En Yeni</a>
                </li>
            </ul>
            <div class="d-flex align-items-center">
                <button onclick="toggleTheme()" class="btn btn-outline-primary me-2">
                    <i class="fas fa-moon" id="themeIcon"></i>
                </button>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php
                    // Kullanıcının avatar bilgisini çek
                    $stmt = $pdo->prepare("SELECT avatar FROM users WHERE id = ?");
                    $stmt->execute([$_SESSION['user_id']]);
                    $user_avatar = $stmt->fetchColumn();
                    ?>
                    <div class="dropdown">
                        <button class="btn btn-link text-decoration-none dropdown-toggle" type="button" id="userDropdown" data-bs-toggle="dropdown">
                            <img src="<?php echo !empty($user_avatar) ? $user_avatar : 'assets/img/default-avatar.svg'; ?>" 
                                 class="rounded-circle me-2" width="32" height="32" alt="Avatar">
                            <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="profile.php">
                                <i class="fas fa-user me-2"></i>Profilim
                            </a></li>
                            <li><a class="dropdown-item" href="create_post.php">
                                <i class="fas fa-edit me-2"></i>Yeni Yazı
                            </a></li>
                            <li><a class="dropdown-item" href="my_posts.php">
                                <i class="fas fa-list me-2"></i>Yazılarım
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="settings.php">
                                <i class="fas fa-cog me-2"></i>Ayarlar
                            </a></li>
                            <li><a class="dropdown-item text-danger" href="logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i>Çıkış
                            </a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a href="login.php" class="btn btn-outline-primary me-2">Giriş</a>
                    <a href="register.php" class="btn btn-primary">Kayıt Ol</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<script>
function toggleTheme() {
    const html = document.documentElement;
    const icon = document.getElementById('themeIcon');
    
    if (html.getAttribute('data-bs-theme') === 'dark') {
        html.setAttribute('data-bs-theme', 'light');
        icon.classList.remove('fa-sun');
        icon.classList.add('fa-moon');
        localStorage.setItem('theme', 'light');
    } else {
        html.setAttribute('data-bs-theme', 'dark');
        icon.classList.remove('fa-moon');
        icon.classList.add('fa-sun');
        localStorage.setItem('theme', 'dark');
    }
}

// Sayfa yüklendiğinde tema tercihini kontrol et
document.addEventListener('DOMContentLoaded', () => {
    const savedTheme = localStorage.getItem('theme') || 'light';
    const html = document.documentElement;
    const icon = document.getElementById('themeIcon');
    
    html.setAttribute('data-bs-theme', savedTheme);
    if (savedTheme === 'dark') {
        icon.classList.remove('fa-moon');
        icon.classList.add('fa-sun');
    } else {
        icon.classList.remove('fa-sun');
        icon.classList.add('fa-moon');
    }
});
</script>