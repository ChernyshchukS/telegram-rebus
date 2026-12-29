<?php
declare(strict_types=1);
require __DIR__.'/../backend/src/Telegram.php';
require __DIR__.'/../backend/src/Game.php';

function check(bool $ok, string $test): void {
    if (!$ok) throw new Exception($test);
    echo "OK $test\n";
}
$token='test-token';
function signedData(int $time, string $token): string {
    $data=['auth_date'=>$time,'user'=>'{"id":1234567890,"username":"Player","first_name":"Имя"}'];
    $data['hash']=hash_hmac('sha256',"auth_date=$time\nuser=".$data['user'],hash_hmac('sha256',$token,'WebAppData',true));
    return http_build_query($data);
}
$raw=signedData(time(),$token);
$player=telegramUser($raw,$token);
check($player===['id'=>1234567890,'name'=>'Player','username'=>'Player'],'signed user');
check(!telegramUser(str_replace('Player','Other',$raw),$token),'tampering');
check(!telegramUser(signedData(time()-3700,$token),$token),'expired');

$db=new PDO(getenv('TEST_DSN') ?: 'sqlite::memory:',getenv('TEST_USER') ?: '',getenv('TEST_PASSWORD') ?: '',[
    PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC
]);
$sqlite=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite';
// Test in temporary tables, never modify persistent tables.
if ($sqlite) {
    $db->exec("CREATE TEMP TABLE users (id INTEGER PRIMARY KEY, telegram_id INTEGER NOT NULL UNIQUE, username TEXT NOT NULL, created_at TEXT DEFAULT CURRENT_TIMESTAMP);
               CREATE TEMP TABLE puzzles (id INTEGER PRIMARY KEY, type INTEGER, question TEXT, image TEXT, answer TEXT, success_message TEXT NOT NULL DEFAULT 'Отличная работа! Ребус решён!');");
} else {
    $db->exec("CREATE TEMPORARY TABLE users (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, telegram_id BIGINT NOT NULL UNIQUE, username VARCHAR(255) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TEMPORARY TABLE puzzles (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, type INT, question TEXT, image VARCHAR(255), answer VARCHAR(255), success_message VARCHAR(1000) NOT NULL DEFAULT 'Отличная работа! Ребус решён!') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
$seed=file_get_contents(__DIR__.'/../database/seed.sql');
if ($sqlite) $seed=str_replace(['SET NAMES utf8mb4;','START TRANSACTION;'],['','BEGIN;'],$seed);
foreach (explode(';',$seed) as $statement) {
    if (trim($statement) !== '') $db->exec($statement);
}
$migration=file_get_contents(__DIR__.'/../database/migration_004_user_progress.sql');
if ($sqlite) $migration=str_replace('BIGINT UNSIGNED','INTEGER',str_replace(' AFTER username','',$migration));
$db->exec($migration);
$progress=function(int $id) use ($db): int{
    $q=$db->prepare('SELECT current_puzzle_id FROM users WHERE telegram_id=?');
    $q->execute([$id]);
    return (int)$q->fetchColumn();
};
check($progress(1234567890)===1,'migration initializes existing user');
$createdAt=$db->query('SELECT created_at FROM users WHERE telegram_id=1234567890')->fetchColumn();
$messages=[];
$notify=function($message,$to) use (&$messages){$messages[]=[$to,$message];return true;};
$call=fn($user,$payload)=>game($db,$user,$payload,$notify);
$guest=['id'=>77,'name'=>'Guest','username'=>'Guest'];
$start=['action'=>'start'];
$answer=['action'=>'answer','id'=>1,'answer'=>'12345'];
[$code,$data]=$call($player,$start);
check($code===200 && !$data['completed'] && $data['greeting']==='С возвращением, Player' && str_contains($data['question'],'3 + ? = 4') && array_key_exists('image',$data) && $data['image']===null && !isset($data['answer']) && !isset($data['message']),'start');
$record=$db->query('SELECT username,created_at FROM users WHERE telegram_id=1234567890')->fetch();
check($record['username']==='Player' && $record['created_at']===$createdAt && !$messages,'update username preserve registration date');
check($call($guest,$answer)[0]===403 && !$messages,'answer cannot auto-register outside start');
check($call($guest,$start)[1]['greeting']==='С возвращением, Guest' && $progress(77)===1,'automatic registration');
check($messages===[[null,"Новый пользователь зарегистрирован\nid: 77\nusername: @Guest"]],'new user admin report');
$call($guest,$start);
check(count($messages)===1,'registration report sent once');
$renamed=['id'=>77,'name'=>'NewName','username'=>'NewName'];
$call($renamed,$start);
check($db->query('SELECT username FROM users WHERE telegram_id=77')->fetchColumn()==='NewName' && count($messages)===1,'profile refresh');
$noUsername=['id'=>77,'name'=>'Имя','username'=>''];
check($call($noUsername,$start)[1]['greeting']==='С возвращением, Имя' && $db->query('SELECT username FROM users WHERE telegram_id=77')->fetchColumn()==='','username removal recorded');
$db->exec("INSERT INTO puzzles(id,type,question,image,answer,success_message) VALUES(3,0,'Тест','puzzle-3.jpg','ПрИвЕт','Так держать!')");
check($call($player,['action'=>'answer','id'=>3,'answer'=>'ПрИвЕт'])[0]===409,'cannot skip puzzle');
check($call($player,['action'=>'answer','id'=>1,'answer'=>'1234'])[0]===422 && $progress(1234567890)===1 && count($messages)===1,'incorrect answer no progress or messages');
$reward=$call($player,$answer)[1];
check($reward['solved'] && $reward['sent'] && $reward['next']===3 && $progress(1234567890)===3,'progress saved before continue');
check($messages[1]===[null,"Ребус решён\nid: 1234567890\nusername: @Player\npuzzleid: 1\nanswer: 12345"],'admin report');
check($messages[2]===[1234567890,$reward['message']] && str_contains($reward['message'],'пять цифр'),'same reward on screen and in chat');
check($progress(77)===1 && $call($guest,$start)[1]['id']===1,'independent player progress');
check($call($player,$answer)[0]===409 && count($messages)===3,'repeated answer no duplicate notifications');
$afterRestart=$call($player,$start)[1];
check($afterRestart['id']===3 && $afterRestart['greeting']==='С возвращением, Player','resume with welcome');
$nextData=$call($player,['action'=>'next'])[1];
check($nextData['id']===3 && $nextData['greeting']==='Мой секретный пароль' && $nextData['image']==='puzzle-3.jpg' && !isset($nextData['answer']),'next with fixed title and image');
$db->exec("UPDATE puzzles SET image='../config.php' WHERE id=3");
check($call($player,['action'=>'next'])[1]['image']===null,'unsafe image path ignored');
$db->exec("UPDATE puzzles SET image='' WHERE id=3");
check($call($player,['action'=>'next'])[1]['image']===null,'empty image omitted');
$attempts=[];
$fail=function($text,$to) use (&$attempts){
    $attempts[]=$to;
    if ($to===null) throw new Exception('mock');
    return false;
};
$r=game($db,$player,['action'=>'answer','id'=>3,'answer'=>'пРИВЕТ'],$fail)[1];
check($attempts===[null,1234567890] && !$r['sent'] && $r['solved'] && $r['next']===null && $r['message']==='Так держать!' && $progress(1234567890)===4,'case insensitive and both deliveries failed but progress saved');
check($call($player,$start)===[200,['completed'=>true]],'finished state on restart');
check($call($player,['action'=>'next'])===[200,['completed'=>true]],'finished state on next');
$db->exec("INSERT INTO puzzles(id,type,question,answer,success_message) VALUES(7,0,'Новый','да','Ещё один!')");
check($call($player,$start)[1]['id']===7 && $progress(1234567890)===7,'new puzzle after completion and gap');
$db->exec('DELETE FROM puzzles WHERE id=7');
$db->exec("INSERT INTO puzzles(id,type,question,answer) VALUES(9,0,'Другой','нет')");
check($call($player,$start)[1]['id']===9 && $progress(1234567890)===9,'deleted current puzzle advances to available one');
check($call($player,['action'=>'answer','id'=>7,'answer'=>'да'])[0]===409,'stale deleted puzzle rejected');
check($call($player,['action'=>'answer','id'=>9,'answer'=>'нет'])[1]['next']===null && $progress(1234567890)===10,'final progress saved');
check($call($player,['action'=>'answer','answer'=>'нет'])[0]===400,'answer requires explicit puzzle id');
$db->exec('DELETE FROM users WHERE telegram_id=1234567890');
check($call($player,['action'=>'next'])[0]===403,'deleted user cannot continue until start');
check($call($player,$start)[1]['id']===1 && $progress(1234567890)===1,'fresh registration after deletion');
