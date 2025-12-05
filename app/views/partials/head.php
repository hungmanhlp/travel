<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../../config/config.php';
require_once APP_PATH . '/core/DB.php';
require_once APP_PATH . '/core/helpers.php';
require_once APP_PATH . '/core/view.php';
require_once APP_PATH . '/core/Auth.php';
require_once APP_PATH . '/models/Category.php';

use App\Core\Auth;
use App\Models\Category;

$me         = $_SESSION['user'] ?? null;
$role       = $me['role'] ?? null;
$nick       = $me['nickname'] ?? ($me['name'] ?? null);
$ava        = $me['avatar'] ?? asset('img/avatar-default.png');
$categories = Category::all();
$baseUrl    = app_base_url();
$csrf       = csrf_token();
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? APP_NAME) ?></title>
  <meta name="description" content="<?= e($meta_description ?? 'Tin tức du lịch, điểm đến, mẹo hay và trải nghiệm thực tế tại TravelNews') ?>">
  <meta name="csrf-token" content="<?= $csrf ?>">
  <link rel="icon" href="<?= asset('img/logo.png') ?>">

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/media.css') ?>">

  <script>
    window.App = {
      baseUrl: '<?= e($baseUrl) ?>',
      csrf: '<?= e($csrf) ?>',
      loggedIn: <?= json_encode(Auth::check()) ?>,
    };
  </script>
</head>
<body>
  <div class="page-wrapper">
    <header class="site-header shadow-sm">
      <div class="container d-flex justify-content-between align-items-center py-3">
        <div class="d-flex align-items-center gap-2">
          <a class="logo text-decoration-none d-flex align-items-center gap-2" href="<?= url('') ?>">
            <img src="<?= asset('img/logo.png') ?>" alt="<?= e(APP_NAME) ?> logo" class="logo-image" width="140" height="140">
          </a>
        </div>

        <nav class="main-nav d-none d-lg-flex align-items-center gap-3">
          <a href="<?= url('') ?>">Trang chủ</a>
          <?php foreach (array_slice($categories, 0, 3) as $cat): ?>
            <a href="<?= url('category/' . e($cat['slug'])) ?>"><?= e($cat['name']) ?></a>
          <?php endforeach; ?>
        </nav>

        <div class="header-actions d-flex align-items-center gap-2">
          <button class="btn btn-outline-light btn-sm" data-search-trigger>
            <i class="bi bi-search"></i> <span class="d-none d-md-inline">Tìm nhanh</span>
          </button>
          <?php if (Auth::check()): ?>
            <a class="btn btn-primary btn-sm d-none d-md-inline-flex" href="<?= url('write') ?>">
              <i class="bi bi-pencil-square me-1"></i> Viết bài
            </a>
            <div class="dropdown">
              <button class="btn btn-outline-light btn-sm dropdown-toggle d-flex align-items-center gap-2" data-bs-toggle="dropdown">
                <img src="<?= e($ava) ?>" alt="avatar" class="rounded-circle" width="32" height="32">
                <span class="d-none d-lg-inline"><?= e($nick) ?></span>
              </button>
              <ul class="dropdown-menu dropdown-menu-end shadow">
                <li class="px-3 py-2 text-center">
                  <img src="<?= e($ava) ?>" class="rounded-circle mb-2" width="64" height="64">
                  <div class="fw-semibold"><?= e($nick) ?></div>
                  <div class="text-muted small"><?= e($me['email']) ?></div>
                  <?php if (!empty($role)): ?><span class="badge bg-secondary mt-1"><?= e($role) ?></span><?php endif; ?>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="<?= url('account') ?>"><i class="bi bi-person"></i> Tài khoản</a></li>
                <li><a class="dropdown-item" href="<?= url('saved') ?>"><i class="bi bi-bookmark-heart"></i> Đã lưu</a></li>
                <li><a class="dropdown-item" href="<?= url('my-articles') ?>"><i class="bi bi-journal-text"></i> Bài viết của tôi</a></li>
                <li><a class="dropdown-item" href="<?= url('password/forgot') ?>"><i class="bi bi-key"></i> Quên / đổi mật khẩu</a></li>
                <?php if (in_array($role, ['admin','editor'], true)): ?>
                  <li><a class="dropdown-item" href="<?= url('admin') ?>"><i class="bi bi-speedometer2"></i> Quản trị</a></li>
                <?php endif; ?>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-danger" href="<?= url('logout') ?>">Đăng xuất</a></li>
              </ul>
            </div>
          <?php else: ?>
            <a class="btn btn-link text-white" href="<?= url('login') ?>">Đăng nhập</a>
            <a class="btn btn-primary btn-sm" href="<?= url('register') ?>">Đăng ký</a>
          <?php endif; ?>
        </div>
      </div>
      <div class="search-panel" data-search-panel>
        <div class="container">
          <form class="search-form" action="<?= url('search') ?>" method="get">
            <i class="bi bi-search"></i>
            <input type="search" name="q" placeholder="Tìm bài viết, điểm đến, món ăn..." autocomplete="off" data-search-input>
            <button type="button" class="btn-close btn-close-white" data-search-close></button>
          </form>
          <div class="search-suggestions" data-search-results>
            <p class="text-muted small mb-0">Gõ ít nhất 2 ký tự để tìm kiếm realtime.</p>
          </div>
        </div>
      </div>
    </header>

    <main class="page-content container py-4">
