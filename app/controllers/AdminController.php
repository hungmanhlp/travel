<?php
// app/controllers/AdminController.php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Models\Category;
use PDO;

class AdminController
{
    public function dashboard(): void
    {
        Auth::requireRole(['admin']);
        $pdo = DB::conn();

        $stats = [
            'articles'    => (int)$pdo->query('SELECT COUNT(*) FROM articles')->fetchColumn(),
            'published'   => (int)$pdo->query('SELECT COUNT(*) FROM articles WHERE status="published"')->fetchColumn(),
            'pending'     => (int)$pdo->query('SELECT COUNT(*) FROM articles WHERE status="pending"')->fetchColumn(),
            'drafts'      => (int)$pdo->query('SELECT COUNT(*) FROM articles WHERE status="draft"')->fetchColumn(),
            'categories'  => (int)$pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn(),
            'comments'    => (int)$pdo->query('SELECT COUNT(*) FROM comments')->fetchColumn(),
            'users'       => (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
        ];

        $latestArticles = $pdo->query(
            'SELECT a.id,a.title,a.status,a.created_at,a.published_at,c.name AS category
             FROM articles a
             LEFT JOIN categories c ON c.id=a.category_id
             ORDER BY a.created_at DESC
             LIMIT 6'
        )->fetchAll();

        $pendingArticles = $pdo->query(
            'SELECT a.id,a.title,a.created_at,u.nickname AS author
             FROM articles a
             LEFT JOIN users u ON u.id=a.author_id
             WHERE a.status <> "published"
             ORDER BY a.created_at DESC
             LIMIT 4'
        )->fetchAll();

        $recentComments = $pdo->query(
            'SELECT c.id,c.name,c.content,c.created_at,c.approved,a.title AS article_title
             FROM comments c
             JOIN articles a ON a.id=c.article_id
             ORDER BY c.created_at DESC
             LIMIT 5'
        )->fetchAll();

        $categoryDistribution = $pdo->query(
            'SELECT c.name, COUNT(a.id) AS total
             FROM categories c
             LEFT JOIN articles a ON a.category_id = c.id
             GROUP BY c.id
             ORDER BY total DESC, c.name ASC'
        )->fetchAll();

        view('admin/dashboard', compact('stats', 'latestArticles', 'pendingArticles', 'recentComments', 'categoryDistribution'));
    }

    public function articles(): void
    {
        Auth::requireRole(['admin']);
        $pdo = DB::conn();
        $keyword = trim($_GET['q'] ?? '');
        $status  = $_GET['status'] ?? '';

        $where  = [];
        $params = [];

        if ($keyword) {
            $where[]           = '(a.title LIKE :kw OR a.slug LIKE :kw)';
            $params['kw']      = '%' . $keyword . '%';
        }
        if ($status && in_array($status, ['draft', 'pending', 'published'], true)) {
            $where[]           = 'a.status = :status';
            $params['status']  = $status;
        }

        $sql = 'SELECT a.id,a.title,a.slug,a.status,a.published_at,a.updated_at,a.cover_image,a.like_count,a.comment_count,
                       c.name AS category
                FROM articles a 
                LEFT JOIN categories c ON c.id=a.category_id';
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY a.updated_at DESC, a.created_at DESC';

        $st = $pdo->prepare($sql);
        foreach ($params as $key => $val) {
            $st->bindValue(':' . $key, $val);
        }
        $st->execute();
        $rows = $st->fetchAll();

        $statusCounts = $pdo->query('SELECT status, COUNT(*) AS total FROM articles GROUP BY status')
            ->fetchAll(PDO::FETCH_KEY_PAIR);

        view('admin/articles', compact('rows', 'statusCounts', 'keyword', 'status'));
    }

    public function articleForm($id = null): void
    {
        Auth::requireRole(['admin']);
        $categories = Category::all();
        $row = null;
        if ($id) {
            $st = DB::conn()->prepare('SELECT * FROM articles WHERE id=?');
            $st->execute([$id]);
            $row = $st->fetch();
        }
        view('admin/article_form', compact('row', 'categories'));
    }

    public function articleSave(): void
    {
        Auth::requireRole(['admin']);
        csrf_check();

        $id          = $_POST['id'] ?? null;
        $title       = trim($_POST['title'] ?? '');
        $slug        = trim($_POST['slug'] ?? '') ?: slugify($title);
        $excerpt     = trim($_POST['excerpt'] ?? '');
        $content     = trim($_POST['body'] ?? '');
        $category_id = (int)($_POST['category_id'] ?? 0);
        $status      = $_POST['status'] ?? 'draft';
        $cover_image = $_POST['old_cover'] ?? null;
        $heroVideo   = trim($_POST['hero_video_url'] ?? '');
        $location    = trim($_POST['location'] ?? '');
        $readingTime = (int)($_POST['reading_time'] ?? 0) ?: null;
        $publishedAt = ($status === 'published') ? now() : null;

        if ($upload = $this->storeUpload('cover_image', 'covers')) {
            $cover_image = $upload;
        }

        if ($id) {
            $sql = 'UPDATE articles 
                    SET title=?, slug=?, excerpt=?, content=?, category_id=?, status=?, cover_image=?, hero_video_url=?, reading_time=?, location=?, updated_at=NOW(), published_at=? 
                    WHERE id=?';
            $args = [$title, $slug, $excerpt, $content, $category_id, $status, $cover_image, $heroVideo ?: null, $readingTime, $location ?: null, $publishedAt, $id];
        } else {
            $sql = 'INSERT INTO articles
                    (title,slug,excerpt,content,cover_image,hero_video_url,reading_time,location,category_id,author_id,status,created_at,published_at) 
                    VALUES(?,?,?,?,?,?,?,?,?,?,?,NOW(),?)';
            $args = [$title, $slug, $excerpt, $content, $cover_image, $heroVideo ?: null, $readingTime, $location ?: null, $category_id, $_SESSION['user']['id'], $status, $status === 'published' ? $publishedAt : null];
        }

        $st = DB::conn()->prepare($sql);
        $st->execute($args);

        $_SESSION['flash_ok'] = $id ? 'Đã cập nhật bài viết.' : 'Đã tạo bài viết mới.';
        header('Location: ' . url('admin/articles'));
        exit;
    }

    public function articleDelete($id): void
    {
        Auth::requireRole(['admin']);
        csrf_check();
        $st = DB::conn()->prepare('DELETE FROM articles WHERE id=?');
        $st->execute([$id]);
        $_SESSION['flash_ok'] = 'Đã xóa bài viết.';
        header('Location: ' . url('admin/articles'));
        exit;
    }

    public function categories(): void
    {
        Auth::requireRole(['admin']);
        $rows = DB::conn()->query(
            'SELECT c.*, COUNT(a.id) AS total_articles
             FROM categories c
             LEFT JOIN articles a ON a.category_id = c.id
             GROUP BY c.id
             ORDER BY c.name'
        )->fetchAll();
        view('admin/categories', compact('rows'));
    }

    public function categorySave(): void
    {
        Auth::requireRole(['admin']);
        csrf_check();
        $id   = $_POST['id'] ?? null;
        $name = trim($_POST['name'] ?? '');
        $slug = trim($_POST['slug'] ?? '') ?: slugify($name);

        if ($id) {
            $st = DB::conn()->prepare('UPDATE categories SET name=?, slug=? WHERE id=?');
            $st->execute([$name, $slug, $id]);
            $_SESSION['flash_ok'] = 'Đã cập nhật chuyên mục.';
        } else {
            $st = DB::conn()->prepare('INSERT INTO categories(name,slug) VALUES(?,?)');
            $st->execute([$name, $slug]);
            $_SESSION['flash_ok'] = 'Đã tạo chuyên mục mới.';
        }

        header('Location: ' . url('admin/categories'));
        exit;
    }

    public function comments(): void
    {
        Auth::requireRole(['admin']);
        $rows = DB::conn()->query(
            'SELECT c.*, a.title AS article_title, a.slug AS article_slug
             FROM comments c
             JOIN articles a ON a.id = c.article_id
             ORDER BY c.created_at DESC'
        )->fetchAll();
        view('admin/comments', compact('rows'));
    }

    public function commentToggle($id): void
    {
        Auth::requireRole(['admin']);
        csrf_check();
        DB::conn()->prepare('UPDATE comments SET approved = IF(approved=1,0,1) WHERE id=?')->execute([$id]);
        $_SESSION['flash_ok'] = 'Đã cập nhật trạng thái bình luận.';
        header('Location: ' . url('admin/comments'));
        exit;
    }

    public function commentDelete($id): void
    {
        Auth::requireRole(['admin']);
        csrf_check();
        DB::conn()->prepare('DELETE FROM comments WHERE id=?')->execute([$id]);
        $_SESSION['flash_ok'] = 'Đã xóa bình luận.';
        header('Location: ' . url('admin/comments'));
        exit;
    }

    public function loginForm(): void
    {
        require APP_PATH . '/views/admin/login.php';
    }

    public function login(): void
    {
        csrf_check();
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (Auth::attempt($email, $password)) {
            $_SESSION['flash_ok'] = 'Đăng nhập thành công.';
            header('Location: ' . url(''));
            exit;
        }

        $_SESSION['flash_err'] = 'Email hoặc mật khẩu không đúng.';
        header('Location: ' . url('login?error=1'));
        exit;
    }

    public function logout(): void
    {
        Auth::logout();
        $_SESSION['flash_ok'] = 'Đăng xuất thành công.';
        header('Location: ' . url(''));
        exit;
    }

    public function mediaUpload(): void
    {
        Auth::requireRole(['admin']);
        csrf_check();

        if (empty($_FILES['file']['name'])) {
            json_response(['error' => 'No file uploaded'], 422);
        }

        $url = $this->storeUpload('file', 'covers');
        json_response(['url' => $url]);
    }

    public function registerForm(): void
    {
        require APP_PATH . '/views/admin/register.php';
    }

    public function registerSave(): void
    {
        csrf_check();

        $name      = trim($_POST['name'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $password  = $_POST['password'] ?? '';
        $confirm   = $_POST['password_confirm'] ?? '';

        if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['register_error'] = 'Vui lòng nhập họ tên và email hợp lệ.';
            header('Location: ' . url('register'));
            exit;
        }
        if (strlen($password) < 6) {
            $_SESSION['register_error'] = 'Mật khẩu tối thiểu 6 ký tự.';
            header('Location: ' . url('register'));
            exit;
        }
        if ($password !== $confirm) {
            $_SESSION['register_error'] = 'Mật khẩu xác nhận không khớp.';
            header('Location: ' . url('register'));
            exit;
        }

        $st = DB::conn()->prepare('SELECT COUNT(*) FROM users WHERE email=?');
        $st->execute([$email]);
        if ($st->fetchColumn() > 0) {
            $_SESSION['register_error'] = 'Email này đã được sử dụng.';
            header('Location: ' . url('register'));
            exit;
        }

        $avatar = asset('img/avatar-default.png');
        $hash   = password_hash($password, PASSWORD_DEFAULT);

        $insert = DB::conn()->prepare(
            'INSERT INTO users (name,nickname,email,avatar,password,role,created_at) 
             VALUES (?,?,?,?,?,"user",NOW())'
        );
        $insert->execute([$name, $name, $email, $avatar, $hash]);

        $_SESSION['register_success'] = 'Đăng ký thành công! Bạn có thể đăng nhập ngay bên dưới.';
        header('Location: ' . url('register'));
        exit;
    }

    public function account(): void
    {
        Auth::requireLogin();
        if (($_SESSION['user']['role'] ?? null) === 'admin') {
            header('Location: ' . url('admin'));
            exit;
        }
        $uid = $_SESSION['user']['id'];
        $st = DB::conn()->prepare('SELECT id,name,nickname,email,phone,avatar,bio,role FROM users WHERE id=?');
        $st->execute([$uid]);
        $me = $st->fetch();
        view('public/account', compact('me'));
    }

    public function accountSave(): void
    {
        Auth::requireLogin();
        if (($_SESSION['user']['role'] ?? null) === 'admin') {
            header('Location: ' . url('admin'));
            exit;
        }
        csrf_check();
        $uid      = $_SESSION['user']['id'];
        $nickname = trim($_POST['nickname'] ?? '') ?: $_SESSION['user']['name'];
        $phone    = trim($_POST['phone'] ?? '') ?: null;
        $bio      = trim($_POST['bio'] ?? '') ?: null;
        $avatar   = $_SESSION['user']['avatar'] ?? asset('img/avatar-default.png');

        if ($upload = $this->storeUpload('avatar', 'avatars')) {
            $avatar = $upload;
        }

        $st = DB::conn()->prepare('UPDATE users SET nickname=?, phone=?, bio=?, avatar=? WHERE id=?');
        $st->execute([$nickname, $phone, $bio, $avatar, $uid]);

        Auth::refresh();

        $_SESSION['flash_ok'] = 'Cập nhật hồ sơ thành công.';
        header('Location: ' . url('account'));
        exit;
    }

    public function accountPassword(): void
    {
        Auth::requireLogin();
        if (($_SESSION['user']['role'] ?? null) === 'admin') {
            header('Location: ' . url('admin'));
            exit;
        }
        csrf_check();

        $uid      = $_SESSION['user']['id'];
        $current  = $_POST['current_password'] ?? '';
        $new      = $_POST['new_password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        if (strlen($new) < 6) {
            $_SESSION['flash_err'] = 'Mật khẩu mới tối thiểu 6 ký tự.';
            header('Location: ' . url('account'));
            exit;
        }
        if ($new !== $confirm) {
            $_SESSION['flash_err'] = 'Xác nhận mật khẩu không khớp.';
            header('Location: ' . url('account'));
            exit;
        }

        $st = DB::conn()->prepare('SELECT password FROM users WHERE id=?');
        $st->execute([$uid]);
        $hash = $st->fetchColumn();

        if (!$hash || !password_verify($current, $hash)) {
            $_SESSION['flash_err'] = 'Mật khẩu hiện tại không đúng.';
            header('Location: ' . url('account'));
            exit;
        }

        $up = DB::conn()->prepare('UPDATE users SET password=? WHERE id=?');
        $up->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);

        $_SESSION['flash_ok'] = 'Đổi mật khẩu thành công.';
        header('Location: ' . url('account'));
        exit;
    }

    public function forgotPassword(): void
    {
        $otpEmail = $_SESSION['otp_email'] ?? '';
        $otpFocus = !empty($_SESSION['otp_focus']);
        unset($_SESSION['otp_focus']);
        view('public/forgot_password', compact('otpEmail', 'otpFocus'));
    }

    public function forgotPasswordSend(): void
    {
        csrf_check();
        $pdo   = DB::conn();
        $email = strtolower(trim($_POST['email'] ?? ''));
        unset($_SESSION['reset_preview']);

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

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            unset($_SESSION['otp_email']);
            $_SESSION['flash_err'] = 'Vui lòng nhập email hợp lệ.';
            header('Location: ' . url('password/forgot'));
            return;
        }

        if (!empty($_SESSION['user']['email'])) {
            $currentEmail = strtolower($_SESSION['user']['email']);
            if ($currentEmail && $currentEmail !== $email) {
                $_SESSION['flash_err'] = 'Email yêu cầu OTP phải trùng email đang đăng nhập.';
                header('Location: ' . url('password/forgot'));
                return;
            }
        }

        $cooldownKey = 'forgot_last_request';
        $lastRequest = (int)($_SESSION[$cooldownKey] ?? 0);
        if ($lastRequest && (time() - $lastRequest) < 60) {
            $_SESSION['flash_err'] = 'Bạn vừa gửi yêu cầu. Vui lòng thử lại sau ít phút.';
            header('Location: ' . url('password/forgot'));
            return;
        }
        $_SESSION[$cooldownKey] = time();

        $st = $pdo->prepare('SELECT id,email FROM users WHERE email=? LIMIT 1');
        $st->execute([$email]);
        $u = $st->fetch();
        if (!$u) {
            unset($_SESSION['otp_email']);
            $_SESSION['flash_err'] = 'Email này chưa được đăng ký.';
            header('Location: ' . url('password/forgot'));
            return;
        }

        $tokenPlain = bin2hex(random_bytes(32));
        $tokenHash  = hash('sha256', $tokenPlain);
        $otpPlain   = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $otpHash    = hash('sha256', $otpPlain);
        $expires    = date('Y-m-d H:i:s', time() + 300);

        $pdo->prepare('DELETE FROM password_resets WHERE user_id=?')->execute([$u['id']]);
        $pdo->prepare('INSERT INTO password_resets(user_id,token,otp_hash,expires_at,requested_ip,requested_agent) VALUES(?,?,?,?,?,?)')
            ->execute([
                $u['id'],
                $tokenHash,
                $otpHash,
                $expires,
                $_SERVER['REMOTE_ADDR'] ?? null,
                substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 250)
            ]);

        $link = url('password/reset') . '?token=' . urlencode($tokenPlain);
        notify_password_reset($u['email'], $otpPlain, $link, $expires);

        $_SESSION['otp_email'] = strtolower($u['email']);
        $_SESSION['otp_focus'] = true;

        $_SESSION['flash_ok'] = 'Mã OTP đã được gửi tới ' . $u['email'] . '.';
        header('Location: ' . url('password/forgot'));
    }


    public function resetPasswordToken(): void
    {
        $token = trim($_GET['token'] ?? '');
        if ($token === '' || strlen($token) < 10) {
            $_SESSION['flash_err'] = 'Link đặt lại không hợp lệ.';
            header('Location: ' . url('password/forgot'));
            return;
        }

        $pdo = DB::conn();
        $hash = hash('sha256', $token);
        $st = $pdo->prepare('SELECT pr.user_id, pr.expires_at, u.email FROM password_resets pr JOIN users u ON u.id = pr.user_id WHERE pr.token = ? LIMIT 1');
        $st->execute([$hash]);
        $row = $st->fetch();
        if (!$row) {
            $_SESSION['flash_err'] = 'Link dặt lại không còn giá trị.';
            header('Location: ' . url('password/forgot'));
            return;
        }
        if (strtotime($row['expires_at']) < time()) {
            $_SESSION['flash_err'] = 'Link đặt lại đã hết hạn.';
            header('Location: ' . url('password/forgot'));
            return;
        }

        $_SESSION['otp_email'] = strtolower($row['email']);
        $_SESSION['otp_focus'] = True;
        $_SESSION['flash_ok'] = 'Link đặt lại hợp lệ. Nhập mã OTP trong email và đặt mật khẩu mới.';
        header('Location: ' . url('password/forgot'));
    }

    public function resetPasswordOtp(): void
    {
        csrf_check();
        $pdo = DB::conn();
        $email = strtolower(trim($_POST['email'] ?? ''));
        $otp   = trim($_POST['otp'] ?? '');
        $pass  = $_POST['password'] ?? '';
        $confirm = $_POST['confirm'] ?? '';

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['flash_err'] = 'Email không hợp lệ hoặc chưa yêu cầu OTP.';
            header('Location: ' . url('password/forgot'));
            return;
        }
        if (!preg_match('/^\d{6}$/', $otp)) {
            $_SESSION['flash_err'] = 'Mã OTP gồm 6 chữ số.';
            header('Location: ' . url('password/forgot'));
            return;
        }
        if (strlen($pass) < 6 || $pass !== $confirm) {
            $_SESSION['flash_err'] = 'Mật khẩu mới phải >= 6 ký tự và trùng xác nhận.';
            header('Location: ' . url('password/forgot'));
            return;
        }

        $st = $pdo->prepare('SELECT id FROM users WHERE email=? LIMIT 1');
        $st->execute([$email]);
        $user = $st->fetch();
        if (!$user) {
            $_SESSION['flash_err'] = 'Email không tồn tại.';
            header('Location: ' . url('password/forgot'));
            return;
        }

        $st = $pdo->prepare('SELECT * FROM password_resets WHERE user_id=? LIMIT 1');
        $st->execute([$user['id']]);
        $row = $st->fetch();
        if (!$row) {
            $_SESSION['flash_err'] = 'Mã OTP đã hết hạn hoặc chưa yêu cầu đặt lại.';
            header('Location: ' . url('password/forgot'));
            return;
        }
        if (strtotime($row['expires_at']) < time()) {
            $_SESSION['flash_err'] = 'Mã OTP đã hết hạn.';
            header('Location: ' . url('password/forgot'));
            return;
        }
        if (!hash_equals($row['otp_hash'], hash('sha256', $otp))) {
            $_SESSION['flash_err'] = 'Mã OTP không chính xác.';
            header('Location: ' . url('password/forgot'));
            return;
        }

        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $pdo->prepare('UPDATE users SET password=? WHERE id=?')->execute([$hash, $user['id']]);
        $pdo->prepare('DELETE FROM password_resets WHERE user_id=?')->execute([$user['id']]);

        $_SESSION['flash_ok'] = 'Đặt lại mật khẩu thành công. Bạn có thể đăng nhập.';
        unset($_SESSION['otp_email'], $_SESSION['reset_preview']);
        header('Location: ' . url('login'));
    }

    private function storeUpload(string $field, string $subFolder = ''): ?string
    {
        if (empty($_FILES[$field]['name'])) {
            return null;
        }

        $cleanName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $_FILES[$field]['name']);
        $filename  = time() . '_' . $cleanName;
        $relative  = trim($subFolder, '/');
        $targetDir = rtrim(UPLOAD_PATH, '/') . ($relative ? '/' . $relative : '') . '/';

        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0777, true);
        }

        $target = $targetDir . $filename;
        if (move_uploaded_file($_FILES[$field]['tmp_name'], $target)) {
            $publicPath = ($relative ? $relative . '/' : '') . $filename;
            return upload_url($publicPath);
        }

        return null;
    }
}
