<?php
require __DIR__.'/../includes/care.php';
$user=signedIn('maternal');$error='';
if($isPost){
    if(post('action')==='cancel'){
        $n=change('DELETE FROM appointments WHERE id=? AND maternal_uname=? AND status=0',[(int)post('id'),$user]);
        go('appointments.php',$n?'Request cancelled.':'The request changed. Check its status.');
    }
    $day=post('date');$reason=post('description');$stage=post('stage');
    if(!isset(STAGES[$stage])||!dateOk($day)||$day<date('Y-m-d'))$error='Choose a visit type and a date from today onwards.';
    elseif($reason===''||strlen($reason)>200)$error='Enter a short reason for the visit.';
    elseif(!isset($_SESSION['sendKey'])||!hash_equals($_SESSION['sendKey'],post('request_id')))go('appointments.php','Check your latest requests.');
    else{
        change('INSERT INTO appointments (maternal_uname,description,req_date,stage,status) VALUES (?,?,?,?,0)',[$user,$reason,$day,$stage]);
        unset($_SESSION['sendKey']);go('appointments.php','Request sent. You can check the status below.');
    }
}
$_SESSION['sendKey']??=bin2hex(random_bytes(12));
$confirmed=[];
foreach(rows('SELECT notification FROM notifications WHERE maternal_uname=? AND notification LIKE ?',[$user,'Visit #%: Your clinic visit is confirmed for %']) as $n){
    if(preg_match('/^Visit #(\d+): /',$n['notification'],$match))$confirmed[$match[1]]=true;
}
$items=rows('SELECT id,stage,status,req_date,description FROM appointments WHERE maternal_uname=? ORDER BY id DESC',[$user]);
startPage('Request a visit','maternal','appointments');
?><div class="split"><section class="box">
<h1>Request a visit</h1><p class="sub">Clinic appointments</p>
<?php errorNote($error);?>
<form method="post"><?=token()?><input type="hidden" name="request_id" value="<?=h($_SESSION['sendKey'])?>">
<?php choices('Visit type','stage',STAGES);inputField('Preferred date','date','date','cal','','min="'.date('Y-m-d').'"');
inputField('Reason for visit','description','text','form','','maxlength="200" placeholder="Routine follow-up"');?>
<button class="btn" name="send">Send request <?=icon('go',18)?></button></form></section>
<section class="box" id="requests"><div class="heading"><h2>My appointments</h2><a href="notifications.php" aria-label="View appointment messages"><?=icon('next')?></a></div>
<div class="list"><?php if(!$items):?><p class="empty">No visit requests yet.</p><?php endif;foreach($items as $a):?>
<details class="card"><summary><span><b><?=h(stageLabel($a['stage']))?> visit</b><small><?=h(when($a['req_date']))?></small></span><?=badge($a['status'])?></summary>
<?php infoRows(['Requested'=>when($a['req_date']),'Reason'=>$a['description']]);?>
<?php if((int)$a['status']===0):?><form method="post" data-confirm="Cancel this visit request?"><?=token()?><input type="hidden" name="id" value="<?=(int)$a['id']?>"><button class="quiet" name="action" value="cancel">Cancel request</button></form>
<?php elseif((int)$a['status']===1):?><a class="quiet" href="notifications.php<?=isset($confirmed[$a['id']])?'#visit-'.(int)$a['id']:''?>"><?=isset($confirmed[$a['id']])?'See confirmed time':'View messages'?> <?=icon('next',17)?></a><?php endif?></details>
<?php endforeach?></div></section></div><?php endPage();
