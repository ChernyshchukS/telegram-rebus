<?php
declare(strict_types=1);
ini_set('display_errors','0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
require dirname(__DIR__) . "/private" . '/src/Telegram.php';
require dirname(__DIR__) . "/private" . '/src/Bot.php';
function webhookReply(int $status): never {
    http_response_code($status);
    echo json_encode(['ok'=>$status===200]);
    exit;
}
try{
    if($_SERVER['REQUEST_METHOD']!=='POST') webhookReply(405);
    $cfg = require dirname(__DIR__) . "/private" . '/config.php';
    if(!webhookAuthorized($cfg,$_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN']??null)) webhookReply(403);
    $admin=(int)($cfg['telegram_admin_id']??0);
    if($admin<=0||empty($cfg['bot_token'])) webhookReply(503);
    $body=file_get_contents('php://input',false,null,0,1048577);
    if($body===false||strlen($body)>1048576) webhookReply(400);
    $update=json_decode($body,true);
    if(!is_array($update)) webhookReply(400);
    $db=new PDO($cfg['dsn'],$cfg['db_user'],$cfg['db_password'],[
       PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false
    ]);
    handleBotUpdate($db,fn($method,$params)=>telegramApi($cfg,$method,$params),$admin,$update);
    webhookReply(200);
}catch(Throwable $e){
    error_log('Bot webhook: '.get_class($e).' at line '.$e->getLine());
    webhookReply(500);
}
