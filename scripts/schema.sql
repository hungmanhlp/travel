-- schema.sql for MySQL 8+
CREATE DATABASE IF NOT EXISTS travelnews CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE travelnews;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  nickname VARCHAR(120) DEFAULT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  phone VARCHAR(30) DEFAULT NULL,
  avatar VARCHAR(255) DEFAULT NULL,
  bio VARCHAR(500) DEFAULT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','editor','author','user') NOT NULL DEFAULT 'user',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  slug VARCHAR(160) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE articles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  slug VARCHAR(220) NOT NULL UNIQUE,
  excerpt VARCHAR(400),
  content MEDIUMTEXT,
  cover_image VARCHAR(255),
  hero_video_url VARCHAR(255) DEFAULT NULL,
  location VARCHAR(150) DEFAULT NULL,
  reading_time TINYINT UNSIGNED DEFAULT NULL,
  category_id INT NOT NULL,
  author_id INT NOT NULL,
  status ENUM('draft','pending','published') NOT NULL DEFAULT 'pending',
  like_count INT UNSIGNED NOT NULL DEFAULT 0,
  save_count INT UNSIGNED NOT NULL DEFAULT 0,
  comment_count INT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL,
  published_at TIMESTAMP NULL,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
  FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX (status), INDEX (published_at), FULLTEXT(title, excerpt, content)
) ENGINE=InnoDB;

CREATE TABLE comments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  article_id INT NOT NULL,
  user_id INT NULL,
  name VARCHAR(100) NOT NULL,
  avatar VARCHAR(255) DEFAULT NULL,
  content TEXT NOT NULL,
  likes INT UNSIGNED NOT NULL DEFAULT 0,
  parent_id INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  approved TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX (article_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE article_reactions (
  article_id INT NOT NULL,
  user_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (article_id, user_id),
  FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE article_saves (
  article_id INT NOT NULL,
  user_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (article_id, user_id),
  FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE media_files (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  path VARCHAR(255) NOT NULL,
  url VARCHAR(255) NOT NULL,
  mime VARCHAR(100) NOT NULL,
  size INT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX (user_id, created_at)
) ENGINE=InnoDB;

-- Seed minimal data
INSERT INTO users(name,nickname,email,avatar,password,role) VALUES
('Admin','Captain Admin','admin@example.com', '/assets/img/avatar-default.png', '$2y$10$wXvFAlPTy4x7zqvJtHk8oO8PZx8xM7s6t0q7m8DxbX1Gk6wQk5TgK', 'admin');
-- password = admin123

INSERT INTO categories(name,slug) VALUES
('Điểm đến','diem-den'),('Ẩm thực','am-thuc'),('Kinh nghiệm','kinh-nghiem');

INSERT INTO articles(title,slug,excerpt,content,cover_image,category_id,author_id,status,reading_time,location,created_at,published_at) VALUES
('Khám phá Đà Nẵng - Thành phố của những cây cầu','kham-pha-da-nang','Tổng quan điểm đến, món ăn và trải nghiệm nổi bật tại Đà Nẵng.',
'<p>Đà Nẵng nổi tiếng với Cầu Rồng, Bà Nà Hills, biển Mỹ Khê...</p><p><strong>Mẹo:</strong> Thời điểm đẹp nhất từ tháng 4-8.</p>',
'/assets/img/placeholder.jpg',1,1,'published',6,'Đà Nẵng',NOW(),NOW());
