<?php
// app/models/Category.php
namespace App\Models;
use App\Core\DB;
class Category {
    public static function all() {
        return DB::conn()->query('SELECT id,name,slug FROM categories ORDER BY name')->fetchAll();
    }

    public static function withCounts(): array {
        $sql = 'SELECT c.id,c.name,c.slug,COUNT(a.id) AS article_count
                FROM categories c
                LEFT JOIN articles a ON a.category_id=c.id AND a.status="published"
                GROUP BY c.id
                ORDER BY article_count DESC, c.name ASC';
        return DB::conn()->query($sql)->fetchAll();
    }

    public static function findBySlug($slug) {
        $st = DB::conn()->prepare('SELECT * FROM categories WHERE slug=? LIMIT 1');
        $st->execute([$slug]); return $st->fetch();
    }
}
