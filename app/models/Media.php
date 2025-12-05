<?php
namespace App\Models;

use App\Core\DB;
use PDO;

class Media
{
    public static function create(array $data): int
    {
        $sql = 'INSERT INTO media_files(user_id, path, url, mime, size, created_at)
                VALUES(:user_id, :path, :url, :mime, :size, NOW())';
        $st = DB::conn()->prepare($sql);
        $st->execute([
            ':user_id' => $data['user_id'],
            ':path'    => $data['path'],
            ':url'     => $data['url'],
            ':mime'    => $data['mime'],
            ':size'    => $data['size'],
        ]);
        return (int)DB::conn()->lastInsertId();
    }

    public static function latestByUser(int $userId, ?string $group = null, int $limit = 40): array
    {
        $sql = 'SELECT id, url, path, mime, size, created_at
                FROM media_files
                WHERE user_id = :uid';
        if ($group) {
            $sql .= ' AND path LIKE :prefix';
        }
        $sql .= ' ORDER BY created_at DESC LIMIT :lim';

        $st = DB::conn()->prepare($sql);
        $st->bindValue(':uid', $userId, PDO::PARAM_INT);
        if ($group) {
            $st->bindValue(':prefix', 'media/group_' . $group . '/%', PDO::PARAM_STR);
        }
        $st->bindValue(':lim', $limit, PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $st = DB::conn()->prepare('SELECT id,user_id,path,url,mime,size FROM media_files WHERE id = :id LIMIT 1');
        $st->bindValue(':id', $id, PDO::PARAM_INT);
        $st->execute();
        return $st->fetch() ?: null;
    }

    public static function delete(int $id): void
    {
        $st = DB::conn()->prepare('DELETE FROM media_files WHERE id = :id');
        $st->bindValue(':id', $id, PDO::PARAM_INT);
        $st->execute();
    }
}
