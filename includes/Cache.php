<?php
class Cache {
    private $cache_path;
    private $cache_time;
    
    public function __construct($cache_path = 'cache', $cache_time = 3600) {
        $this->cache_path = $cache_path;
        $this->cache_time = $cache_time;
        
        if (!file_exists($cache_path)) {
            mkdir($cache_path, 0777, true);
        }
    }
    
    public function get($key) {
        $file = $this->getFilePath($key);
        
        if (!file_exists($file)) {
            return false;
        }
        
        $data = file_get_contents($file);
        $data = unserialize($data);
        
        if ($data['expires'] < time()) {
            unlink($file);
            return false;
        }
        
        return $data['content'];
    }
    
    public function set($key, $content, $time = null) {
        $file = $this->getFilePath($key);
        $time = $time ?: $this->cache_time;
        
        $data = [
            'expires' => time() + $time,
            'content' => $content
        ];
        
        file_put_contents($file, serialize($data));
    }
    
    public function delete($key) {
        $file = $this->getFilePath($key);
        
        if (file_exists($file)) {
            unlink($file);
        }
    }
    
    public function clear() {
        $files = glob($this->cache_path . '/*');
        
        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
    }
    
    private function getFilePath($key) {
        return $this->cache_path . '/' . md5($key) . '.cache';
    }
}
?>
