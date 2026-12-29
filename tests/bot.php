<?php
declare(strict_types=1);
require __DIR__.'/../backend/src/Bot.php';

function check(bool $ok, string $test): void {
    if (!$ok) throw new Exception($test);
    echo "OK $test\n";
}
$secret=str_repeat('a',64);
check(webhookAuthorized(['webhook_secret'=>$secret],$secret) && !webhookAuthorized(['webhook_secret'=>$secret],'wrong') && !webhookAuthorized([],null),'webhook secret required');
$db=new PDO(getenv('TEST_DSN') ?: 'sqlite::memory:',getenv('TEST_USER') ?: '',getenv('TEST_PASSWORD') ?: '',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$sqlite=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite';
if($sqlite){
    $db->exec("CREATE TEMP TABLE users (id INTEGER PRIMARY KEY, telegram_id INTEGER UNIQUE NOT NULL, username TEXT NOT NULL, current_puzzle_id INTEGER NOT NULL DEFAULT 1);
    CREATE TEMP TABLE bot_updates(update_id INTEGER PRIMARY KEY,received_at TEXT DEFAULT CURRENT_TIMESTAMP);
    CREATE TEMP TABLE bot_reply_routes(admin_chat_id INTEGER,admin_message_id INTEGER,telegram_id INTEGER,PRIMARY KEY(admin_chat_id,admin_message_id));
    CREATE TEMP TABLE bot_broadcasts(id INTEGER PRIMARY KEY,admin_chat_id INTEGER,message TEXT,status TEXT DEFAULT 'draft',created_at TEXT DEFAULT CURRENT_TIMESTAMP);
    CREATE TEMP TABLE bot_broadcast_targets(broadcast_id INTEGER,telegram_id INTEGER,status INTEGER DEFAULT 0,available_at INTEGER DEFAULT 0,attempts INTEGER DEFAULT 0,PRIMARY KEY(broadcast_id,telegram_id));");
}else{
    // MySQL's TEMPORARY TABLE cannot be reopened twice in an INSERT ... SELECT
    // or some correlated queries; use a dedicated empty test database.
    foreach(['bot_updates','bot_reply_routes','bot_broadcast_targets','bot_broadcasts','users'] as $t){
        $q=$db->query("SHOW TABLES LIKE ".$db->quote($t));
        if($q->fetchColumn()!==false) throw new Exception('Use a fresh empty database for bot tests (table '.$t.' exists)');
    }
    $db->exec("CREATE TABLE users (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,telegram_id BIGINT NOT NULL UNIQUE,username VARCHAR(255) NOT NULL,current_puzzle_id BIGINT UNSIGNED NOT NULL DEFAULT 1) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    foreach(explode(';',file_get_contents(__DIR__.'/../database/migration_005_bot_messages.sql')) as $statement)if(trim($statement)!=='')$db->exec($statement);
}
$admin=900;
$db->exec("INSERT INTO users(telegram_id,username,current_puzzle_id) VALUES(42,'Old',7),(43,'Second',1)");
$calls=[];$messageId=100;$failUser=null;$rateUser=null;$failureTime=0;
$api=function($method,$params) use (&$calls,&$messageId,&$failUser,&$rateUser,&$failureTime){
    $calls[]=[$method,$params];
    if($method==='sendMessage' && ($params['chat_id']??null)===$failUser)return ['ok'=>false,'error_code'=>403];
    if($method==='sendMessage' && ($params['chat_id']??null)===$rateUser){$rateUser=null;return ['ok'=>false,'error_code'=>429,'parameters'=>['retry_after'=>2]];}
    return ['ok'=>true,'result'=>['message_id'=>++$messageId]];
};
$msg=function(int $seq,int $uid,string $text,?int $reply=null,string $chatType='private', array $extra=[])use($admin){
    $m=['from'=>['id'=>$uid,'is_bot'=>false,'username'=>$uid===42?'New':'U'.$uid,'first_name'=>'Test'],'chat'=>['id'=>$uid,'type'=>$chatType],'message_id'=>$seq+200,'text'=>$text]+$extra;
    if($reply!==null)$m['reply_to_message']=['message_id'=>$reply];
    return ['update_id'=>$seq,'message'=>$m];
};
$cb=function(int $seq,int $uid,string $data){
    return ['update_id'=>$seq,'callback_query'=>['id'=>'callback-'.$seq,'from'=>['id'=>$uid,'is_bot'=>false],'message'=>['chat'=>['type'=>'private','id'=>$uid],'message_id'=>550],'data'=>$data]];
};
$run=fn($u)=>handleBotUpdate($db,$api,$admin,$u);
$run($msg(1,42,'Здравствуйте!'));
check($calls[0][0]==='sendMessage' && $calls[0][1]['chat_id']===$admin && str_contains($calls[0][1]['text'],'id: 42'),'sender metadata');
check($calls[1][0]==='copyMessage' && $calls[1][1]['from_chat_id']===42 && $calls[1][1]['chat_id']===$admin,'relay copy');
check($db->query('SELECT current_puzzle_id FROM users WHERE telegram_id=42')->fetchColumn()==7 && $db->query('SELECT username FROM users WHERE telegram_id=42')->fetchColumn()==='New','chat updates profile without resetting game');
$n=count($calls);$run($msg(1,42,'Здравствуйте!'));
check(count($calls)===$n,'webhook retry ignored');
$run($msg(2,$admin,'Ответ на копию',102));
check($calls[$n][0]==='copyMessage' && $calls[$n][1]['chat_id']===42,'reply to copy goes to correct user');
$n=count($calls);$run($msg(3,$admin,'Ответ на заголовок',101));
check($calls[$n][0]==='copyMessage' && $calls[$n][1]['chat_id']===42,'reply to metadata works');
$n=count($calls);$run($msg(4,$admin,'/send 43 Личное сообщение'));
check($calls[$n]===['sendMessage',['chat_id'=>43,'text'=>'Личное сообщение']],'direct send');
$n=count($calls);$run($msg(5,$admin,'/send 888 Текст'));
check(count($calls)===$n+1 && $calls[$n][1]['chat_id']===$admin,'unknown recipient denied');
$n=count($calls);$run($msg(6,42,'/send 43 попытка'));
check(count($calls)===$n+2 && $calls[$n][1]['chat_id']===$admin && $calls[$n+1][1]['chat_id']===$admin,'user command relayed only');
$n=count($calls);$run($msg(7,42,'group',null,'group'));
check(count($calls)===$n,'group ignored');
$run($msg(8,44,'/start'));
check(knownBotUser($db,44) && str_contains($calls[$n][1]['text'],'Новый пользователь'),'register chat-only user');
$n=count($calls);$run($msg(9,$admin,'/broadcast Привет всем!'));
check(count($calls)===$n+1 && $calls[$n][1]['chat_id']===$admin && isset($calls[$n][1]['reply_markup']),'broadcast waits for confirmation');
$run($cb(10,42,'bc:send:1'));
check($db->query('SELECT status FROM bot_broadcasts WHERE id=1')->fetchColumn()==='draft','non-admin callback ignored');
$failUser=43;$run($cb(11,$admin,'bc:send:1'));
check(broadcastCounts($db,1)===[0,0,2,1],'broadcast all users and delivery status');
check($db->query('SELECT status FROM bot_broadcasts WHERE id=1')->fetchColumn()==='done','broadcast done');
$sent=array_filter($calls,fn($c)=>$c[0]==='sendMessage' && ($c[1]['text']??'')==='Привет всем!');
check(count($sent)===3,'one attempt per recipient');
$n=count($calls);$run($cb(12,$admin,'bc:send:1'));
check(count($calls)===$n+1 && $calls[$n][0]==='answerCallbackQuery','duplicate confirmation no new sends');
$run($msg(13,$admin,'/broadcast Отмена'));
$run($cb(14,$admin,'bc:cancel:2'));
check($db->query('SELECT status FROM bot_broadcasts WHERE id=2')->fetchColumn()==='cancelled' && array_sum(broadcastCounts($db,2))===0,'cancel has no recipients');
$failUser=null;$rateUser=42;
$run($msg(15,$admin,'/broadcast Повтор'));
$run($cb(16,$admin,'bc:send:3'));
check(broadcastCounts($db,3)===[3,0,0,0],'429 keeps queue');
$db->exec('UPDATE bot_broadcast_targets SET available_at=0 WHERE broadcast_id=3');
processBroadcasts($db,$api,$admin);
check(broadcastCounts($db,3)===[0,0,3,0],'worker resumes deferred queue');
echo "Bot tests passed\n";
