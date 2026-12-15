<?php
require __DIR__.'/../includes/care.php';
signedIn('officer');
$filters=[''=>'All visits','pending'=>'Pending','approved'=>'Approved','declined'=>'Declined'];
$state=$_GET['status']??'';
$flag=['pending'=>0,'approved'=>1,'declined'=>2];
if(!is_string($state)||!isset($filters[$state]))$state='';
$list=rows('SELECT a.id,a.stage,a.status,a.req_date,m.fullname FROM appointments a LEFT JOIN maternals m ON m.username=a.maternal_uname '.($state?'WHERE a.status=? ':'').'ORDER BY a.status,a.id DESC',$state?[$flag[$state]]:[]);
startPage('Visits','officer','appointments');?>
<section class="box narrow"><h1>Visits</h1><p class="sub">Clinic appointments</p>
<form method="get" class="filters"><?php choices('Status','status',$filters,$state,false);?><button class="btn secondary">Show visits</button></form>
<div class="list"><?php if(!$list):?><p>No visits found.</p><?php endif;foreach($list as $a):?>
<a class="card case-link" href="viewapp.php?app_id=<?=(int)$a['id']?>"><span><b><?=h($a['fullname']??'Patient unavailable')?></b><small><?=h(stageLabel($a['stage']))?> · <?=h(when($a['req_date']))?></small></span><?=badge($a['status'])?><?=icon('next',16)?></a>
<?php endforeach?></div></section><?php endPage();
