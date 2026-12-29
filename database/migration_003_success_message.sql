SET NAMES utf8mb4;
ALTER TABLE puzzles ADD COLUMN success_message VARCHAR(1000) NOT NULL
 DEFAULT 'Отличная работа! Ребус решён!' AFTER answer;
UPDATE puzzles SET success_message = 'Здорово! Ты нашёл все пять цифр и собрал из них правильный код!'
 WHERE id=1 AND answer='12345' AND question LIKE '%3 + ? = 4%';
