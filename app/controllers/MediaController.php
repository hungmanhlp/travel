<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Models\Media;

class MediaController
{
    private const ALLOWED_TYPES = [
        'image/jpeg', 'image/png', 'image/webp',
        'video/mp4', 'video/webm', 'video/ogg'
    ];

    private function groupKey(): string
    {
        $raw = $_POST['_group'] ?? $_GET['group'] ?? '';
        $key = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$raw);
        return $key ?: ('user-' . ($_SESSION['user']['id'] ?? 'guest'));
    }

    public function upload(): void
    {
        Auth::requireLogin();
        csrf_check();

        if (empty($_FILES['files']['name']) || !is_array($_FILES['files']['name'])) {
            json_response(['message' => 'Chưa chọn tệp nào.'], 422);
        }

        $userId = $_SESSION['user']['id'];
        $group  = $this->groupKey();
        $responses = [];
        $total = count($_FILES['files']['name']);

        for ($i = 0; $i < $total; $i++) {
            $tmpName = $_FILES['files']['tmp_name'][$i];
            $name    = $_FILES['files']['name'][$i] ?? '';
            $type    = mime_content_type($tmpName);
            $size    = (int)($_FILES['files']['size'][$i] ?? 0);

            if (!in_array($type, self::ALLOWED_TYPES, true)) {
                continue;
            }

            $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $name) ?: ('media_' . time() . '.jpg');
            $relative = 'media/group_' . $group;
            $targetDir = rtrim(UPLOAD_PATH, '/') . '/' . $relative;
            if (!is_dir($targetDir)) {
                @mkdir($targetDir, 0777, true);
            }
            $filename = time() . '_' . $safeName;
            $target   = $targetDir . '/' . $filename;

            if (!move_uploaded_file($tmpName, $target)) {
                continue;
            }

            $publicPath = $relative . '/' . $filename;
            $url = upload_url($publicPath);
            $newId = Media::create([
                'user_id' => $userId,
                'path'    => $publicPath,
                'url'     => $url,
                'mime'    => $type,
                'size'    => $size,
            ]);

            $responses[] = [
                'id'   => $newId,
                'name' => $safeName,
                'url'  => $url,
                'path' => $publicPath,
                'mime' => $type,
                'size' => $size,
            ];
        }

        if (!$responses) {
            json_response(['message' => 'Chỉ hỗ trợ JPG, PNG, WEBP, MP4, WEBM, OGG.'], 422);
        }

        json_response(['items' => $responses]);
    }

    public function index(): void
    {
        Auth::requireLogin();
        $userId = $_SESSION['user']['id'];
        $group  = $this->groupKey();
        $items = Media::latestByUser($userId, $group, 60);
        $items = array_map(function ($item) {
            $item['name'] = basename($item['path']);
            return $item;
        }, $items);
        json_response(['items' => $items]);
    }

    public function delete(): void
    {
        Auth::requireLogin();
        csrf_check();

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            json_response(['message' => 'Thiếu ID media.'], 422);
        }

        $media = Media::find($id);
        if (!$media || (int)$media['user_id'] !== (int)$_SESSION['user']['id']) {
            json_response(['message' => 'Media không tồn tại hoặc bạn không có quyền xoá.'], 404);
        }

        $filePath = rtrim(UPLOAD_PATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . ltrim($media['path'], '/\\');
        if (is_file($filePath)) {
            @unlink($filePath);
        }

        Media::delete($id);
        json_response(['status' => 'deleted']);
    }
}
