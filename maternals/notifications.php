<?php
require __DIR__.'/../includes/care.php';
$user=signedIn('maternal');
if($isPost&&post('action')==='delete'){
    $changed=change('DELETE FROM notifications WHERE id=? AND maternal_uname=? AND notification NOT LIKE ?',[(int)post('id'),$user,'Visit #%: Your clinic visit is confirmed for %']);
    go('notifications.php',$changed?'Message removed.':'Message unavailable.');
}
$items=rows('SELECT * FROM notifications WHERE maternal_uname=? ORDER BY id DESC',[$user]);
startPage('Messages','maternal','notifications');?>
<section class="box narrow"><h1>Messages</h1><div class="list"><?php if(!$items):?><p class="empty">No messages yet.</p><?php endif;foreach($items as $a):$linked=preg_match('/^Visit #(\d+): Your clinic visit is confirmed for /',$a['notification'],$match);?>
<article class="card" <?=$linked?'id="visit-'.(int)$match[1].'"':''?>><h2><?=h(when($a['appointment_date']))?> · <?=h(substr($a['appointment_time'],0,5))?></h2><p class="sub"><?=h($a['notification'])?></p>
<details><summary>Message details <?=icon('down',15)?></summary><small>Sent <?=h($a['sent_on'])?></small>
<?php if(!$linked):?><form method="post" data-confirm="Remove this message? This will not cancel the visit."><?=token()?><input type="hidden" name="id" value="<?=(int)$a['id']?>"><button class="quiet" name="action" value="delete">Delete message</button></form><?php endif?></details></article>
<?php endforeach?></div><a class="back" href="appointments.php"><?=icon('back',18)?>My appointments</a></section><?php endPage();
