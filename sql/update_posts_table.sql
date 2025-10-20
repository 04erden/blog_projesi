-- Posts tablosunu güncelle
ALTER TABLE posts ADD COLUMN slug VARCHAR(255) NOT NULL AFTER title;
ALTER TABLE posts ADD UNIQUE KEY unique_slug (slug);
