<?php
// app/core/Schema.php
namespace App\Core;

use PDOException;

/**
 * Minimal auto-migration to ensure essential columns/tables exist for new features.
 */
class Schema
{
    private static bool $booted = false;

    public static function ensure(): void
    {
        if (self::$booted) {
            return;
        }
        self::$booted = true;

        try {
            $pdo = DB::conn();

            if (!is_dir(UPLOAD_PATH)) {
                @mkdir(UPLOAD_PATH, 0777, true);
            }
            foreach (['avatars', 'covers', 'media'] as $dir) {
                $path = UPLOAD_PATH . '/' . $dir;
                if (!is_dir($path)) {
                    @mkdir($path, 0777, true);
                }
            }

            self::ensureUserColumns($pdo);
            self::ensureArticleColumns($pdo);
            self::ensureInteractionTables($pdo);
            self::ensureCommentColumns($pdo);
            self::ensureMediaTable($pdo);
            self::ensurePasswordResets($pdo);
        } catch (PDOException $e) {
            if (APP_ENV !== 'production') {
                error_log('[Schema ensure] ' . $e->getMessage());
            }
        }
    }

    private static function ensureUserColumns($pdo): void
    {
        self::ensureColumn($pdo, 'users', 'nickname', "VARCHAR(120) NULL AFTER name");
        self::ensureColumn($pdo, 'users', 'avatar', "VARCHAR(255) NULL AFTER nickname");
        self::ensureColumn($pdo, 'users', 'phone', "VARCHAR(30) NULL AFTER email");
        self::ensureColumn($pdo, 'users', 'bio', "VARCHAR(500) NULL AFTER avatar");

        $role = $pdo->query("SHOW COLUMNS FROM users LIKE 'role'")->fetch();
        if ($role && strpos($role['Type'], "'user'") === false) {
            $pdo->exec("ALTER TABLE users MODIFY role ENUM('admin','editor','author','user') NOT NULL DEFAULT 'user'");
        }
    }

    private static function ensureArticleColumns($pdo): void
    {
        self::ensureColumn($pdo, 'articles', 'reading_time', "TINYINT UNSIGNED NULL AFTER content");
        self::ensureColumn($pdo, 'articles', 'location', "VARCHAR(150) NULL AFTER reading_time");
        self::ensureColumn($pdo, 'articles', 'hero_video_url', "VARCHAR(255) NULL AFTER cover_image");
        self::ensureColumn($pdo, 'articles', 'like_count', "INT UNSIGNED NOT NULL DEFAULT 0 AFTER status");
        self::ensureColumn($pdo, 'articles', 'save_count', "INT UNSIGNED NOT NULL DEFAULT 0 AFTER like_count");
        self::ensureColumn($pdo, 'articles', 'comment_count', "INT UNSIGNED NOT NULL DEFAULT 0 AFTER save_count");

        $status = $pdo->query("SHOW COLUMNS FROM articles LIKE 'status'")->fetch();
        if ($status && strpos($status['Type'], "'pending'") === false) {
            $pdo->exec("ALTER TABLE articles MODIFY status ENUM('draft','pending','published') NOT NULL DEFAULT 'pending'");
        }
    }

    private static function ensureInteractionTables($pdo): void
    {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS article_reactions (
                article_id INT NOT NULL,
                user_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (article_id, user_id),
                FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS article_saves (
                article_id INT NOT NULL,
                user_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (article_id, user_id),
                FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    private static function ensureCommentColumns($pdo): void
    {
        self::ensureColumn($pdo, 'comments', 'user_id', "INT NULL AFTER article_id");
        self::ensureColumn($pdo, 'comments', 'avatar', "VARCHAR(255) NULL AFTER name");
    }

    private static function ensureMediaTable($pdo): void
    {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS media_files (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                path VARCHAR(255) NOT NULL,
                url VARCHAR(255) NOT NULL,
                mime VARCHAR(100) NOT NULL,
                size INT UNSIGNED NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                INDEX (user_id, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    private static function ensurePasswordResets($pdo): void
    {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS password_resets (
                user_id INT NOT NULL,
                token CHAR(64) NOT NULL,
                otp_hash CHAR(64) NOT NULL,
                expires_at DATETIME NOT NULL,
                requested_ip VARCHAR(64) NULL,
                requested_agent VARCHAR(250) NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (user_id),
                INDEX (expires_at),
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    private static function ensureColumn($pdo, string $table, string $column, string $definition): void
    {
        $stmt = $pdo->prepare("SHOW COLUMNS FROM {$table} LIKE ?");
        $stmt->execute([$column]);
        if (!$stmt->fetch()) {
            $pdo->exec("ALTER TABLE {$table} ADD {$column} {$definition}");
        }
    }
}
