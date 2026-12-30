<?php
declare(strict_types=1);
require_once __DIR__ . '/Users.php';

// null routes to the administrator configured on the server.
function notifySafely(callable $notify, string $text, ?int $recipient = null): bool
{
    try {
        if ($notify($text, $recipient)) return true;
    } catch (Throwable) {
        // Do not log exceptions that might contain the bot token.
    }
    error_log('Telegram delivery failed: ' . ($recipient === null ? 'admin' : 'player'));
    return false;
}

function puzzleStep(PDO $db, int $userId, int $current, array $user, array $request, callable $notify): array
{
    $action = $request['action'];
    // Select the first existing puzzle at or above the saved number.
    $stmt = $db->prepare('SELECT id,type,question,image FROM puzzles WHERE id >= ? ORDER BY id LIMIT 1');
    $stmt->execute([$current]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        if ($action === 'answer') return [409, ['error' => 'Задание уже недоступно. Открой актуальное задание.']];
        return [200, ['completed' => true]];
    }
    $level = (int)$row['id'];
    $advance = $db->prepare('UPDATE users SET current_puzzle_id=? WHERE telegram_id=? AND current_puzzle_id=?');
    if ($action !== 'answer') {
        if ($current !== $level) $advance->execute([$level, $userId, $current]);
        // Only a local raster filename; disallow paths and external URLs.
        $image = $row['image'] ?? null;
        if (!is_string($image) || !preg_match('/^[a-zA-Z0-9][a-zA-Z0-9_-]*(?:\.[a-zA-Z0-9_-]+)*\.(?:png|jpe?g|webp|gif|avif)$/iD', $image)) {
            $image = null;
        }
        return [200, [
            'completed' => false,
            'greeting' => $action === 'start' ? "С возвращением, {$user['name']}" : 'Мой секретный пароль',
            'id' => $level, 'type' => (int)$row['type'], 'question' => $row['question'], 'image' => $image
        ]];
    }
    if ($request['id'] !== $level) {
        return [409, ['error' => 'Задание изменилось. Открой актуальное задание.']];
    }
//    $stmt = $db->prepare('SELECT answer,success_message FROM puzzles WHERE id=?');
    $stmt = $db->prepare('SELECT answer FROM puzzles WHERE id=?');
    $stmt->execute([$level]);
    $solution = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$solution) return [409, ['error' => 'Задание уже недоступно. Открой актуальное задание.']];
    $answer = $request['answer'] ?? '';
    if (!is_string($answer) || $answer === '' ||
        mb_convert_case($answer, MB_CASE_FOLD, 'UTF-8') !== mb_convert_case($solution['answer'], MB_CASE_FOLD, 'UTF-8')) {

        $username = $user['username'] ?? '';
        $shownUsername = $username !== '' ? '@' . $username : 'не указан';
        notifySafely($notify, "Неверный ответ на ребус\nid: $userId\nusername: $shownUsername\npuzzleid: $level\nanswer: $answer");

        return [422, ['error' => 'Неверный код доступа. Попробуйте ещё раз.']];
    }
    $next = $db->prepare('SELECT MIN(id) FROM puzzles WHERE id > ?');
    $next->execute([$level]);
    $n = (int)$next->fetchColumn();
    // If there are no later puzzles yet, keep the first possible future id.
    // The next launch can pick up newly added puzzles without resetting progress.
    $advance->execute([$n ?: $level + 1, $userId, $current]);
    if ($advance->rowCount() !== 1) {
        return [409, ['error' => 'Задание уже решено. Открой актуальное задание.']];
    }
//    $message = trim($solution['success_message'] ?? '');
//    if ($message === '') $message = 'Отличная работа! Ребус решён!';
//    return [200, ['solved' => true, 'message' => $message, 'next' => $n ?: null]];
    return [200, ['solved' => true, 'next' => $n ?: null]];
}

function game(PDO $db, array $user, array $request, callable $notify): array
{
    $id = $user['id'];
    $action = $request['action'] ?? '';
    if (!in_array($action, ['start', 'answer', 'next'], true) ||
        ($action === 'answer' && (!is_int($request['id'] ?? null) || $request['id'] < 1))) {
        return [400, ['error' => 'Некорректный запрос.']];
    }
    $username = $user['username'] ?? '';
    $shownUsername = $username !== '' ? '@' . $username : 'не указан';
    $created = false;
    $sqlite = $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
    // Lock the user's row until progress is committed. A second request cannot
    // solve an already completed puzzle or trigger a duplicate success message.
    $db->beginTransaction();
    try {
        if ($action === 'start') {
            $created = upsertTelegramUser($db, $id, $username);
        }
        $lookup = $db->prepare('SELECT current_puzzle_id FROM users WHERE telegram_id=?' . ($sqlite ? '' : ' FOR UPDATE'));
        $lookup->execute([$id]);
        $current = $lookup->fetchColumn();
        if ($current === false) {
            $status = 403;
            $data = ['error' => 'Открой приложение заново в Telegram.'];
        } else {
            [$status, $data] = puzzleStep($db, $id, (int)$current, $user, $request, $notify);
        }
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
    // Send notifications after commit, so delivery failures do not undo progress.
    if ($created) {
        notifySafely($notify, "Новый пользователь зарегистрирован\nid: $id\nusername: $shownUsername");
    }
    if ($action === 'answer' && $status === 200 && ($data['solved'] ?? false)) {
        $level = $request['id'];
        $answer = $request['answer'];
        notifySafely($notify, "Ребус решён\nid: $id\nusername: $shownUsername\npuzzleid: $level\nanswer: $answer");
//        $data['sent'] = notifySafely($notify, $data['message'], $id);
    }
    return [$status, $data];
}
