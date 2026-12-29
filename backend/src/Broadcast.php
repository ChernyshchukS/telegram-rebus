<?php
declare(strict_types=1);

function botSend(callable $api, int $chat, string $text, array $extra=[]): array
{
    return $api('sendMessage', ['chat_id'=>$chat,'text'=>$text]+$extra);
}

function botOk(array $r): bool { return ($r['ok'] ?? false) === true; }

function broadcastCounts(PDO $db, int $id): array
{
    $q=$db->prepare('SELECT status, COUNT(*) AS n FROM bot_broadcast_targets WHERE broadcast_id=? GROUP BY status');
    $q->execute([$id]);
    $counts=[0=>0,1=>0,2=>0,3=>0];
    foreach($q->fetchAll(PDO::FETCH_ASSOC) as $row) $counts[(int)$row['status']]=(int)$row['n'];
    return $counts;
}

function broadcastSummary(PDO $db, int $id): string
{
    $c=broadcastCounts($db,$id);
    return "Рассылка #$id\nВсего: ".array_sum($c)."\nОтправлено: {$c[2]}\nНе доставлено: {$c[3]}\nВ очереди: ".($c[0]+$c[1]);
}

// Workers use conditional claims to prevent duplicate sends when cron and a
// webhook run concurrently. No transaction stays open across a Telegram call.
function processBroadcasts(PDO $db, callable $api, int $admin, float $budget=7.0, int $limit=20): void
{
    $deadline=microtime(true)+$budget;
    // A worker killed after contacting Telegram has an ambiguous result.
    // Count that message as failed rather than risk sending it twice.
    $recover=$db->prepare('UPDATE bot_broadcast_targets SET status=3 WHERE status=1 AND available_at < ?');
    $recover->execute([time()-300]);
    for($i=0;$i<$limit && microtime(true)<$deadline;$i++){
        $q=$db->prepare("SELECT t.broadcast_id,t.telegram_id,t.attempts,b.message
          FROM bot_broadcast_targets t JOIN bot_broadcasts b ON b.id=t.broadcast_id
          WHERE t.status=0 AND t.available_at<=? AND b.status='queued'
          ORDER BY t.broadcast_id,t.telegram_id LIMIT 1");
        $q->execute([time()]);
        $row=$q->fetch(PDO::FETCH_ASSOC);
        $q->closeCursor();
        if(!$row) break;
        $bid=(int)$row['broadcast_id'];
        $uid=(int)$row['telegram_id'];
        $claim=$db->prepare('UPDATE bot_broadcast_targets SET status=1,available_at=?,attempts=attempts+1 WHERE broadcast_id=? AND telegram_id=? AND status=0 AND available_at<=?');
        $claim->execute([time(),$bid,$uid,time()]);
        if($claim->rowCount()!==1) continue;
        try {$res=botSend($api,$uid,$row['message']);}
        catch(Throwable){$res=['ok'=>false];}
        if(($res['error_code']??0)===429){
            $retry=max(1,(int)($res['parameters']['retry_after']??1));
            $retryAt=time()+$retry;
            if((int)$row['attempts']<4){
                $db->prepare('UPDATE bot_broadcast_targets SET status=0,available_at=? WHERE broadcast_id=? AND telegram_id=?')->execute([$retryAt,$bid,$uid]);
            } else {
                $db->prepare('UPDATE bot_broadcast_targets SET status=3 WHERE broadcast_id=? AND telegram_id=?')->execute([$bid,$uid]);
            }
            $db->prepare('UPDATE bot_broadcast_targets SET available_at=? WHERE status=0 AND available_at<?')->execute([$retryAt,$retryAt]);
            break;
        }
        $db->prepare('UPDATE bot_broadcast_targets SET status=? WHERE broadcast_id=? AND telegram_id=?')->execute([botOk($res)?2:3,$bid,$uid]);
        usleep(100000);
    }
    // A completed or empty campaign reports once; an admin can always ask status.
    $q=$db->query("SELECT id FROM bot_broadcasts b WHERE status='queued'
      AND NOT EXISTS (SELECT 1 FROM bot_broadcast_targets t WHERE t.broadcast_id=b.id AND t.status IN (0,1)) ORDER BY id LIMIT 10");
    foreach($q->fetchAll(PDO::FETCH_COLUMN) as $id){
        if(microtime(true)>$deadline) break;
        $id=(int)$id;
        $claim=$db->prepare("UPDATE bot_broadcasts SET status='done' WHERE id=? AND status='queued'");
        $claim->execute([$id]);
        if($claim->rowCount()===1) botSend($api,$admin,broadcastSummary($db,$id));
    }
}

function createBroadcast(PDO $db, callable $api, int $admin, string $message): void
{
    $db->prepare('INSERT INTO bot_broadcasts (admin_chat_id,message) VALUES (?,?)')->execute([$admin,$message]);
    $id=(int)$db->lastInsertId();
    $count=(int)$db->query('SELECT COUNT(*) FROM users WHERE telegram_id>0')->fetchColumn();
    $response=botSend($api,$admin,"Рассылка #$id всем зарегистрированным пользователям (сейчас $count).\nПодтвердить отправку?",[
        'reply_markup'=>['inline_keyboard'=>[[['text'=>'Отправить всем','callback_data'=>"bc:send:$id"],['text'=>'Отмена','callback_data'=>"bc:cancel:$id"]]]]
    ]);
    if(!botOk($response)){
        $db->prepare("UPDATE bot_broadcasts SET status='cancelled' WHERE id=? AND status='draft'")->execute([$id]);
    }
}

function broadcastCallback(PDO $db, callable $api, int $admin, array $callback): void
{
    $data=$callback['data']??'';
    $qid=$callback['id']??'';
    if(!is_string($qid)||!is_string($data)||!preg_match('/^bc:(send|cancel):([1-9][0-9]*)$/D',$data,$m)) return;
    $id=(int)$m[2];
    $db->beginTransaction();
    try{
        $claim=$db->prepare("UPDATE bot_broadcasts SET status=? WHERE id=? AND admin_chat_id=? AND status='draft'");
        $claim->execute([$m[1]==='send'?'queued':'cancelled',$id,$admin]);
        $changed=$claim->rowCount()===1;
        if($changed && $m[1]==='send'){
            $db->prepare('INSERT INTO bot_broadcast_targets (broadcast_id,telegram_id) SELECT ?,telegram_id FROM users WHERE telegram_id>0')->execute([$id]);
        }
        $db->commit();
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    $api('answerCallbackQuery',['callback_query_id'=>$qid,'text'=>$changed?($m[1]==='send'?'Рассылка запущена':'Отменено'):'Эта рассылка уже обработана']);
    if(!$changed) return;
    $messageId=$callback['message']['message_id']??null;
    if(is_int($messageId)) $api('editMessageReplyMarkup',['chat_id'=>$admin,'message_id'=>$messageId,'reply_markup'=>['inline_keyboard'=>[]]]);
    if($m[1]==='send'){
        botSend($api,$admin,"Рассылка #$id поставлена в очередь.");
        processBroadcasts($db,$api,$admin);
    }else botSend($api,$admin,"Рассылка #$id отменена.");
}
