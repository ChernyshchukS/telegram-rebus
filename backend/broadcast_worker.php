<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require __DIR__.'/src/Telegram.php';
require __DIR__.'/src/Broadcast.php';
try{
    $cfg=require __DIR__.'/config.php';
    $db=new PDO($cfg['dsn'],$cfg['db_user'],$cfg['db_password'],[
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false
    ]);
    $admin=(int)($cfg['telegram_admin_id']??0);
    if($admin<=0||empty($cfg['bot_token'])) throw new RuntimeException();
    processBroadcasts($db,fn($method,$params)=>telegramApi($cfg,$method,$params),$admin,25.0,100);
}catch(Throwable $e){
    error_log('Broadcast worker: '.get_class($e).' at line '.$e->getLine());
    exit(1);
}
