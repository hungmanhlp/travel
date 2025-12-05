<?php
header('Content-Type: application/json; charset=utf-8');

$configPath = __DIR__ . '/../config/chatbot.php';
$config = file_exists($configPath) ? require $configPath : [];
$envAccount = getenv('CHATBOT_ACCOUNT_ID') ?: '';
$envToken   = getenv('CHATBOT_API_TOKEN') ?: '';
$accountId  = trim($envAccount ?: ($config['account_id'] ?? ''));
$apiToken   = trim($envToken ?: ($config['api_token'] ?? ''));
$model      = trim($config['model'] ?? '@cf/meta/llama-3.1-8b-instruct-fast');

function chatbot_json($data) {
  return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
}

if ($accountId === '' || $apiToken === '') {
  http_response_code(500);
  echo chatbot_json(['reply' => 'Chatbot chưa được cấu hình API/Account ID.']);
  exit;
}

$rawBody = file_get_contents('php://input') ?: '';
$input = json_decode($rawBody, true);
if (!is_array($input)) {
  $input = [];
}
$userMessage = trim($input['message'] ?? '');

if ($userMessage === '') {
  echo chatbot_json(['reply' => 'Tin nhắn trống.']);
  exit;
}

$url = "https://api.cloudflare.com/client/v4/accounts/$accountId/ai/v1/chat/completions";
$systemPrompt = 'Bạn là trợ lý du lịch của TravelNews: gợi ý điểm đến, mẹo di chuyển, ẩm thực địa phương, hành trang cần chuẩn bị. Trả lời ngắn gọn, tiếng Việt, thân thiện. Nếu câu hỏi ngoài du lịch hoặc chính sách TravelNews, giải thích ngắn gọn và hướng người dùng quay lại chủ đề du lịch.';

$payload = [
  'model' => $model,
  'messages' => [
    ['role' => 'system', 'content' => $systemPrompt],
    ['role' => 'user', 'content' => $userMessage],
  ],
];

$payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
if ($payloadJson === false) {
  echo chatbot_json(['reply' => 'Không thể mã hoá dữ liệu gửi lên API.']);
  exit;
}

$ch = curl_init($url);
curl_setopt_array($ch, [
  CURLOPT_POST => true,
  CURLOPT_HTTPHEADER => [
    "Authorization: Bearer $apiToken",
    'Content-Type: application/json',
    'Accept: application/json',
  ],
  CURLOPT_POSTFIELDS => $payloadJson,
  CURLOPT_RETURNTRANSFER => true,
  CURLOPT_TIMEOUT => 30,
]);
$res = curl_exec($ch);

if ($res === false) {
  $err = curl_error($ch);
  curl_close($ch);
  echo chatbot_json(['reply' => 'Lỗi kết nối API: ' . $err]);
  exit;
}

curl_close($ch);
$decoded = json_decode($res, true);
if ($decoded === null && json_last_error() !== JSON_ERROR_NONE) {
  echo chatbot_json(['reply' => 'API trả về dữ liệu không hợp lệ.']);
  exit;
}

if (!empty($decoded['errors'])) {
  $msg = $decoded['errors'][0]['message'] ?? 'Không rõ lỗi.';
  echo chatbot_json(['reply' => 'Lỗi API: ' . $msg]);
  exit;
}

$reply = $decoded['result']['response']
  ?? ($decoded['choices'][0]['message']['content'] ?? 'Xin lỗi, mình chưa có câu trả lời phù hợp.');

echo chatbot_json(['reply' => $reply]);
