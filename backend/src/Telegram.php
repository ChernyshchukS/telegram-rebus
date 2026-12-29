<?php
declare(strict_types=1);

function telegramUser(string $raw, string $token): ?array
{
    if ($raw === '' || $token === '') return null;
    $fields = [];
    foreach (explode('&', $raw) as $pair) {
        $parts = explode('=', $pair, 2);
        $key = urldecode($parts[0]);
        if (count($parts) !== 2 || !preg_match('/^[a-zA-Z0-9_]+$/D', $key) || isset($fields[$key])) return null;
        $fields[$key] = urldecode($parts[1]);
    }
    $hash = $fields['hash'] ?? '';
    unset($fields['hash']);
    ksort($fields, SORT_STRING);
    $lines = [];
    foreach ($fields as $key => $val) $lines[] = "$key=$val";
    $secret = hash_hmac('sha256', $token, 'WebAppData', true);
    if (!hash_equals(hash_hmac('sha256', implode("\n", $lines), $secret), $hash)) return null;
    $age = time() - (int)($fields['auth_date'] ?? 0);
    if ($age < -30 || $age > 3600) return null;
    $user = json_decode($fields['user'] ?? '', true);
    if (!is_int($user['id'] ?? null) || $user['id'] <= 0) return null;
    $name = trim($user['username'] ?? '') ?: (trim($user['first_name'] ?? '') ?: (string)$user['id']);
    return ['id' => $user['id'], 'name' => $name, 'username' => trim($user['username'] ?? '')];
}

// Keep tokens and message contents out of logs. Return Telegram's structured
// response, including error_code and retry_after for the queue.
function telegramApi(array $config, string $method, array $params): array
{
    $ch = curl_init('https://api.telegram.org/bot'.$config['bot_token'].'/'.$method);
    curl_setopt_array($ch, [
        CURLOPT_POST=>true,
        CURLOPT_POSTFIELDS=>json_encode($params, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        CURLOPT_HTTPHEADER=>['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER=>true, CURLOPT_CONNECTTIMEOUT=>3, CURLOPT_TIMEOUT=>6
    ]);
    $result = curl_exec($ch);
    if ($result === false) return ['ok'=>false, 'transport_error'=>true];
    $response = json_decode($result, true);
    return is_array($response) ? $response : ['ok'=>false, 'transport_error'=>true];
}

function sendTelegram(array $config, string $message, ?int $recipient): bool
{
    $result = telegramApi($config, 'sendMessage', [
        'chat_id'=>$recipient ?? $config['telegram_admin_id'], 'text'=>$message
    ]);
    return ($result['ok'] ?? false) === true;
}
