<?php
require __DIR__.'/../includes/care.php';signedIn('officer');
if(!$isPost)go('report.php');
[$title,$query,$headers]=match(true){
    isset($_POST['appointment_report'])=>['Visits','SELECT maternal_uname,stage,req_date,description,status FROM appointments ORDER BY id DESC',['Patient','Visit type','Requested','Reason','Status']],
    isset($_POST['maternal_report'])=>['Patients','SELECT fullname,email,address,birth_date,phone FROM maternals ORDER BY id',['Name','Email','Address','Birth date','Phone']],
    isset($_POST['child_report'])=>['Children','SELECT child_name,maternal_uname,gender,blood_group,weight,vaccinated,remarks FROM child ORDER BY id',['Name','Patient','Gender','Blood group','Weight','Vaccinated','Notes']],
    default=>go('report.php')
};
ob_start();?>
<table border="1" cellpadding="5"><thead><tr><?php foreach($headers as $label):?><th><?=h($label)?></th><?php endforeach?></tr></thead>
<tbody><?php foreach(rows($query) as $row):?><tr><?php foreach($row as $key=>$value):?><td><?=h(match($key){'status'=>['Pending','Approved','Declined'][(int)$value]??'Check status','stage'=>stageLabel($value),default=>$value})?></td><?php endforeach?></tr><?php endforeach?></tbody></table>
<?php
$table=ob_get_clean();
if(is_file(__DIR__.'/../library/tcpdf.php')){
    require_once __DIR__.'/../library/tcpdf.php';
    $pdf=new TCPDF('L','mm','A4',true,'UTF-8',false);
    $pdf->setPrintHeader(false);$pdf->setPrintFooter(false);$pdf->SetFont('helvetica','',10);
    $pdf->AddPage();$pdf->writeHTML('<h1>'.$title.'</h1>'.$table);$pdf->Output(strtolower($title).'.pdf','I');exit;
}
startPage($title,'officer','report');?>
<section class="box"><div class="heading"><h1><?=$title?></h1><button id="print" class="quiet">Print or save PDF</button></div><div class="sheet"><?=$table?></div>
<a class="back" href="report.php"><?=icon('back',18)?>Reports</a></section><?php endPage();
