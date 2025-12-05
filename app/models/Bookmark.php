<?php
namespace App\Models;

use App\Core\DB;
use PDO;

class Bookmark
{
    public static function toggle(int $articleId, int $userId): array
    {
        $pdo = DB::conn();
        $exists = self::hasSaved($articleId, $userId);

        if ($exists) {
            $pdo->prepare('DELETE FROM article_saves WHERE article_id=? AND user_id=?')
                ->execute([$articleId, $userId]);
            $pdo->prepare('UPDATE articles SET save_count = GREATEST(save_count-1,0) WHERE id=?')
                ->execute([$articleId]);
            $status = 'removed';
        } else {
            $pdo->prepare('INSERT INTO article_saves(article_id,user_id,created_at) VALUES(?,?,NOW())')
                ->execute([$articleId, $userId]);
            $pdo->prepare('UPDATE articles SET save_count = save_count+1 WHERE id=?')
                ->execute([$articleId]);
            $status = 'added';
        }

        $count = $pdo->prepare('SELECT save_count FROM articles WHERE id=?');
        $count->execute([$articleId]);

        return [
            'status' => $status,
            'count'  => (int)$count->fetchColumn()
        ];
    }

    public static function hasSaved(int $articleId, int $userId): bool
    {
        $st = DB::conn()->prepare('SELECT 1 FROM article_saves WHERE article_id=? AND user_id=? LIMIT 1');
        $st->execute([$articleId, $userId]);
        return (bool)$st->fetch();
    }

    public static function idsForUser(int $userId): array
    {
        $st = DB::conn()->prepare('SELECT article_id FROM article_saves WHERE user_id=?');
        $st->execute([$userId]);
        return array_map('intval', array_column($st->fetchAll(PDO::FETCH_ASSOC), 'article_id'));
    }
}
