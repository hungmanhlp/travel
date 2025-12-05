<?php
// public/index.php

session_start();
header('Content-Type: text/html; charset=utf-8');

// Load cấu hình
require_once __DIR__ . '/../config/config.php';

// Load core
@require_once __DIR__ . '/../vendor/autoload.php';
require_once APP_PATH . '/core/DB.php';
require_once APP_PATH . '/core/helpers.php';
require_once APP_PATH . '/core/Router.php';
require_once APP_PATH . '/core/view.php';
require_once APP_PATH . '/core/Auth.php';
require_once APP_PATH . '/core/Schema.php';

// Ensure required tables/columns exist
\App\Core\Schema::ensure();

// Load models
require_once APP_PATH . '/models/Article.php';
require_once APP_PATH . '/models/Category.php';
require_once APP_PATH . '/models/Comment.php';
require_once APP_PATH . '/models/User.php';
require_once APP_PATH . '/models/Reaction.php';
require_once APP_PATH . '/models/Bookmark.php';
require_once APP_PATH . '/models/Media.php';

// Load controllers
require_once APP_PATH . '/controllers/PublicController.php';
require_once APP_PATH . '/controllers/AdminController.php';
require_once APP_PATH . '/controllers/MediaController.php';

use App\Core\Router;

// Khởi tạo router
$router = new Router();

// Load định nghĩa routes từ app/routes.php
require_once __DIR__ . '/../app/routes.php';

// Chạy router
$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
