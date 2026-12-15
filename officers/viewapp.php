<?php
require __DIR__.'/../includes/care.php';
require __DIR__.'/../includes/care-sms.php';
signedIn('officer');
$id=filter_input(INPUT_GET,'app_id',FILTER_VALIDATE_INT);
$item=$id?first('SELECT a.*,m.fullname,m.phone FROM appointments a JOIN maternals m ON m.username=a.maternal_uname WHERE a.id=?',[$id]):null;
if(!$item)go('appointments.php','Visit not found. Choose a visit from the list.');
$user=$item['maternal_uname'];$error='';
if($isPost){
    $day=post('date');$time=post('time');$approve=post('decision')==='approve';
    if(!in_array(post('decision'),['approve','decline'],true))denied(400,'Choose a decision.');
    if($approve&&(!dateOk($day)||!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D',$time)||$day.' '.$time<=date('Y-m-d H:i')))$error='Choose a future date and time.';
    else{
        $message='Your clinic visit is confirmed for '.when($day).' at '.$time.'.';
        try{
            transaction(function()use($approve,$item,$user,$id,$day,$time,$message){
                $changed=change('UPDATE appointments SET status=? WHERE id=? AND maternal_uname=? AND status=0',[$approve?1:2,$id,$user]);
                if($changed!==1)throw new DomainException('Visit already reviewed.');
                if($approve)change('INSERT INTO notifications (maternal_uname,phone,notification,appointment_date,appointment_time) VALUES (?,?,?,?,?)',[$user,$item['phone'],'Visit #'.$id.': '.$message,$day,$time]);
            });
        }catch(DomainException $e){go('appointments.php','Another decision was already saved.');}
        if(!$approve)go('appointments.php','Visit declined. The patient can see the new status.');
        $sms=post('sms')==='yes'?sendDetails($item['phone'],$message):'SMS not requested.';
        go('appointments.php','Visit approved. In-app message saved. '.$sms);
    }
}
$record=first('SELECT stage,remarks,blood_group,weight FROM diagnosis WHERE maternal_uname=? ORDER BY id DESC LIMIT 1',[$user]);
startPage('Review visit','officer','appointments');?>
<div class="split"><section class="box">
<div class="heading"><h1>Review visit</h1><?=badge($item['status'])?></div>
<div class="visit card"><?php infoRows(['Patient'=>$item['fullname'],'Service'=>stageLabel($item['stage']).' care','Reason'=>$item['description'],'Requested'=>when($item['req_date'])]);?></div>
<?php if((int)$item['status']===0):?>
<h2>Confirm appointment</h2><?php errorNote($error);?>
<form method="post"><?=token()?>
<?php inputField('Date','date','date','cal',$item['req_date'],'min="'.date('Y-m-d').'"');inputField('Time','time','time','time');?>
<?php if(smsEnabled()):?><label class="info"><input type="checkbox" name="sms" value="yes">Send the appointment time by SMS after approval.</label>
<?php else: notice('The patient will see the time in Messages. SMS is off.');endif;?>
<button class="btn" name="decision" value="approve"><?=icon('check',18)?> Approve visit</button></form>
<form method="post" data-confirm="Decline this visit request?"><?=token()?><button class="quiet center" name="decision" value="decline">Decline request</button></form>
<?php endif?><a class="back" href="appointments.php"><?=icon('back',18)?>All visits</a></section>
<section class="box"><h2>Patient</h2><div class="card"><?php infoRows(['Name'=>$item['fullname'],'Patient ID'=>$user,'Visit reference'=>'#'.$id]);?></div>
<details><summary><?=icon('form',18)?>Latest care record <?=icon('down',17)?></summary>
<?php if($record):?><div class="card"><?php infoRows(['Stage'=>stageLabel($record['stage']),'Weight'=>$record['weight'],'Blood group'=>$record['blood_group'],'Notes'=>$record['remarks']]);?></div>
<?php else:?><p class="muted">No record added yet.</p><?php endif?></details></section></div><?php endPage();
