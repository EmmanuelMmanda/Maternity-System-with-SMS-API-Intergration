<?php
require __DIR__.'/../includes/care.php';
require __DIR__.'/../includes/care-sms.php';
signedIn('officer');
$names=[];foreach(rows('SELECT username,fullname FROM maternals ORDER BY fullname') as $r)$names[$r['username']]=$r['fullname'].' · '.$r['username'];
$error='';
if($isPost){
    $id=post('name');$day=post('date');$time=post('time');$msg=post('message');
    if(!isset($names[$id])||!dateOk($day)||!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D',$time)||!$msg||strlen($msg)>160)$error='Choose a patient, date and time and add a short message.';
    elseif(!isset($_SESSION['noteKey'])||!hash_equals($_SESSION['noteKey'],post('request_id')))go('notifications.php','Check the last message before sending another.');
    else{
        $m=first('SELECT phone FROM maternals WHERE username=?',[$id]);
        if(!$m)go('notifications.php','Patient unavailable.');
        change('INSERT INTO notifications (maternal_uname,phone,notification,appointment_date,appointment_time) VALUES (?,?,?,?,?)',[$id,$m['phone'],$msg,$day,$time]);
        unset($_SESSION['noteKey']);
        go('notifications.php','Message saved. '.(post('sms')==='yes'?sendDetails($m['phone'],$msg):'SMS not requested.'));
    }
}
$_SESSION['noteKey']??=bin2hex(random_bytes(12));
startPage('Messages','officer','notifications');?>
<section class="box narrow"><h1>Messages</h1><p class="sub">Send a visit reminder</p><?php errorNote($error);?>
<form method="post"><?=token()?><input type="hidden" name="request_id" value="<?=h($_SESSION['noteKey'])?>">
<?php choices('Patient','name',[''=>'Choose a patient']+$names);inputField('Date','date','date','cal');inputField('Time','time','time','time');?>
<label class="field"><span>Message</span><textarea name="message" required maxlength="160"><?=h(post('message'))?></textarea></label>
<?php if(smsEnabled()):?><label class="info"><input type="checkbox" name="sms" value="yes">Also send an SMS to the registered phone</label><?php else:notice('In-app message only. SMS is off.');endif;?>
<button class="btn">Send message <?=icon('go',17)?></button></form></section><?php endPage();
