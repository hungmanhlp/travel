<?php
// app/models/Article.php
namespace App\Models;

use App\Core\DB;
use PDO;

class Article
{
    public static function findBySlug(string $slug): ?array
    {
        $sql = 'SELECT a.*, 
                       c.name AS category_name, c.slug AS category_slug,
                       u.name AS author_name, u.nickname AS author_nickname, u.avatar AS author_avatar
                FROM articles a
                JOIN categories c ON c.id = a.category_id
                JOIN users u ON u.id = a.author_id
                WHERE a.slug = ? AND a.status = "published"
                LIMIT 1';
        $st = DB::conn()->prepare($sql);
        $st->execute([$slug]);
        return $st->fetch() ?: null;
    }

    public static function list(
        int $page = 1,
        int $perPage = 9,
        ?string $categorySlug = null,
        ?string $keyword = null
    ): array {
        $offset = max(0, ($page - 1) * $perPage);
        $where  = ['a.status = "published"'];
        $params = [];

        if ($categorySlug) {
            $where[] = 'c.slug = :category';
            $params['category'] = $categorySlug;
        }
        if ($keyword) {
            $where[] = '(a.title LIKE :kw1 OR a.excerpt LIKE :kw2 OR a.content LIKE :kw3)';
            $like = "%$keyword%";
            $params['kw1'] = $like;
            $params['kw2'] = $like;
            $params['kw3'] = $like;
        }

        $sql = 'SELECT SQL_CALC_FOUND_ROWS 
                       a.id,a.title,a.slug,a.cover_image,a.excerpt,a.published_at,
                       a.like_count,a.save_count,a.comment_count,
                       c.name AS category_name
                FROM articles a
                JOIN categories c ON c.id = a.category_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY a.published_at DESC
                LIMIT :per OFFSET :off';

        $st = DB::conn()->prepare($sql);
        foreach ($params as $key => $val) {
            $st->bindValue(':' . $key, $val);
        }
        $st->bindValue(':per', $perPage, PDO::PARAM_INT);
        $st->bindValue(':off', $offset, PDO::PARAM_INT);
        $st->execute();
        $rows = $st->fetchAll();

        $total = DB::conn()->query('SELECT FOUND_ROWS()')->fetchColumn();
        return [$rows, (int)$total];
    }

    public static function latest(int $limit = 5): array
    {
        $sql = 'SELECT id,title,slug,cover_image,excerpt,published_at,like_count,comment_count
                FROM articles
                WHERE status="published"
                ORDER BY published_at DESC
                LIMIT ?';
        $st = DB::conn()->prepare($sql);
        $st->bindValue(1, $limit, PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll();
    }

    public static function trending(int $limit = 4): array
    {
        $sql = 'SELECT id,title,slug,cover_image,excerpt,published_at,like_count,comment_count,save_count
                FROM articles
                WHERE status="published"
                ORDER BY (like_count*2 + comment_count + save_count) DESC, published_at DESC
                LIMIT ?';
        $st = DB::conn()->prepare($sql);
        $st->bindValue(1, $limit, PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll();
    }

    public static function related(int $categoryId, int $excludeId, int $limit = 3): array
    {
        $sql = 'SELECT id,title,slug,cover_image,published_at,excerpt,like_count
                FROM articles
                WHERE status="published" AND category_id = :cat AND id <> :id
                ORDER BY published_at DESC
                LIMIT :lim';
        $st = DB::conn()->prepare($sql);
        $st->bindValue(':cat', $categoryId, PDO::PARAM_INT);
        $st->bindValue(':id', $excludeId, PDO::PARAM_INT);
        $st->bindValue(':lim', $limit, PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll();
    }

    public static function search(string $keyword, int $limit = 8): array
    {
        $sql = 'SELECT id,title,slug,cover_image,published_at,excerpt
                FROM articles
                WHERE status="published" AND (title LIKE :term OR excerpt LIKE :term2)
                ORDER BY published_at DESC
                LIMIT :lim';
        $st = DB::conn()->prepare($sql);
        $term = "%$keyword%";
        $st->bindValue(':term', $term);
        $st->bindValue(':term2', $term);
        $st->bindValue(':lim', $limit, PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll();
    }

    public static function createFromUser(array $payload): int
    {
        $sql = 'INSERT INTO articles(title,slug,excerpt,content,cover_image,category_id,author_id,status,reading_time,location,created_at)
                VALUES(:title,:slug,:excerpt,:content,:cover,:category,:author,:status,:reading,:location,NOW())';
        $st = DB::conn()->prepare($sql);
        $st->execute([
            ':title'    => $payload['title'],
            ':slug'     => $payload['slug'],
            ':excerpt'  => $payload['excerpt'],
            ':content'  => $payload['content'],
            ':cover'    => $payload['cover_image'],
            ':location' => $payload['location'] ?? null,
            ':category' => $payload['category_id'],
            ':author'   => $payload['author_id'],
            ':status'   => $payload['status'] ?? 'pending',
            ':reading'  => $payload['reading_time'] ?? null,
        ]);
        return (int)DB::conn()->lastInsertId();
    }

    public static function authoredBy(int $authorId): array
    {
        $sql = 'SELECT a.id,a.title,a.slug,a.cover_image,a.excerpt,a.status,
                       a.created_at,a.published_at,a.like_count,a.comment_count,a.save_count,
                       c.name AS category_name
                FROM articles a
                JOIN categories c ON c.id = a.category_id
                WHERE a.author_id = :author
                ORDER BY a.created_at DESC';
        $st = DB::conn()->prepare($sql);
        $st->bindValue(':author', $authorId, PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll();
    }

    public static function slugExists(string $slug): bool
    {
        $st = DB::conn()->prepare('SELECT 1 FROM articles WHERE slug=? LIMIT 1');
        $st->execute([$slug]);
        return (bool)$st->fetch();
    }
}
