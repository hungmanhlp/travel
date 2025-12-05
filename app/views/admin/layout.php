<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$me         = $_SESSION['user'] ?? [];
$role       = $me['role'] ?? 'guest';
$pageTitle  = $title ?? ('TravelNews CMS - ' . APP_NAME);
$currentUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
$menu = [
    ['label' => 'Tổng quan',   'icon' => 'bi-speedometer2', 'href' => url('admin')],
    ['label' => 'Bài viết',    'icon' => 'bi-journal-text', 'href' => url('admin/articles')],
    ['label' => 'Chuyên mục',  'icon' => 'bi-tags',         'href' => url('admin/categories')],
    ['label' => 'Bình luận',   'icon' => 'bi-chat-dots',    'href' => url('admin/comments')],
];

$flashSuccess = $_SESSION['flash_ok']  ?? null;
$flashError   = $_SESSION['flash_err'] ?? null;
$csrfToken    = csrf_token();
$adminBase    = rtrim(url(''), '/');
unset($_SESSION['flash_ok'], $_SESSION['flash_err']);
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <meta name="csrf-token" content="<?= e($csrfToken) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/media.css') ?>">
    <script>
        window.App = window.App || {};
        window.App.baseUrl = '<?= e($adminBase) ?>';
    </script>
</head>
<body class="admin-shell">
<aside class="admin-sidebar">
    <div class="brand">
        <span class="logo-circle">TN</span>
        <div>
            <strong>TravelNews</strong>
            <small>Control center</small>
        </div>
    </div>
    <nav class="nav flex-column gap-1 mt-4">
        <?php foreach ($menu as $item):
            $isActive = str_starts_with($currentUri, parse_url($item['href'], PHP_URL_PATH));
        ?>
            <a class="nav-link <?= $isActive ? 'active' : '' ?>" href="<?= $item['href'] ?>">
                <i class="bi <?= $item['icon'] ?>"></i>
                <?= e($item['label']) ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-footer">
        <p class="text-muted small mb-1">Đăng nhập bằng</p>
        <div class="d-flex align-items-center gap-2">
            <img src="<?= e($me['avatar'] ?? asset('img/avatar-default.png')) ?>" alt="avatar" class="rounded-circle" width="40" height="40">
            <div>
                <strong><?= e($me['nickname'] ?? $me['name'] ?? 'Admin') ?></strong>
                <small class="text-muted"><?= e($me['email'] ?? '') ?></small>
            </div>
        </div>
        <a class="btn btn-outline-light w-100 mt-3" href="<?= url('logout') ?>"><i class="bi bi-box-arrow-right"></i> Đăng xuất</a>
    </div>
</aside>

<div class="admin-main">
    <header class="admin-topbar">
        <button class="btn btn-outline-light d-lg-none" data-sidebar-toggle>
            <i class="bi bi-list"></i>
        </button>
        <form class="top-search d-none d-md-flex" method="get" action="<?= url('admin/articles') ?>">
            <i class="bi bi-search"></i>
            <input type="search" name="q" placeholder="Tìm bài viết, chuyên mục..." value="<?= e($_GET['q'] ?? '') ?>">
        </form>
        <div class="top-actions">
            <a class="btn btn-outline-light" href="<?= url('') ?>" target="_blank"><i class="bi bi-globe"></i> Xem website</a>
            <a class="btn btn-primary" href="<?= url('admin/article/form') ?>"><i class="bi bi-pencil-square"></i> Viết bài</a>
        </div>
    </header>

    <main class="admin-content">
        <?php if ($flashSuccess): ?>
            <div class="alert alert-success shadow-sm"><?= e($flashSuccess) ?></div>
        <?php endif; ?>
        <?php if ($flashError): ?>
            <div class="alert alert-danger shadow-sm"><?= e($flashError) ?></div>
        <?php endif; ?>

        <?php include APP_PATH . '/views/' . $adminView . '.php'; ?>
    </main>
</div>

<?php include APP_PATH . '/views/partials/media_modal.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/media.js') ?>"></script>
<script src="<?= asset('js/admin.js') ?>"></script>
</body>
</html>
