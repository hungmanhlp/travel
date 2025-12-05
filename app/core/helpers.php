<?php
// app/core/helpers.php
function e($str) { return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8'); }

function app_base_url(): string {
    if (!empty(APP_URL)) {
        return rtrim(APP_URL, '/');
    }
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptDir = '';
    if (!empty($_SERVER['SCRIPT_NAME'])) {
        $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    }
    return rtrim($scheme . '://' . $host . $scriptDir, '/');
}

function url($path='') { return app_base_url() . '/' . ltrim($path, '/'); }
function asset($path) { return url('assets/' . ltrim($path, '/')); }
function upload_url($path) { return url('uploads/' . ltrim($path, '/')); }
function now() { return date('Y-m-d H:i:s'); }
function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}
function csrf_field() {
    return '<input type="hidden" name="_token" value="' . csrf_token() . '">';
}
function csrf_check(?string $incomingToken = null) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $incomingToken ?? ($_POST['_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null));
        $ok = $token && hash_equals($_SESSION['csrf'] ?? '', $token);
        if (!$ok) { http_response_code(419); die('CSRF token mismatch'); }
    }
}
function wants_json(): bool {
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $xhr = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
    return str_contains($accept, 'application/json') || strtolower($xhr) === 'xmlhttprequest';
}
function paginate($total, $perPage, $page, $baseUrl) {
    $pages = max(1, ceil($total / $perPage));
    $html = '<nav class="pagination">';
    for ($i=1; $i<=$pages; $i++) {
        $active = $i == $page ? ' class="active"' : '';
        $html .= '<a' . $active . ' href="' . e($baseUrl) . (strpos($baseUrl,'?')!==false?'&':'?') . 'page=' . $i . '">' . $i . '</a>';
    }
    $html .= '</nav>';
    return $html;
}

function json_response(array $data, int $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function slugify(string $text): string {
    $converted = @iconv('UTF-8', 'ASCII//TRANSLIT', $text);
    if ($converted !== false) {
        $text = $converted;
    }
    $text = preg_replace('~[^\\pL\\d]+~u', '-', $text);
    $text = trim($text, '-');
    $text = strtolower($text);
    $text = preg_replace('~[^-a-z0-9]+~', '', $text);
    return $text ?: 'bai-viet-' . time();
}

function mailer_send_plain(string $to, string $subject, string $body, string $altBody = ''): bool {
    if (trim($to) === '') return false;
    $host      = getenv('MAIL_SMTP_HOST') ?: 'smtp.gmail.com';
    $port      = (int)(getenv('MAIL_SMTP_PORT') ?: 587);
    $username  = getenv('MAIL_SMTP_USER') ?: 'lhoa98182@gmail.com';
    $password  = getenv('MAIL_SMTP_PASS') ?: 'lggffjcsemmtyhcq';
    $fromEmail = getenv('MAIL_FROM_ADDRESS') ?: ($username ?: 'no-reply@travelnews.local');
    $fromName  = getenv('MAIL_FROM_NAME') ?: (APP_NAME ?? 'TravelNews');

    if (class_exists(\PHPMailer\PHPMailer\PHPMailer::class) && $username && $password) {
        try {
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            $mail->CharSet = 'UTF-8';
            $mail->isSMTP();
            $mail->Host = $host;
            $mail->Port = $port;
            $mail->SMTPAuth = true;
            $mail->SMTPSecure = $port === 465
                ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
                : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Username = $username;
            $mail->Password = $password;
            $mail->setFrom($fromEmail, $fromName);
            $mail->addAddress($to);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $body;
            $mail->AltBody = $altBody ?: strip_tags($body);
            if ($mail->send()) {
                return true;
            }
        } catch (\Throwable $e) {
            error_log('Mailer error: ' . $e->getMessage());
        }
    }

    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'From: ' . sprintf('%s <%s>', $fromName, $fromEmail),
        'Reply-To: ' . $fromEmail,
    ];
    return @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, implode("\r\n", $headers));
}

function notify_password_reset(string $email, string $otp, string $link, string $expiresAt): void {
    $site = APP_NAME ?? 'TravelNews';
    $html = [];
    $html[] = '<p>Xin chào,</p>';
    $html[] = '<p>Bạn (hoặc ai đó) vừa yêu cầu đặt lại mật khẩu trên <strong>' . e($site) . '</strong>.</p>';
    $html[] = '<p><strong>Mã OTP:</strong> ' . e($otp) . '<br><strong>Hết hạn:</strong> ' . date('H:i d/m/Y', strtotime($expiresAt)) . '</p>';
    $html[] = '<p>Bạn có thể nhập mã OTP tại trang “Quên mật khẩu” hoặc bấm <a href="' . e($link) . '">vào đây</a> để đặt lại ngay.</p>';
    $html[] = '<p>Nếu không phải bạn, hãy bỏ qua email này.</p>';
    $html[] = '<p>Trân trọng,<br>' . e($site) . '</p>';

    $plain = [];
    $plain[] = 'Xin chào,';
    $plain[] = 'Bạn (hoặc ai đó) vừa yêu cầu đặt lại mật khẩu trên ' . $site . '.';
    $plain[] = 'Mã OTP: ' . $otp . ' | Hết hạn: ' . date('H:i d/m/Y', strtotime($expiresAt));
    $plain[] = 'Liên kết: ' . $link;
    $plain[] = 'Nếu không phải bạn, hãy bỏ qua email này.';
    $plain[] = 'Trân trọng, ' . $site;

    mailer_send_plain($email, 'Mã OTP đặt lại mật khẩu', implode("\n", $html), implode("\n", $plain));
}

function render_article_content(?string $content): string {
    $content = $content ?? '';
    if (trim($content) === '') {
        return '';
    }
    // Nếu nội dung đã có thẻ HTML (img, p, iframe...), giữ nguyên
    if (preg_match('/<(img|iframe|p|div|figure)\b/i', $content)) {
        return $content;
    }
    $paragraphs = array_filter(array_map('trim', preg_split("/\r?\n\r?\n+/", $content)));
    if (empty($paragraphs)) {
        return nl2br(e($content));
    }
    $html = '';
    foreach ($paragraphs as $para) {
        $html .= '<p>' . nl2br(e($para)) . '</p>';
    }
    return $html;
}
