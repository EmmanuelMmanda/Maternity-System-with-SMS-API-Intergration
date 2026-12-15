<?php
require __DIR__.'/care.php';
$user=signedIn($role);$officer=$role==='officer';
$cards=$officer?[
    ['Patients',countRows('maternals'),'maternals.php','person'],
    ['Visits',countRows('appointments'),'appointments.php','cal'],
    ['Approved',countRows('appointments WHERE status=1'),'appointments.php?status=approved','check'],
    ['Children',countRows('child'),'child.php','mother']
]:[
    ['Visits',countRows('appointments WHERE maternal_uname=?',[$user]),'appointments.php','cal'],
    ['Messages',countRows('notifications WHERE maternal_uname=?',[$user]),'notifications.php','bell']
];
startPage('Overview',$role,'home');?>
<section class="box"><h1>Overview</h1><p class="sub"><?=h($user)?></p>
<div class="cards"><?php foreach($cards as [$label,$count,$href,$icon]):?><a href="<?=$href?>" class="card"><div class="line"><b><?=$label?></b><?=icon($icon)?></div><span class="number"><?=$count?></span></a><?php endforeach?></div>
<div class="actions"><a class="btn" href="appointments.php<?=$officer?'?status=pending':''?>"><?=$officer?'Review pending visits':'Request a visit'?> <?=icon('go',18)?></a>
<a class="btn secondary" href="diagnosis.php"><?=$officer?'Add a care record':'My care records'?></a></div></section><?php endPage();
