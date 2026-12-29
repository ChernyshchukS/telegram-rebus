-- Выполнить один раз на существующей базе Percona/MySQL 5.7.
-- Уже имеющиеся пользователи начнут с первого ребуса: ранее прогресс не сохранялся.
ALTER TABLE users ADD COLUMN current_puzzle_id BIGINT UNSIGNED NOT NULL DEFAULT 1 AFTER username;
