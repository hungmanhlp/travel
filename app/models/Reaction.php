<?php
namespace App\Models;

use App\Core\DB;
use PDO;

class Reaction
{
    public static function toggle(int $articleId, int $userId): array
    {
        $pdo = DB::conn();
        $exists = self::hasReacted($articleId, $userId);

        if ($exists) {
            $st = $pdo->prepare('DELETE FROM article_reactions WHERE article_id=? AND user_id=?');
            $st->execute([$articleId, $userId]);
            $pdo->prepare('UPDATE articles SET like_count = GREATEST(like_count-1,0) WHERE id=?')
                ->execute([$articleId]);
            $status = 'removed';
        } else {
            $st = $pdo->prepare('INSERT INTO article_reactions(article_id,user_id,created_at) VALUES(?,?,NOW())');
            $st->execute([$articleId, $userId]);
            $pdo->prepare('UPDATE articles SET like_count = like_count+1 WHERE id=?')
                ->execute([$articleId]);
            $status = 'added';
        }

        $count = $pdo->prepare('SELECT like_count FROM articles WHERE id=?');
        $count->execute([$articleId]);

        return [
            'status' => $status,
            'count'  => (int)$count->fetchColumn()
        ];
    }

    public static function hasReacted(int $articleId, int $userId): bool
    {
        $st = DB::conn()->prepare('SELECT 1 FROM article_reactions WHERE article_id=? AND user_id=? LIMIT 1');
        $st->execute([$articleId, $userId]);
        return (bool)$st->fetch();
    }

    public static function idsForUser(int $userId): array
    {
        $st = DB::conn()->prepare('SELECT article_id FROM article_reactions WHERE user_id=?');
        $st->execute([$userId]);
        return array_map('intval', array_column($st->fetchAll(PDO::FETCH_ASSOC), 'article_id'));
    }
}
