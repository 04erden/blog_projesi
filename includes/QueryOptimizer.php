<?php
class QueryOptimizer {
    private $pdo;
    private $cache;
    
    public function __construct($pdo, $cache) {
        $this->pdo = $pdo;
        $this->cache = $cache;
    }
    
    public function getLatestPosts($limit = 10, $offset = 0, $cache_time = 3600) {
        $cache_key = "latest_posts_{$limit}_{$offset}";
        
        // Önbellekten kontrol et
        $result = $this->cache->get($cache_key);
        if ($result !== false) {
            return $result;
        }
        
        // Veritabanından getir
        $stmt = $this->pdo->prepare("
            SELECT posts.*, 
                   users.username, 
                   users.avatar,
                   categories.name as category_name,
                   categories.slug as category_slug,
                   (SELECT COUNT(*) FROM post_likes WHERE post_id = posts.id) as like_count,
                   (SELECT COUNT(*) FROM comments WHERE post_id = posts.id) as comment_count
            FROM posts 
            JOIN users ON posts.user_id = users.id
            LEFT JOIN categories ON posts.category_id = categories.id
            WHERE posts.status = 'published'
            ORDER BY posts.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$limit, $offset]);
        $posts = $stmt->fetchAll();
        
        // Önbelleğe kaydet
        $this->cache->set($cache_key, $posts, $cache_time);
        
        return $posts;
    }
    
    public function getPopularPosts($limit = 10, $cache_time = 3600) {
        $cache_key = "popular_posts_{$limit}";
        
        // Önbellekten kontrol et
        $result = $this->cache->get($cache_key);
        if ($result !== false) {
            return $result;
        }
        
        // Veritabanından getir
        $stmt = $this->pdo->prepare("
            SELECT posts.*, 
                   users.username,
                   users.avatar,
                   categories.name as category_name,
                   categories.slug as category_slug,
                   (SELECT COUNT(*) FROM post_likes WHERE post_id = posts.id) as like_count,
                   (SELECT COUNT(*) FROM comments WHERE post_id = posts.id) as comment_count
            FROM posts 
            JOIN users ON posts.user_id = users.id
            LEFT JOIN categories ON posts.category_id = categories.id
            WHERE posts.status = 'published'
            ORDER BY (
                posts.views * 0.3 + 
                (SELECT COUNT(*) FROM post_likes WHERE post_id = posts.id) * 0.4 +
                (SELECT COUNT(*) FROM comments WHERE post_id = posts.id) * 0.3
            ) DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        $posts = $stmt->fetchAll();
        
        // Önbelleğe kaydet
        $this->cache->set($cache_key, $posts, $cache_time);
        
        return $posts;
    }
    
    public function getPostsByCategory($category_slug, $limit = 10, $offset = 0, $cache_time = 3600) {
        $cache_key = "category_posts_{$category_slug}_{$limit}_{$offset}";
        
        // Önbellekten kontrol et
        $result = $this->cache->get($cache_key);
        if ($result !== false) {
            return $result;
        }
        
        // Veritabanından getir
        $stmt = $this->pdo->prepare("
            SELECT posts.*, 
                   users.username,
                   users.avatar,
                   (SELECT COUNT(*) FROM post_likes WHERE post_id = posts.id) as like_count,
                   (SELECT COUNT(*) FROM comments WHERE post_id = posts.id) as comment_count
            FROM posts 
            JOIN users ON posts.user_id = users.id
            JOIN categories ON posts.category_id = categories.id
            WHERE categories.slug = ? AND posts.status = 'published'
            ORDER BY posts.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$category_slug, $limit, $offset]);
        $posts = $stmt->fetchAll();
        
        // Önbelleğe kaydet
        $this->cache->set($cache_key, $posts, $cache_time);
        
        return $posts;
    }
    
    public function getPostsByTag($tag_slug, $limit = 10, $offset = 0, $cache_time = 3600) {
        $cache_key = "tag_posts_{$tag_slug}_{$limit}_{$offset}";
        
        // Önbellekten kontrol et
        $result = $this->cache->get($cache_key);
        if ($result !== false) {
            return $result;
        }
        
        // Veritabanından getir
        $stmt = $this->pdo->prepare("
            SELECT posts.*, 
                   users.username,
                   users.avatar,
                   categories.name as category_name,
                   categories.slug as category_slug,
                   (SELECT COUNT(*) FROM post_likes WHERE post_id = posts.id) as like_count,
                   (SELECT COUNT(*) FROM comments WHERE post_id = posts.id) as comment_count
            FROM posts 
            JOIN users ON posts.user_id = users.id
            LEFT JOIN categories ON posts.category_id = categories.id
            JOIN post_tags ON posts.id = post_tags.post_id
            JOIN tags ON post_tags.tag_id = tags.id
            WHERE tags.slug = ? AND posts.status = 'published'
            ORDER BY posts.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$tag_slug, $limit, $offset]);
        $posts = $stmt->fetchAll();
        
        // Önbelleğe kaydet
        $this->cache->set($cache_key, $posts, $cache_time);
        
        return $posts;
    }
    
    public function searchPosts($query, $limit = 10, $offset = 0) {
        // Arama sonuçları önbelleklenmez
        $stmt = $this->pdo->prepare("
            SELECT posts.*, 
                   users.username,
                   users.avatar,
                   categories.name as category_name,
                   categories.slug as category_slug,
                   (SELECT COUNT(*) FROM post_likes WHERE post_id = posts.id) as like_count,
                   (SELECT COUNT(*) FROM comments WHERE post_id = posts.id) as comment_count,
                   MATCH(posts.title, posts.content) AGAINST(? IN BOOLEAN MODE) as relevance
            FROM posts 
            JOIN users ON posts.user_id = users.id
            LEFT JOIN categories ON posts.category_id = categories.id
            WHERE MATCH(posts.title, posts.content) AGAINST(? IN BOOLEAN MODE)
            AND posts.status = 'published'
            ORDER BY relevance DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$query, $query, $limit, $offset]);
        return $stmt->fetchAll();
    }
    
    public function clearCache() {
        $this->cache->clear();
    }
}
?>
