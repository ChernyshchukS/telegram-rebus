<?php
declare(strict_types=1);
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
require dirname(__DIR__) . "/private" . '/src/Telegram.php';
require dirname(__DIR__) . "/private" . '/src/Game.php';

function reply(int $status, array $data): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') reply(405, ['error' => 'Требуется POST.']);
    $payload = json_decode(file_get_contents('php://input', false, null, 0, 32769), true);
    if (!is_array($payload) || !is_string($payload['initData'] ?? null)) reply(400, ['error' => 'Некорректный запрос.']);
    $cfg = require dirname(__DIR__) . "/private" . '/config.php';
    if (!$cfg['bot_token'] || !$cfg['telegram_admin_id']) throw new RuntimeException();
    $user = telegramUser($payload['initData'], $cfg['bot_token']);
    if (!$user) reply(401, ['error' => 'Откройте приложение заново в Telegram.']);
    $db = new PDO($cfg['dsn'], $cfg['db_user'], $cfg['db_password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
    reply(...game($db, $user, $payload, fn($message, $recipient) => sendTelegram($cfg, $message, $recipient)));
} catch (Throwable $e) {
    error_log('Mini App: ' . get_class($e) . ' at line ' . $e->getLine());
    reply(500, ['error' => 'Сервис временно недоступен. Попробуйте позже.']);
}
