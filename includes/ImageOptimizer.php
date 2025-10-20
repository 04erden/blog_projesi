<?php
class ImageOptimizer {
    private $quality;
    private $max_width;
    private $max_height;
    
    public function __construct($quality = 80, $max_width = 1920, $max_height = 1080) {
        $this->quality = $quality;
        $this->max_width = $max_width;
        $this->max_height = $max_height;
    }
    
    public function optimize($source_path, $destination_path = null) {
        $destination_path = $destination_path ?: $source_path;
        
        // Resim bilgilerini al
        $info = getimagesize($source_path);
        if ($info === false) {
            throw new Exception('Geçersiz resim dosyası.');
        }
        
        $mime = $info['mime'];
        $width = $info[0];
        $height = $info[1];
        
        // Resmi yükle
        switch ($mime) {
            case 'image/jpeg':
                $image = imagecreatefromjpeg($source_path);
                break;
            case 'image/png':
                $image = imagecreatefrompng($source_path);
                break;
            case 'image/gif':
                $image = imagecreatefromgif($source_path);
                break;
            case 'image/webp':
                $image = imagecreatefromwebp($source_path);
                break;
            default:
                throw new Exception('Desteklenmeyen resim formatı.');
        }
        
        // Boyutları hesapla
        if ($width > $this->max_width || $height > $this->max_height) {
            $ratio = min($this->max_width / $width, $this->max_height / $height);
            $new_width = round($width * $ratio);
            $new_height = round($height * $ratio);
            
            $new_image = imagecreatetruecolor($new_width, $new_height);
            
            // PNG ve WebP için şeffaflığı koru
            if ($mime === 'image/png' || $mime === 'image/webp') {
                imagealphablending($new_image, false);
                imagesavealpha($new_image, true);
            }
            
            imagecopyresampled(
                $new_image, $image,
                0, 0, 0, 0,
                $new_width, $new_height,
                $width, $height
            );
            
            imagedestroy($image);
            $image = $new_image;
        }
        
        // Resmi kaydet
        switch ($mime) {
            case 'image/jpeg':
                imagejpeg($image, $destination_path, $this->quality);
                break;
            case 'image/png':
                $png_quality = floor(($this->quality - 100) / 11.111111);
                $png_quality = abs($png_quality);
                imagepng($image, $destination_path, $png_quality);
                break;
            case 'image/gif':
                imagegif($image, $destination_path);
                break;
            case 'image/webp':
                imagewebp($image, $destination_path, $this->quality);
                break;
        }
        
        imagedestroy($image);
        
        return true;
    }
    
    public function createThumbnail($source_path, $destination_path, $width = 300, $height = 300) {
        // Resim bilgilerini al
        $info = getimagesize($source_path);
        if ($info === false) {
            throw new Exception('Geçersiz resim dosyası.');
        }
        
        $mime = $info['mime'];
        $src_width = $info[0];
        $src_height = $info[1];
        
        // Resmi yükle
        switch ($mime) {
            case 'image/jpeg':
                $image = imagecreatefromjpeg($source_path);
                break;
            case 'image/png':
                $image = imagecreatefrompng($source_path);
                break;
            case 'image/gif':
                $image = imagecreatefromgif($source_path);
                break;
            case 'image/webp':
                $image = imagecreatefromwebp($source_path);
                break;
            default:
                throw new Exception('Desteklenmeyen resim formatı.');
        }
        
        // En-boy oranını koru
        $ratio = min($width / $src_width, $height / $src_height);
        $new_width = round($src_width * $ratio);
        $new_height = round($src_height * $ratio);
        
        $thumbnail = imagecreatetruecolor($width, $height);
        
        // PNG ve WebP için şeffaflığı koru
        if ($mime === 'image/png' || $mime === 'image/webp') {
            imagealphablending($thumbnail, false);
            imagesavealpha($thumbnail, true);
        }
        
        // Arka planı beyaz yap
        $white = imagecolorallocate($thumbnail, 255, 255, 255);
        imagefill($thumbnail, 0, 0, $white);
        
        // Resmi ortala
        $x = ($width - $new_width) / 2;
        $y = ($height - $new_height) / 2;
        
        imagecopyresampled(
            $thumbnail, $image,
            $x, $y, 0, 0,
            $new_width, $new_height,
            $src_width, $src_height
        );
        
        // Thumbnail'i kaydet
        switch ($mime) {
            case 'image/jpeg':
                imagejpeg($thumbnail, $destination_path, $this->quality);
                break;
            case 'image/png':
                $png_quality = floor(($this->quality - 100) / 11.111111);
                $png_quality = abs($png_quality);
                imagepng($thumbnail, $destination_path, $png_quality);
                break;
            case 'image/gif':
                imagegif($thumbnail, $destination_path);
                break;
            case 'image/webp':
                imagewebp($thumbnail, $destination_path, $this->quality);
                break;
        }
        
        imagedestroy($image);
        imagedestroy($thumbnail);
        
        return true;
    }
}
?>
