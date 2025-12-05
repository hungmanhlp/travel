<?php
use App\Controllers\PublicController;
use App\Controllers\AdminController;
use App\Controllers\MediaController;

// Public
$router->get('/', [new PublicController, 'home']);
$router->get('/category/([a-z0-9-]+)', [new PublicController, 'category']);
$router->get('/article/([a-z0-9-]+)', [new PublicController, 'article']);
$router->post('/article/([a-z0-9-]+)/comment', [new PublicController, 'comment']);
$router->post('/article/([a-z0-9-]+)/react', [new PublicController, 'react']);
$router->post('/article/([a-z0-9-]+)/save', [new PublicController, 'bookmark']);
$router->get('/search', [new PublicController, 'search']);
$router->get('/api/search', [new PublicController, 'searchApi']);
$router->get('/write', [new PublicController, 'writeForm']);
$router->post('/write', [new PublicController, 'writeStore']);
$router->get('/saved', [new PublicController, 'saved']);
$router->get('/my-articles', [new PublicController, 'myArticles']);

// Auth
$router->get('/login', [new AdminController, 'loginForm']);
$router->post('/login', [new AdminController, 'login']);
$router->get('/logout', [new AdminController, 'logout']);
$router->get('/password/forgot', [new AdminController, 'forgotPassword']);
$router->get('/password/reset', [new AdminController, 'resetPasswordToken']);
$router->post('/password/forgot', [new AdminController, 'forgotPasswordSend']);
$router->post('/password/reset-otp', [new AdminController, 'resetPasswordOtp']);
$router->post('/api/chatbot', function() {
    require APP_PATH . '/../chatbot/chatbot.php';
});

// Admin
$router->get('/admin', [new AdminController, 'dashboard']);
$router->get('/admin/articles', [new AdminController, 'articles']);
$router->get('/admin/article/form', [new AdminController, 'articleForm']);       // th?m m?i
$router->get('/admin/article/form/([0-9]+)', [new AdminController, 'articleForm']); // s?a
$router->post('/admin/article/save', [new AdminController, 'articleSave']);
$router->post('/admin/article/delete/([0-9]+)', [new AdminController, 'articleDelete']);

$router->get('/admin/categories', [new AdminController, 'categories']);
$router->post('/admin/category/save', [new AdminController, 'categorySave']);
$router->get('/admin/comments', [new AdminController, 'comments']);
$router->post('/admin/comment/toggle/([0-9]+)', [new AdminController, 'commentToggle']);
$router->post('/admin/comment/delete/([0-9]+)', [new AdminController, 'commentDelete']);

// Media API (admin & user)
$router->post('/media/upload', [new MediaController, 'upload']);
$router->get('/media/list', [new MediaController, 'index']);
$router->post('/media/delete', [new MediaController, 'delete']);

$router->get('/register', [new AdminController, 'registerForm']);
$router->post('/register/save', [new AdminController, 'registerSave']);

// Trang tài khoản người dùng
$router->get('/account',                [new AdminController, 'account']);
$router->post('/account/save',          [new AdminController, 'accountSave']);      // lưu avatar/nickname/phone
$router->post('/account/password',      [new AdminController, 'accountPassword']);  // đổi mật khẩu
$router->get('/password/forgot',        [new AdminController, 'forgotPassword']);   // trang quên mật khẩu (đơn giản)
