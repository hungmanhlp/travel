<?php
// app/core/view.php
function view(string $template, array $data = []): void {
    extract($data);

    if (!defined('APP_NAME')) {
        require_once __DIR__ . '/../../config/config.php';
        require_once __DIR__ . '/helpers.php';
        require_once __DIR__ . '/Auth.php';
    }

    if (str_starts_with($template, 'admin/')) {
        $adminView = $template;
        include APP_PATH . '/views/admin/layout.php';
        return;
    }

    include APP_PATH . '/views/partials/head.php';
    include APP_PATH . '/views/' . $template . '.php';
    include APP_PATH . '/views/partials/foot.php';
}
