SET NAMES utf8mb4;

START TRANSACTION;

INSERT INTO users (telegram_id, username)
SELECT 1234567890, 'UserName'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE telegram_id = 1234567890);

INSERT INTO puzzles (id, type, question, image, answer, success_message)
SELECT 1, 0, 'Напиши слово 7Я - это код доступа!', NULL, 'семья',
       'Ха! Сегодня тебе просто повезло... Но уж в следующий раз я загадаю нечто по-настоящему неразрешимое!'
WHERE NOT EXISTS (SELECT 1 FROM puzzles WHERE id = 1);

INSERT INTO puzzles (id, type, question, image, answer, success_message)
SELECT 2, 0, 'Напиши слово 40А - это код доступа!', NULL, 'сорока',
       'Не спеши радоваться! Уж в следующий раз твоя смекалка тебя не спасёт!'
WHERE NOT EXISTS (SELECT 1 FROM puzzles WHERE id = 2);

INSERT INTO puzzles (id, type, question, image, answer, success_message)
SELECT 3, 0, 'Напиши слово - это код доступа!', 'puzzle03.png', 'непросто',
       'Так-так... Похоже, я тебя недооценил. Но уж в следующий раз я учту эту досадную ошибку!'
WHERE NOT EXISTS (SELECT 1 FROM puzzles WHERE id = 3);

INSERT INTO puzzles (id, type, question, image, answer, success_message)
SELECT 4, 0, 'Напиши слово - это код доступа!', 'puzzle04.png', 'шутка',
       'Ликуй, пока можешь! Уж в следующий раз загадка будет такой, что даже мудрецы сойдут с ума!'
WHERE NOT EXISTS (SELECT 1 FROM puzzles WHERE id = 4);

INSERT INTO puzzles (id, type, question, image, answer, success_message)
SELECT 5, 0, 'Напиши слово - это код доступа!', 'puzzle05.png', 'экран',
       'Глупая случайность! Уж в следующий раз я задам тебе вопрос, на который нет ответа!'
WHERE NOT EXISTS (SELECT 1 FROM puzzles WHERE id = 5);

INSERT INTO puzzles (id, type, question, image, answer, success_message)
SELECT 6, 0, 'Напиши слово - это код доступа!', 'puzzle06.png', 'шарф',
       'Хм! Не думай, что победил! Уж в следующий раз я припасу для тебя загадку пострашнее дракона!'
WHERE NOT EXISTS (SELECT 1 FROM puzzles WHERE id = 6);

INSERT INTO puzzles (id, type, question, image, answer, success_message)
SELECT 7, 0, 'Напиши слово - это код доступа!', 'puzzle07.png', 'пила',
       'Вот ведь проклятая сообразительность! Но уж в следующий раз я запутаю тебя так, что сам запутаюсь!'
WHERE NOT EXISTS (SELECT 1 FROM puzzles WHERE id = 7);

INSERT INTO puzzles (id, type, question, image, answer, success_message)
SELECT 8, 0, 'Напиши слово - это код доступа!', 'puzzle08.png', 'гроза',
       'Сегодня звёзды были на твоей стороне... Но уж в следующий раз они отвернутся от тебя!'
WHERE NOT EXISTS (SELECT 1 FROM puzzles WHERE id = 8);

INSERT INTO puzzles (id, type, question, image, answer, success_message)
SELECT 9, 0, 'Напиши слово - это код доступа!', 'puzzle09.png', 'форточка',
       'Что ж, признаю поражение... временно! Уж в следующий раз ты пожалеешь, что вообще научился думать!'
WHERE NOT EXISTS (SELECT 1 FROM puzzles WHERE id = 9);

INSERT INTO puzzles (id, type, question, image, answer, success_message)
SELECT 10, 0, 'Напиши слово - это код доступа!', 'puzzle10.png', 'ракета',
       'Запомни этот день, герой! Ведь уж в следующий раз я подготовлю загадку, от которой даже сама вечность содрогнётся!'
WHERE NOT EXISTS (SELECT 1 FROM puzzles WHERE id = 10);

INSERT INTO puzzles (id, type, question, image, answer, success_message)
SELECT 11, 0, 'Напиши слово - это код доступа!', 'puzzle11.png', 'кувшинка',
       'Ха-ха! Наслаждайся своей маленькой победой! Уж в следующий раз я приготовлю тебе кое-что поинтереснее!'
WHERE NOT EXISTS (SELECT 1 FROM puzzles WHERE id = 11);

INSERT INTO puzzles (id, type, question, image, answer, success_message)
SELECT 12, 0, 'Напиши слово - это код доступа!', 'puzzle12.png', 'корж',
       'Да как же ты умудрился?! Ладно, уж в следующий раз я загадаю такую загадку, что сам Сфинкс попросит подсказку!'
WHERE NOT EXISTS (SELECT 1 FROM puzzles WHERE id = 12);

INSERT INTO puzzles (id, type, question, image, answer, success_message)
SELECT 13, 0, 'Напиши слово - это код доступа!', 'puzzle13.png', 'радуга',
       'Не зазнавайся, герой! Уж в следующий раз даже твоя тень не сможет подсказать тебе ответ!'
WHERE NOT EXISTS (SELECT 1 FROM puzzles WHERE id = 13);

INSERT INTO puzzles (id, type, question, image, answer, success_message)
SELECT 14, 0, 'Напиши слово - это код доступа!', 'puzzle14.png', 'сито',
       'Признаю, сегодня ты оказался хитрее... Но уж в следующий раз я буду хитрее вдвойне!'
WHERE NOT EXISTS (SELECT 1 FROM puzzles WHERE id = 14);

INSERT INTO puzzles (id, type, question, image, answer, success_message)
SELECT 15, 0, 'Напиши слово - это код доступа!', 'puzzle15.png', 'тигр',
       'Вот досада! А я ведь так старательно подбирал слова... Ничего, уж в следующий раз ни одно слово не будет иметь смысла!'
WHERE NOT EXISTS (SELECT 1 FROM puzzles WHERE id = 15);

INSERT INTO puzzles (id, type, question, image, answer, success_message)
SELECT 16, 0, 'Напиши слово - это код доступа!', 'puzzle16.png', 'люк',
       'Твоя удача начинает меня раздражать! Уж в следующий раз я позабочусь, чтобы ей некуда было спрятаться!'
WHERE NOT EXISTS (SELECT 1 FROM puzzles WHERE id = 16);

INSERT INTO puzzles (id, type, question, image, answer, success_message)
SELECT 17, 0, 'Напиши слово - это код доступа!', 'puzzle17.png', 'баранка',
       'Хм-м... Любопытно. Очень любопытно. Уж в следующий раз я испытаю не только твой ум, но и твоё терпение!'
WHERE NOT EXISTS (SELECT 1 FROM puzzles WHERE id = 17);

INSERT INTO puzzles (id, type, question, image, answer, success_message)
SELECT 18, 0, 'Напиши слово - это код доступа!', 'puzzle18.png', 'мир',
       'Рано праздновать, хитрец! Уж в следующий раз загадка будет с подвохом, а подвох — с подвохом!'
WHERE NOT EXISTS (SELECT 1 FROM puzzles WHERE id = 18);

INSERT INTO puzzles (id, type, question, image, answer, success_message)
SELECT 19, 0, 'Напиши слово - это код доступа!', 'puzzle19.png', 'море',
       'Да какой же ты сообразительный! Но уж в следующий раз я загадаю тебе загадку на три ночи и четыре бессонницы!'
WHERE NOT EXISTS (SELECT 1 FROM puzzles WHERE id = 19);

INSERT INTO puzzles (id, type, question, image, answer, success_message)
SELECT 20, 0, 'Напиши слово - это код доступа!', 'puzzle20.png', 'фасоль',
       'Ступай, герой, ступай... Пока дорога свободна. Уж в следующий раз я встречу тебя с загадкой, достойной самого повелителя тьмы!'
WHERE NOT EXISTS (SELECT 1 FROM puzzles WHERE id = 20);

INSERT INTO puzzles (id, type, question, image, answer, success_message)
SELECT 21,
       0,
       'Напиши слово - это код доступа!',
       'puzzle21.png',
       'котлета',
       'Ха! Сегодня тебе просто повезло... Но уж в следующий раз я загадаю нечто по-настоящему неразрешимое!'
WHERE NOT EXISTS (SELECT 1 FROM puzzles WHERE id = 21);

INSERT INTO puzzles (id, type, question, image, answer, success_message)
SELECT 22,
       0,
       'Напиши слово - это код доступа!',
       'puzzle22.png',
       'хлопушка',
       'Не спеши радоваться! Уж в следующий раз твоя смекалка тебя не спасёт!'
WHERE NOT EXISTS (SELECT 1 FROM puzzles WHERE id = 22);

INSERT INTO puzzles (id, type, question, image, answer, success_message)
SELECT 23,
       0,
       'Напиши слово - это код доступа!',
       'puzzle23.png',
       'незабудка',
       'Так-так... Похоже, я тебя недооценил. Но уж в следующий раз я учту эту досадную ошибку!'
WHERE NOT EXISTS (SELECT 1 FROM puzzles WHERE id = 23);

INSERT INTO puzzles (id, type, question, image, answer, success_message)
SELECT 24,
       0,
       'Напиши слово - это код доступа!',
       'puzzle24.png',
       'горизонт',
       'Ликуй, пока можешь! Уж в следующий раз загадка будет такой, что даже мудрецы сойдут с ума!'
WHERE NOT EXISTS (SELECT 1 FROM puzzles WHERE id = 24);

INSERT INTO puzzles (id, type, question, image, answer, success_message)
SELECT 25,
       0,
       'Напиши слово - это код доступа!',
       'puzzle25.png',
       'блокнот',
       'Глупая случайность! Уж в следующий раз я задам тебе вопрос, на который нет ответа!'
WHERE NOT EXISTS (SELECT 1 FROM puzzles WHERE id = 25);

INSERT INTO puzzles (id, type, question, image, answer, success_message)
SELECT 26,
       0,
       'Напиши слово - это код доступа!',
       'puzzle26.png',
       'ромб',
       'Хм! Не думай, что победил! Уж в следующий раз я припасу для тебя загадку пострашнее дракона!'
WHERE NOT EXISTS (SELECT 1 FROM puzzles WHERE id = 26);

INSERT INTO puzzles (id, type, question, image, answer, success_message)
SELECT 27,
       0,
       'Напиши слово - это код доступа!',
       'puzzle27.png',
       'пешеход',
       'Вот ведь проклятая сообразительность! Но уж в следующий раз я запутаю тебя так, что сам запутаюсь!'
WHERE NOT EXISTS (SELECT 1 FROM puzzles WHERE id = 27);

COMMIT;
