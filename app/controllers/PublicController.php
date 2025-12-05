<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Models\Article;
use App\Models\Bookmark;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Reaction;
use App\Models\User;

class PublicController
{
    public function home(): void
    {
        $this->guardAdminOnlyArea();
        $page = max(1, (int)($_GET['page'] ?? 1));
        [$articles, $total] = Article::list($page, 9);
        $latest     = Article::latest(5);
        $trending   = Article::trending(4);
        $categories = Category::all();

        $userId   = $_SESSION['user']['id'] ?? null;
        $likedIds = $userId ? Reaction::idsForUser($userId) : [];
        $savedIds = $userId ? Bookmark::idsForUser($userId) : [];

        view('public/home', compact('articles', 'total', 'latest', 'trending', 'categories', 'page', 'likedIds', 'savedIds'));
    }

    public function category(string $slug): void
    {
        $this->guardAdminOnlyArea();
        $category = Category::findBySlug($slug);
        if (!$category) {
            http_response_code(404);
            echo 'Category not found';
            return;
        }

        $page = max(1, (int)($_GET['page'] ?? 1));
        [$articles, $total] = Article::list($page, 9, $slug);
        $categories = Category::all();
        $userId     = $_SESSION['user']['id'] ?? null;
        $likedIds   = $userId ? Reaction::idsForUser($userId) : [];
        $savedIds   = $userId ? Bookmark::idsForUser($userId) : [];

        view('public/category', compact('articles', 'total', 'category', 'categories', 'page', 'likedIds', 'savedIds'));
    }

    public function article(string $slug): void
    {
        $this->guardAdminOnlyArea(false, true);
        $article = Article::findBySlug($slug);
        if (!$article) {
            http_response_code(404);
            echo 'Article not found';
            return;
        }

        $commentTree = Comment::listByArticle($article['id']);
        $related  = Article::related($article['category_id'], $article['id']);
        $userId   = $_SESSION['user']['id'] ?? null;
        $isLiked  = $userId ? Reaction::hasReacted($article['id'], $userId) : false;
        $isSaved  = $userId ? Bookmark::hasSaved($article['id'], $userId) : false;

        view('public/article', compact('article', 'commentTree', 'related', 'isLiked', 'isSaved'));
    }

    public function search(): void
    {
        $this->guardAdminOnlyArea();
        $q    = trim($_GET['q'] ?? '');
        $page = max(1, (int)($_GET['page'] ?? 1));
        [$articles, $total] = Article::list($page, 9, null, $q);
        $categories = Category::all();
        $userId     = $_SESSION['user']['id'] ?? null;
        $likedIds   = $userId ? Reaction::idsForUser($userId) : [];
        $savedIds   = $userId ? Bookmark::idsForUser($userId) : [];

        view('public/search', compact('articles', 'total', 'q', 'categories', 'page', 'likedIds', 'savedIds'));
    }

    public function searchApi(): void
    {
        $this->guardAdminOnlyArea(true);
        $q = trim($_GET['q'] ?? '');
        if (mb_strlen($q) < 2) {
            json_response(['items' => []]);
        }
        $items = Article::search($q, 8);
        json_response(['items' => $items]);
    }

    public function comment(string $slug): void
    {
        $this->guardAdminOnlyArea(false, true);
        csrf_check();
        $article = Article::findBySlug($slug);
        if (!$article) {
            http_response_code(404);
            die('Article not found');
        }

        $content = trim($_POST['content'] ?? '');
        $parentId = (int)($_POST['parent_id'] ?? 0) ?: null;
        if ($parentId && !Comment::commentBelongsToArticle($parentId, $article['id'])) {
            $parentId = null;
        }
        $user    = $_SESSION['user'] ?? null;
        $name    = $user['nickname'] ?? trim($_POST['name'] ?? '');

        if (mb_strlen($content) < 4 || !$name) {
            $_SESSION['flash_err'] = 'Vui lòng nhập bình luận hợp lệ.';
            header('Location: ' . url('article/' . $slug) . '#comments');
            exit;
        }

        Comment::create($article['id'], [
            'user_id' => $user['id'] ?? null,
            'name'    => $name,
            'avatar'  => $user['avatar'] ?? null,
            'content' => $content,
            'parent_id' => $parentId,
        ]);

        header('Location: ' . url('article/' . $slug) . '#comments');
    }

    public function react(string $slug): void
    {
        $this->guardAdminOnlyArea(true);
        csrf_check();
        if (!Auth::check()) {
            if (wants_json()) {
                json_response(['message' => 'Bạn cần đăng nhập để thả tim.'], 401);
            }
            $_SESSION['flash_err'] = 'Bạn cần đăng nhập để thả tim bài viết.';
            header('Location: ' . url('login'));
            exit;
        }

        $article = Article::findBySlug($slug);
        if (!$article) {
            if (wants_json()) {
                json_response(['message' => 'Bài viết không tồn tại'], 404);
            }
            $_SESSION['flash_err'] = 'Bài viết không tồn tại hoặc đã bị gỡ.';
            header('Location: ' . url(''));
            exit;
        }

        $data = Reaction::toggle($article['id'], $_SESSION['user']['id']);
        if (wants_json()) {
            json_response($data);
        }

        $_SESSION['flash_ok'] = $data['status'] === 'added'
            ? 'Đã thả tim bài viết!'
            : 'Đã bỏ tim bài viết.';
        $redirect = $_SERVER['HTTP_REFERER'] ?? url('article/' . $slug);
        header('Location: ' . $redirect);
        exit;
    }


    public function bookmark(string $slug): void
    {
        $this->guardAdminOnlyArea(true);
        csrf_check();
        if (!Auth::check()) {
            if (wants_json()) {
                json_response(['message' => 'Bạn cần đăng nhập để lưu bài viết.'], 401);
            }
            $_SESSION['flash_err'] = 'Bạn cần đăng nhập để lưu bài viết.';
            header('Location: ' . url('login'));
            exit;
        }

        $article = Article::findBySlug($slug);
        if (!$article) {
            if (wants_json()) {
                json_response(['message' => 'Bài viết không tồn tại'], 404);
            }
            $_SESSION['flash_err'] = 'Bài viết không tồn tại hoặc đã bị gỡ.';
            header('Location: ' . url(''));
            exit;
        }

        $data = Bookmark::toggle($article['id'], $_SESSION['user']['id']);
        if (wants_json()) {
            json_response($data);
        }

        $_SESSION['flash_ok'] = $data['status'] === 'added'
            ? 'Đã lưu bài viết vào bộ sưu tập!'
            : 'Đã gỡ bài khỏi bộ sưu tập.';
        $redirect = $_SERVER['HTTP_REFERER'] ?? url('article/' . $slug);
        header('Location: ' . $redirect);
        exit;
    }


    public function writeForm(): void
    {
        $this->guardAdminOnlyArea();
        Auth::requireLogin();
        $categories = Category::all();
        view('public/write', compact('categories'));
    }

    public function writeStore(): void
    {
        $this->guardAdminOnlyArea();
        Auth::requireLogin();
        csrf_check();

        $title       = trim($_POST['title'] ?? '');
        $excerpt     = trim($_POST['excerpt'] ?? '');
        $slugInput   = trim($_POST['slug'] ?? '');
        $content     = trim($_POST['content'] ?? '');
        $categoryId  = (int)($_POST['category_id'] ?? 0);
        $location    = trim($_POST['location'] ?? '');
        $readingTime = (int)($_POST['reading_time'] ?? 0) ?: null;

        if (!$title || !$content || !$categoryId) {
            $_SESSION['write_error'] = 'Vui lòng nhập đủ tiêu đề, nội dung và chọn chuyên mục.';
            header('Location: ' . url('write'));
            exit;
        }

        $slugBase = $slugInput ? slugify($slugInput) : slugify($title);
        $slug = $slugBase ?: slugify($title);
        $suffix = 1;
        while (Article::slugExists($slug)) {
            $slug = $slugBase . '-' . (++$suffix);
        }

        $cover = null;
        if (!empty($_FILES['cover_image']['name'])) {
            if (!is_dir(UPLOAD_PATH . '/covers')) {
                @mkdir(UPLOAD_PATH . '/covers', 0777, true);
            }
            $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $_FILES['cover_image']['name']);
            $target   = UPLOAD_PATH . '/covers/' . $filename;
            if (move_uploaded_file($_FILES['cover_image']['tmp_name'], $target)) {
                $cover = upload_url('covers/' . $filename);
            }
        }

        Article::createFromUser([
            'title'        => $title,
            'slug'         => $slug,
            'excerpt'      => $excerpt,
            'content'      => $content,
            'cover_image'  => $cover,
            'category_id'  => $categoryId,
            'author_id'    => $_SESSION['user']['id'],
            'status'       => 'pending',
            'reading_time' => $readingTime,
            'location'     => $location,
        ]);

        $_SESSION['write_success'] = 'Bài viết của bạn đã gửi thành công. Quản trị viên sẽ duyệt sớm!';
        header('Location: ' . url('write'));
        exit;
    }

    public function saved(): void
    {
        $this->guardAdminOnlyArea();
        Auth::requireLogin();
        $articles = User::savedArticles($_SESSION['user']['id']);
        view('public/saved', compact('articles'));
    }

    public function myArticles(): void
    {
        $this->guardAdminOnlyArea(false, true);
        Auth::requireLogin();
        $articles = Article::authoredBy($_SESSION['user']['id']);
        view('public/my_articles', compact('articles'));
    }

    private function guardAdminOnlyArea(bool $preferJson = false, bool $allowAdmin = false): void
    {
        $role = $_SESSION['user']['role'] ?? null;
        $preview = isset($_GET['preview']) && $_GET['preview'] == '1';
        if ($role === 'admin' && !$allowAdmin && !$preview) {
            if ($preferJson || wants_json()) {
                json_response(['message' => 'Admin chỉ thao tác trong khu vực quản trị.'], 403);
            }
            header('Location: ' . url('admin'));
            exit;
        }
    }
}
