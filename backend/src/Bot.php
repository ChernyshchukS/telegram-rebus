<?php
declare(strict_types=1);
require_once __DIR__.'/Users.php';
require_once __DIR__.'/Broadcast.php';

function webhookAuthorized(array $config, mixed $header): bool
{
    $secret=$config['webhook_secret']??'';
    return is_string($secret) && preg_match('/^[A-Za-z0-9_-]{32,256}$/D',$secret)
        && is_string($header) && hash_equals($secret,$header);
}

function claimBotUpdate(PDO $db, int $id): bool
{
    $sqlite=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite';
    $q=$db->prepare($sqlite
        ? 'INSERT INTO bot_updates(update_id) VALUES (?) ON CONFLICT(update_id) DO NOTHING'
        : 'INSERT INTO bot_updates(update_id) VALUES (?) ON DUPLICATE KEY UPDATE update_id=update_id');
    $q->execute([$id]);
    return $q->rowCount()===1;
}

function registerRoute(PDO $db, int $admin, int $user, array $response): void
{
    $msg=$response['result']['message_id']??null;
    if(!botOk($response)||!is_int($msg)||$msg<=0) return;
    $sqlite=$db->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite';
    $q=$db->prepare($sqlite
        ? 'INSERT INTO bot_reply_routes(admin_chat_id,admin_message_id,telegram_id) VALUES (?,?,?) ON CONFLICT(admin_chat_id,admin_message_id) DO NOTHING'
        : 'INSERT INTO bot_reply_routes(admin_chat_id,admin_message_id,telegram_id) VALUES (?,?,?) ON DUPLICATE KEY UPDATE telegram_id=telegram_id');
    $q->execute([$admin,$msg,$user]);
}

function knownBotUser(PDO $db, int $user): bool
{
    $q=$db->prepare('SELECT 1 FROM users WHERE telegram_id=?');
    $q->execute([$user]);
    return (bool)$q->fetchColumn();
}

// Only messages from a human in their own private chat are routed.
function privateSender(array $message): ?int
{
    $id=$message['from']['id']??null;
    return is_int($id) && $id>0 && ($message['chat']['type']??'')==='private'
        && ($message['chat']['id']??null)===$id && !($message['from']['is_bot']??false) ? $id : null;
}

function relayToAdmin(PDO $db, callable $api, int $admin, int $id, array $message): void
{
    $username=trim($message['from']['username']??'');
    $name=trim(($message['from']['first_name']??'').' '.($message['from']['last_name']??''));
    $shown=$username!==''?'@'.$username:'не указан';
    $new=upsertTelegramUser($db,$id,$username);
    $label=$new?'Новый пользователь зарегистрирован и написал боту':'Сообщение пользователя';
    $header=botSend($api,$admin,"$label\nid: $id\nusername: $shown\nИмя: $name\nОтветьте на это сообщение или на копию ниже.");
    registerRoute($db,$admin,$id,$header);
    $params=['chat_id'=>$admin,'from_chat_id'=>$id,'message_id'=>$message['message_id']];
    if(botOk($header) && is_int($header['result']['message_id']??null)){
        $params['reply_parameters']=['message_id'=>$header['result']['message_id'],'allow_sending_without_reply'=>true];
    }
    $copy=$api('copyMessage',$params);
    registerRoute($db,$admin,$id,$copy);
    if(!botOk($copy)){
        $text=$message['text']??$message['caption']??'';
        $fallback=botSend($api,$admin,"Не удалось скопировать сообщение от $id.".($text!==''?"\n".mb_substr($text,0,3900):''));
        registerRoute($db,$admin,$id,$fallback);
        if(!botOk($fallback)) error_log('Bot relay delivery failed');
    }
}

function adminHelp(callable $api, int $admin): void
{
    botSend($api,$admin,"Ответьте на сообщение пользователя обычным реплаем.\n/send ID текст — личное сообщение\n/broadcast текст — рассылка с подтверждением\n/broadcast_status — состояние последней рассылки\n/broadcast_continue — обработать следующую порцию очереди");
}

function adminMessage(PDO $db, callable $api, int $admin, array $msg): void
{
    $text=$msg['text']??'';
    if(!is_string($text)) $text='';
    if(preg_match('/^\/send(?:@[A-Za-z0-9_]+)?(?:\s|$)/u',$text)){
        if(!preg_match('/^\/send(?:@[A-Za-z0-9_]+)?\s+([1-9][0-9]{0,15})\s+(.+)$/su',$text,$m) || trim($m[2])===''){
            botSend($api,$admin,'Использование: /send ID сообщение');return;
        }
        $target=(int)$m[1];
        if(!knownBotUser($db,$target)){botSend($api,$admin,'Пользователь не найден в базе.');return;}
        $r=botSend($api,$target,$m[2]);
        botSend($api,$admin,botOk($r)?"Сообщение отправлено пользователю $target.":"Не удалось доставить сообщение пользователю $target.");
        return;
    }
    if(preg_match('/^\/broadcast(?:@[A-Za-z0-9_]+)?(?:\s|$)/u',$text)){
        if(!preg_match('/^\/broadcast(?:@[A-Za-z0-9_]+)?\s+(.+)$/su',$text,$m)||trim($m[1])===''){
            botSend($api,$admin,'Использование: /broadcast сообщение');return;
        }
        createBroadcast($db,$api,$admin,$m[1]);return;
    }
    if(preg_match('/^\/broadcast_status(?:@[A-Za-z0-9_]+)?\s*$/u',$text)){
        $q=$db->prepare('SELECT id,status FROM bot_broadcasts WHERE admin_chat_id=? ORDER BY id DESC LIMIT 1');
        $q->execute([$admin]);$b=$q->fetch(PDO::FETCH_ASSOC);
        $labels=['draft'=>'ожидает подтверждения','queued'=>'в процессе','done'=>'завершена','cancelled'=>'отменена'];
        botSend($api,$admin,$b?broadcastSummary($db,(int)$b['id'])."\nСтатус: ".($labels[$b['status']]??$b['status']):'Рассылок пока нет.');return;
    }
    if(preg_match('/^\/broadcast_continue(?:@[A-Za-z0-9_]+)?\s*$/u',$text)){
        processBroadcasts($db,$api,$admin);
        botSend($api,$admin,'Очередь проверена. /broadcast_status — состояние.');return;
    }
    $replyId=$msg['reply_to_message']['message_id']??null;
    if(is_int($replyId)){
        $q=$db->prepare('SELECT telegram_id FROM bot_reply_routes WHERE admin_chat_id=? AND admin_message_id=?');
        $q->execute([$admin,$replyId]);
        $target=$q->fetchColumn();
        if($target!==false){
            $target=(int)$target;
            if(!knownBotUser($db,$target)){botSend($api,$admin,'Пользователь удалён из базы.');return;}
            $r=$api('copyMessage',['chat_id'=>$target,'from_chat_id'=>$admin,'message_id'=>$msg['message_id']]);
            botSend($api,$admin,botOk($r)?"Ответ отправлен пользователю $target.":"Не удалось доставить ответ пользователю $target.");
            return;
        }
    }
    adminHelp($api,$admin);
}

function handleBotUpdate(PDO $db, callable $api, int $admin, array $update): void
{
    $updateId=$update['update_id']??null;
    if(!is_int($updateId) || $updateId<0 || $admin<=0) return;
    if(isset($update['callback_query']) && is_array($update['callback_query'])){
        $cb=$update['callback_query'];
        // Reject all commands and callbacks from non-admins.
        if(($cb['from']['id']??null)!==$admin || ($cb['from']['is_bot']??false)
            || ($cb['message']['chat']['id']??null)!==$admin || ($cb['message']['chat']['type']??'')!=='private')return;
        if(claimBotUpdate($db,$updateId)) broadcastCallback($db,$api,$admin,$cb);
        return;
    }
    $msg=$update['message']??null;
    if(!is_array($msg)||!is_int($msg['message_id']??null)||$msg['message_id']<=0)return;
    $sender=privateSender($msg);
    if($sender===null||!claimBotUpdate($db,$updateId))return;
    if($sender===$admin) adminMessage($db,$api,$admin,$msg);
    else relayToAdmin($db,$api,$admin,$sender,$msg);
}
