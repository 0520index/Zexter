<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
  header('Access-Control-Allow-Methods: POST, OPTIONS');
  header('Access-Control-Allow-Headers: Content-Type');
  http_response_code(204);
  exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  respond(405, false, 'Method Not Allowed');
}

$configPath = __DIR__ . '/config.php';
if (!is_file($configPath)) {
  respond(500, false, '設定ファイルが見つかりません。api/config.sample.php を config.php にコピーしてください。');
}

/** @var array $config */
$config = require $configPath;

$raw = file_get_contents('php://input');
$data = [];
$contentType = $_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '';

if (stripos($contentType, 'application/json') !== false) {
  $decoded = json_decode($raw ?: '', true);
  if (!is_array($decoded)) {
    respond(400, false, 'リクエスト形式が正しくありません。');
  }
  $data = $decoded;
} else {
  $data = $_POST;
}

// ハニーポット（スパム対策）。人間には見えない字段。
if (trim((string) ($data['website'] ?? '')) !== '') {
  respond(200, true, '送信ありがとうございました。');
}

$name = trim((string) ($data['name'] ?? ''));
$email = trim((string) ($data['email'] ?? ''));
$tel = trim((string) ($data['tel'] ?? ''));
$topic = trim((string) ($data['topic'] ?? ''));
$message = trim((string) ($data['message'] ?? ''));

$topicLabels = [
  'pest' => '害鳥・害虫・害獣駆除',
  'electric' => '電気工事',
  'cleaning' => '清掃',
  'buyout' => '買い取り販売',
  'ad' => '広告',
  'other' => 'その他・分からない',
];

$errors = [];
if ($name === '' || mb_strlen($name) > 100) {
  $errors[] = 'お名前';
}
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 255) {
  $errors[] = 'メールアドレス';
}
if ($tel !== '' && mb_strlen($tel) > 40) {
  $errors[] = '電話番号';
}
if ($topic === '' || !isset($topicLabels[$topic])) {
  $errors[] = 'ご相談分野';
}
if ($message === '' || mb_strlen($message) > 5000) {
  $errors[] = 'お問い合わせ内容';
}

if ($errors) {
  respond(422, false, '入力内容をご確認ください（' . implode('・', $errors) . '）。');
}

$topicLabel = $topicLabels[$topic];
$ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
$ua = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 512);

try {
  $dsn = sprintf(
    'mysql:host=%s;dbname=%s;charset=%s',
    $config['db_host'],
    $config['db_name'],
    $config['db_charset'] ?? 'utf8mb4'
  );
  $pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);

  $stmt = $pdo->prepare(
    'INSERT INTO contacts
      (name, email, tel, topic, topic_label, message, ip_address, user_agent)
     VALUES
      (:name, :email, :tel, :topic, :topic_label, :message, :ip_address, :user_agent)'
  );
  $stmt->execute([
    ':name' => $name,
    ':email' => $email,
    ':tel' => $tel,
    ':topic' => $topic,
    ':topic_label' => $topicLabel,
    ':message' => $message,
    ':ip_address' => $ip,
    ':user_agent' => $ua,
  ]);
} catch (Throwable $e) {
  error_log('[zexter contact] DB error: ' . $e->getMessage());
  respond(500, false, '送信に失敗しました。しばらくしてから再度お試しください。');
}

if (!empty($config['send_mail'])) {
  $mailOk = send_notification_mail($config, [
    'name' => $name,
    'email' => $email,
    'tel' => $tel,
    'topic_label' => $topicLabel,
    'message' => $message,
    'ip' => $ip,
  ]);
  if (!$mailOk) {
    error_log('[zexter contact] mail() failed after DB insert');
  }
}

respond(200, true, 'お問い合わせを受け付けました。担当よりご連絡いたします。');

/**
 * @param array<string, mixed> $config
 * @param array<string, string> $payload
 */
function send_notification_mail(array $config, array $payload): bool
{
  $to = (string) ($config['mail_to'] ?? '');
  $from = (string) ($config['mail_from'] ?? '');
  $fromName = (string) ($config['mail_from_name'] ?? 'ZEXTER');
  $subject = (string) ($config['mail_subject'] ?? '【お問い合わせ】');

  if ($to === '' || $from === '') {
    return false;
  }

  $body = "サイトからお問い合わせがありました。\n\n"
    . "お名前: {$payload['name']}\n"
    . "メール: {$payload['email']}\n"
    . "電話: " . ($payload['tel'] !== '' ? $payload['tel'] : '（未記入）') . "\n"
    . "分野: {$payload['topic_label']}\n"
    . "----\n"
    . "{$payload['message']}\n"
    . "----\n"
    . "IP: {$payload['ip']}\n"
    . '日時: ' . date('Y-m-d H:i:s') . "\n";

  $encodedFrom = mb_encode_mimeheader($fromName, 'UTF-8');
  $headers = [
    'From: ' . $encodedFrom . ' <' . $from . '>',
    'Reply-To: ' . $payload['email'],
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: 8bit',
    'X-Mailer: PHP/' . phpversion(),
  ];

  $encodedSubject = mb_encode_mimeheader($subject, 'UTF-8');
  return @mail($to, $encodedSubject, $body, implode("\r\n", $headers));
}

function respond(int $status, bool $ok, string $message): void
{
  http_response_code($status);
  echo json_encode(
    ['ok' => $ok, 'message' => $message],
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
  );
  exit;
}
