<?php
require_once 'config/databese.php';

$base_url = "http://" . $_SERVER['HTTP_HOST'] . "/blog_projesi";
$xml = new DOMDocument("1.0", "UTF-8");

// Sitemap başlangıcı
$urlset = $xml->createElement("urlset");
$urlset->setAttribute("xmlns", "http://www.sitemaps.org/schemas/sitemap/0.9");
$urlset->setAttribute("xmlns:xsi", "http://www.w3.org/2001/XMLSchema-instance");
$urlset->setAttribute("xsi:schemaLocation", "http://www.sitemaps.org/schemas/sitemap/0.9 http://www.sitemaps.org/schemas/sitemap/0.9/sitemap.xsd");

// Ana sayfa
$url = $xml->createElement("url");
$loc = $xml->createElement("loc", $base_url);
$lastmod = $xml->createElement("lastmod", date('Y-m-d'));
$changefreq = $xml->createElement("changefreq", "daily");
$priority = $xml->createElement("priority", "1.0");

$url->appendChild($loc);
$url->appendChild($lastmod);
$url->appendChild($changefreq);
$url->appendChild($priority);
$urlset->appendChild($url);

// Blog yazıları
$stmt = $pdo->query("
    SELECT id, updated_at 
    FROM posts 
    WHERE status = 'published' 
    ORDER BY created_at DESC
");
$posts = $stmt->fetchAll();

foreach ($posts as $post) {
    $url = $xml->createElement("url");
    $loc = $xml->createElement("loc", $base_url . "/view_post.php?id=" . $post['id']);
    $lastmod = $xml->createElement("lastmod", date('Y-m-d', strtotime($post['updated_at'])));
    $changefreq = $xml->createElement("changefreq", "weekly");
    $priority = $xml->createElement("priority", "0.8");

    $url->appendChild($loc);
    $url->appendChild($lastmod);
    $url->appendChild($changefreq);
    $url->appendChild($priority);
    $urlset->appendChild($url);
}

// Kategoriler
$stmt = $pdo->query("SELECT slug FROM categories ORDER BY name");
$categories = $stmt->fetchAll();

foreach ($categories as $category) {
    $url = $xml->createElement("url");
    $loc = $xml->createElement("loc", $base_url . "/category.php?slug=" . $category['slug']);
    $lastmod = $xml->createElement("lastmod", date('Y-m-d'));
    $changefreq = $xml->createElement("changefreq", "weekly");
    $priority = $xml->createElement("priority", "0.7");

    $url->appendChild($loc);
    $url->appendChild($lastmod);
    $url->appendChild($changefreq);
    $url->appendChild($priority);
    $urlset->appendChild($url);
}

// Etiketler
$stmt = $pdo->query("SELECT slug FROM tags ORDER BY name");
$tags = $stmt->fetchAll();

foreach ($tags as $tag) {
    $url = $xml->createElement("url");
    $loc = $xml->createElement("loc", $base_url . "/tag.php?slug=" . $tag['slug']);
    $lastmod = $xml->createElement("lastmod", date('Y-m-d'));
    $changefreq = $xml->createElement("changefreq", "weekly");
    $priority = $xml->createElement("priority", "0.6");

    $url->appendChild($loc);
    $url->appendChild($lastmod);
    $url->appendChild($changefreq);
    $url->appendChild($priority);
    $urlset->appendChild($url);
}

// XML'i tamamla
$xml->appendChild($urlset);

// XML'i kaydet
$xml->formatOutput = true;
$xml->save("sitemap.xml");

echo "Sitemap başarıyla oluşturuldu.";
?>
