<?php
namespace App\Models;

use App\Core\DB;
use PDO;

class User
{
    public static function find(int $id): ?array
    {
        $st = DB::conn()->prepare(
            'SELECT id,name,nickname,email,phone,avatar,bio,role 
             FROM users WHERE id=? LIMIT 1'
        );
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public static function findByEmail(string $email): ?array
    {
        $st = DB::conn()->prepare('SELECT * FROM users WHERE email=? LIMIT 1');
        $st->execute([$email]);
        return $st->fetch() ?: null;
    }

    public static function create(array $data): int
    {
        $st = DB::conn()->prepare(
            'INSERT INTO users(name,nickname,email,phone,avatar,bio,password,role,created_at)
             VALUES(:name,:nickname,:email,:phone,:avatar,:bio,:password,:role,NOW())'
        );
        $st->execute([
            ':name'     => $data['name'],
            ':nickname' => $data['nickname'] ?? $data['name'],
            ':email'    => $data['email'],
            ':phone'    => $data['phone'] ?? null,
            ':avatar'   => $data['avatar'] ?? null,
            ':bio'      => $data['bio'] ?? null,
            ':password' => $data['password'],
            ':role'     => $data['role'] ?? 'user',
        ]);
        return (int)DB::conn()->lastInsertId();
    }

    public static function updateProfile(int $userId, array $payload): void
    {
        $fields = [];
        $params = [];
        foreach (['nickname','phone','avatar','bio'] as $field) {
            if (array_key_exists($field, $payload)) {
                $fields[] = "$field = ?";
                $params[] = $payload[$field];
            }
        }
        if (!$fields) {
            return;
        }
        $params[] = $userId;
        $sql = 'UPDATE users SET ' . implode(',', $fields) . ' WHERE id = ?';
        DB::conn()->prepare($sql)->execute($params);
    }

    public static function likedArticleIds(int $userId): array
    {
        $st = DB::conn()->prepare('SELECT article_id FROM article_reactions WHERE user_id=?');
        $st->execute([$userId]);
        return array_map('intval', array_column($st->fetchAll(PDO::FETCH_ASSOC), 'article_id'));
    }

    public static function savedArticleIds(int $userId): array
    {
        $st = DB::conn()->prepare('SELECT article_id FROM article_saves WHERE user_id=?');
        $st->execute([$userId]);
        return array_map('intval', array_column($st->fetchAll(PDO::FETCH_ASSOC), 'article_id'));
    }

    public static function savedArticles(int $userId): array
    {
        $sql = 'SELECT a.id,a.title,a.slug,a.cover_image,a.excerpt,a.like_count,a.save_count,a.comment_count,
                       c.name AS category_name, a.published_at
                FROM article_saves s
                JOIN articles a ON a.id = s.article_id
                JOIN categories c ON c.id = a.category_id
                WHERE s.user_id=? AND a.status="published"
                ORDER BY s.created_at DESC';
        $st = DB::conn()->prepare($sql);
        $st->execute([$userId]);
        return $st->fetchAll();
    }
}
