<?php
// config/config.php
// Load environment from .env (simple parser)
$envFile = __DIR__ . '/.env';
if (!file_exists($envFile)) {
    // fallback to example if missing (dev convenience)
    $envFile = __DIR__ . '/.env.example';
}
$vars = [];
foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
    if (strpos(trim($line), '#') === 0) continue;
    if (!str_contains($line, '=')) continue;
    [$k, $v] = array_map('trim', explode('=', $line, 2));
    $vars[$k] = $v;
    // expose to getenv for helpers needing them
    if (getenv($k) === false) {
        putenv($k . '=' . $v);
    }
}

$configuredAppUrl = rtrim($vars['APP_URL'] ?? '', '/');
if (!$configuredAppUrl) {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptDir = '';
    if (!empty($_SERVER['SCRIPT_NAME'])) {
        $scriptDir = rtrim(str_replace('\\','/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    }
    $configuredAppUrl = rtrim($scheme . '://' . $host . $scriptDir, '/');
}

define('DB_HOST', $vars['DB_HOST'] ?? 'localhost');
define('DB_NAME', $vars['DB_NAME'] ?? 'travelnews');
define('DB_USER', $vars['DB_USER'] ?? 'root');
define('DB_PASS', $vars['DB_PASS'] ?? '');
define('APP_ENV', $vars['APP_ENV'] ?? 'production');
define('APP_URL', $configuredAppUrl);
define('APP_NAME', $vars['APP_NAME'] ?? 'TravelNews');
date_default_timezone_set($vars['APP_TIMEZONE'] ?? 'Asia/Ho_Chi_Minh');

// Paths
define('BASE_PATH', realpath(dirname(__DIR__)));
define('APP_PATH', BASE_PATH . '/app');
define('PUBLIC_PATH', BASE_PATH . '/public');
define('UPLOAD_PATH', PUBLIC_PATH . '/uploads');
define('ASSETS_URL', APP_URL . '/assets');
