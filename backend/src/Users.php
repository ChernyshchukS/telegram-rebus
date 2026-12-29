<?php
declare(strict_types=1);

// Preserve registration date and current_puzzle_id on every profile refresh.
// MySQL PDO must use the default affected-row behavior (FOUND_ROWS disabled).
function upsertTelegramUser(PDO $db, int $id, string $username): bool
{
    $sqlite = $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
    $insert = $db->prepare($sqlite
        ? 'INSERT INTO users (telegram_id,username) VALUES (?,?) ON CONFLICT(telegram_id) DO NOTHING'
        : 'INSERT INTO users (telegram_id,username) VALUES (?,?) ON DUPLICATE KEY UPDATE telegram_id=telegram_id');
    $insert->execute([$id, $username]);
    $created = $insert->rowCount() === 1;
    $update = $db->prepare('UPDATE users SET username=? WHERE telegram_id=?');
    $update->execute([$username, $id]);
    return $created;
}
