-- Выполнить один раз на существующей базе Percona/MySQL 5.7.
SET NAMES utf8mb4;
ALTER TABLE puzzles ADD COLUMN image VARCHAR(255) NULL DEFAULT NULL AFTER question;

-- Сохраняем исходный ответ и заменяем только стандартный первый вопрос.
UPDATE puzzles
SET question = 'Реши пять примеров и запиши ответы по порядку, без пробелов:
3 + ? = 4
? + 4 = 6
5 − ? = 2
? − 2 = 2
3 + ? = 8'
WHERE id = 1 AND question = 'Введите код доступа' AND answer = '12345';
