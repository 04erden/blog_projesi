<?php
session_start();
require_once 'config/databese.php';

// Kullanıcı girişi kontrolü
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Dosya yükleme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['files'])) {
    try {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $max_size = 5 * 1024 * 1024; // 5MB
        $upload_path = 'uploads/media/';
        
        // Klasör yoksa oluştur
        if (!file_exists($upload_path)) {
            mkdir($upload_path, 0777, true);
        }
        
        $files = $_FILES['files'];
        $success_count = 0;
        $errors = [];
        
        for ($i = 0; $i < count($files['name']); $i++) {
            if ($files['error'][$i] === UPLOAD_ERR_OK) {
                $file_type = $files['type'][$i];
                $file_size = $files['size'][$i];
                $file_tmp = $files['tmp_name'][$i];
                $file_name = $files['name'][$i];
                
                // Dosya türü kontrolü
                if (!in_array($file_type, $allowed_types)) {
                    $errors[] = "$file_name: Desteklenmeyen dosya türü.";
                    continue;
                }
                
                // Dosya boyutu kontrolü
                if ($file_size > $max_size) {
                    $errors[] = "$file_name: Dosya boyutu çok büyük (max: 5MB).";
                    continue;
                }
                
                // Benzersiz dosya adı oluştur
                $ext = pathinfo($file_name, PATHINFO_EXTENSION);
                $new_name = uniqid() . '.' . $ext;
                $file_path = $upload_path . $new_name;
                
                // Dosyayı yükle
                if (move_uploaded_file($file_tmp, $file_path)) {
                    // Veritabanına kaydet
                    $stmt = $pdo->prepare("
                        INSERT INTO media (user_id, file_name, file_type, file_size, file_path) 
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $_SESSION['user_id'],
                        $file_name,
                        $file_type,
                        $file_size,
                        $file_path
                    ]);
                    
                    $success_count++;
                } else {
                    $errors[] = "$file_name: Dosya yükleme hatası.";
                }
            }
        }
        
        if ($success_count > 0) {
            $_SESSION['success_message'] = "$success_count dosya başarıyla yüklendi.";
        }
        
        if (!empty($errors)) {
            $_SESSION['error_message'] = implode("\n", $errors);
        }
        
        header('Location: media.php');
        exit;
        
    } catch (Exception $e) {
        $_SESSION['error_message'] = $e->getMessage();
    }
}

// Dosya silme
if (isset($_POST['delete']) && isset($_POST['file_id'])) {
    try {
        $stmt = $pdo->prepare("
            SELECT file_path 
            FROM media 
            WHERE id = ? AND user_id = ?
        ");
        $stmt->execute([$_POST['file_id'], $_SESSION['user_id']]);
        $file = $stmt->fetch();
        
        if ($file && file_exists($file['file_path'])) {
            unlink($file['file_path']);
            
            $stmt = $pdo->prepare("DELETE FROM media WHERE id = ?");
            $stmt->execute([$_POST['file_id']]);
            
            $_SESSION['success_message'] = 'Dosya başarıyla silindi.';
        }
        
        header('Location: media.php');
        exit;
        
    } catch (Exception $e) {
        $_SESSION['error_message'] = $e->getMessage();
    }
}

// Medya dosyalarını getir
$stmt = $pdo->prepare("
    SELECT * FROM media 
    WHERE user_id = ? 
    ORDER BY uploaded_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$media_files = $stmt->fetchAll();

// Kullanım istatistikleri
$stmt = $pdo->prepare("
    SELECT COUNT(*) as total_files,
           SUM(file_size) as total_size
    FROM media 
    WHERE user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$stats = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="tr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medya Yönetimi</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Lightbox CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/css/lightbox.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="css/style.css">
    <style>
        .media-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1rem;
        }
        
        .media-item {
            position: relative;
            aspect-ratio: 1;
            overflow: hidden;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .media-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }
        
        .media-item:hover img {
            transform: scale(1.05);
        }
        
        .media-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .media-item:hover .media-overlay {
            opacity: 1;
        }
        
        .upload-zone {
            border: 2px dashed #ccc;
            border-radius: 8px;
            padding: 2rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .upload-zone:hover,
        .upload-zone.dragover {
            border-color: var(--primary-color);
            background: rgba(52, 152, 219, 0.1);
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="container py-5">
        <div class="row">
            <div class="col-md-8">
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Medya Dosyaları</h5>
                        <div class="btn-group">
                            <button type="button" class="btn btn-sm btn-outline-primary" id="viewGrid">
                                <i class="fas fa-th"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-primary" id="viewList">
                                <i class="fas fa-list"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (empty($media_files)): ?>
                            <div class="text-center text-muted py-5">
                                <i class="fas fa-images fa-3x mb-3"></i>
                                <p>Henüz hiç medya dosyası yüklenmemiş.</p>
                            </div>
                        <?php else: ?>
                            <div class="media-grid">
                                <?php foreach ($media_files as $file): ?>
                                    <div class="media-item">
                                        <a href="<?php echo $file['file_path']; ?>" data-lightbox="gallery" 
                                           data-title="<?php echo htmlspecialchars($file['file_name']); ?>">
                                            <img src="<?php echo $file['file_path']; ?>" alt="<?php echo htmlspecialchars($file['file_name']); ?>">
                                        </a>
                                        <div class="media-overlay">
                                            <div class="btn-group">
                                                <button type="button" class="btn btn-sm btn-light" 
                                                        onclick="copyUrl('<?php echo $file['file_path']; ?>')">
                                                    <i class="fas fa-link"></i>
                                                </button>
                                                <form action="media.php" method="POST" class="d-inline">
                                                    <input type="hidden" name="file_id" value="<?php echo $file['id']; ?>">
                                                    <button type="submit" name="delete" class="btn btn-sm btn-light" 
                                                            onclick="return confirm('Bu dosyayı silmek istediğinize emin misiniz?')">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <!-- Dosya Yükleme -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Dosya Yükle</h5>
                    </div>
                    <div class="card-body">
                        <form action="media.php" method="POST" enctype="multipart/form-data" id="uploadForm">
                            <div class="upload-zone" id="dropZone">
                                <i class="fas fa-cloud-upload-alt fa-3x mb-3"></i>
                                <p class="mb-2">Dosyaları sürükleyip bırakın<br>veya tıklayın</p>
                                <small class="text-muted">
                                    Maksimum dosya boyutu: 5MB<br>
                                    Desteklenen formatlar: JPG, PNG, GIF, WEBP
                                </small>
                                <input type="file" name="files[]" id="fileInput" multiple accept="image/*" class="d-none">
                            </div>
                            <div class="selected-files mt-3" id="fileList"></div>
                            <button type="submit" class="btn btn-primary w-100 mt-3" id="uploadButton" disabled>
                                <i class="fas fa-upload me-2"></i>Yükle
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Kullanım İstatistikleri -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Kullanım İstatistikleri</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-3">
                            <span>Toplam Dosya:</span>
                            <strong><?php echo $stats['total_files']; ?></strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>Toplam Boyut:</span>
                            <strong><?php echo number_format($stats['total_size'] / 1024 / 1024, 2); ?> MB</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/js/lightbox.min.js"></script>
    <script>
        // Dosya yükleme işlemleri
        const dropZone = document.getElementById('dropZone');
        const fileInput = document.getElementById('fileInput');
        const fileList = document.getElementById('fileList');
        const uploadButton = document.getElementById('uploadButton');
        
        dropZone.addEventListener('click', () => fileInput.click());
        
        dropZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropZone.classList.add('dragover');
        });
        
        dropZone.addEventListener('dragleave', () => {
            dropZone.classList.remove('dragover');
        });
        
        dropZone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropZone.classList.remove('dragover');
            fileInput.files = e.dataTransfer.files;
            updateFileList();
        });
        
        fileInput.addEventListener('change', updateFileList);
        
        function updateFileList() {
            fileList.innerHTML = '';
            uploadButton.disabled = fileInput.files.length === 0;
            
            Array.from(fileInput.files).forEach(file => {
                const div = document.createElement('div');
                div.className = 'small text-muted';
                div.innerHTML = `
                    <i class="fas fa-image me-2"></i>
                    ${file.name} (${(file.size / 1024 / 1024).toFixed(2)} MB)
                `;
                fileList.appendChild(div);
            });
        }
        
        // URL kopyalama
        function copyUrl(url) {
            navigator.clipboard.writeText(url).then(() => {
                showToast('URL panoya kopyalandı.', 'success');
            });
        }
        
        // Görünüm değiştirme
        document.getElementById('viewGrid').addEventListener('click', () => {
            document.querySelector('.media-grid').style.display = 'grid';
        });
        
        document.getElementById('viewList').addEventListener('click', () => {
            document.querySelector('.media-grid').style.display = 'block';
        });

        // Başarı/hata mesajları için toast
        <?php if (isset($_SESSION['success_message'])): ?>
            showToast('<?php echo $_SESSION['success_message']; ?>', 'success');
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error_message'])): ?>
            showToast('<?php echo $_SESSION['error_message']; ?>', 'danger');
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>
    </script>
</body>
</html>
