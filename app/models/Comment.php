<?php
namespace App\Models;

use App\Core\DB;

class Comment
{
    public static function create(int $articleId, array $payload): void
    {
        $sql = 'INSERT INTO comments(article_id,user_id,name,avatar,content,parent_id,created_at,approved)
                VALUES(?,?,?,?,?,?,NOW(),1)';
        $st = DB::conn()->prepare($sql);
        $userId = $payload['user_id'] ?? null;
        if ($userId && !self::userExists($userId)) {
            $userId = null;
        }
        $parentId = $payload['parent_id'] ?? null;
        if ($parentId !== null && !self::commentBelongsToArticle($parentId, $articleId)) {
            $parentId = null;
        }
        $st->execute([
            $articleId,
            $userId,
            $payload['name'],
            $payload['avatar'] ?? null,
            $payload['content'],
            $parentId,
        ]);

        DB::conn()->prepare('UPDATE articles SET comment_count = comment_count + 1 WHERE id=?')->execute([$articleId]);
    }

    public static function listByArticle(int $articleId): array
    {
        $sql = 'SELECT c.id, c.parent_id,
                       COALESCE(u.nickname, u.name, c.name) AS name,
                       COALESCE(u.avatar, c.avatar, ?) AS avatar,
                       u.role AS user_role,
                       c.content, c.created_at
                FROM comments c
                LEFT JOIN users u ON u.id = c.user_id
                WHERE c.article_id = ? AND c.approved = 1
                ORDER BY c.created_at ASC';
        $st = DB::conn()->prepare($sql);
        $st->execute([asset('img/avatar-default.png'), $articleId]);
        $rows = $st->fetchAll(\PDO::FETCH_ASSOC);
        $refs = [];
        $tree = [];
        foreach ($rows as $row) {
            $row['children'] = [];
            $row['parent_name'] = null;
            $row['depth'] = 0;
            $row['is_admin'] = ($row['user_role'] ?? null) === 'admin';
            unset($row['user_role']);
            $refs[$row['id']] = $row;
        }
        foreach ($refs as $id => &$comment) {
            if (!empty($comment['parent_id']) && isset($refs[$comment['parent_id']])) {
                $parent = &$refs[$comment['parent_id']];
                $comment['depth'] = ($parent['depth'] ?? 0) + 1;
                $comment['parent_name'] = $parent['name'] ?? null;
                $parent['children'][] = &$comment;
            } else {
                $tree[] = &$comment;
            }
        }
        return $tree;
    }

    public static function commentBelongsToArticle(int $commentId, int $articleId): bool
    {
        $st = DB::conn()->prepare('SELECT 1 FROM comments WHERE id=? AND article_id=?');
        $st->execute([$commentId, $articleId]);
        return (bool)$st->fetchColumn();
    }

    private static function userExists(int $userId): bool
    {
        $st = DB::conn()->prepare('SELECT 1 FROM users WHERE id=?');
        $st->execute([$userId]);
        return (bool)$st->fetchColumn();
    }
}
