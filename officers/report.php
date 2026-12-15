<?php
require __DIR__.'/../includes/care.php';signedIn('officer');
startPage('Reports','officer','report');?>
<section class="box narrow"><h1>Reports</h1><p class="sub">Open a report to print or save as a PDF.</p>
<div class="list"><?php foreach(['appointment'=>'Visits','maternal'=>'Patients','child'=>'Children'] as $key=>$text):?>
<form action="generate_report.php" method="post"><?=token()?><button class="btn secondary" name="<?=$key?>_report"><?=icon('chart',17)?><?=$text?> <?=icon('next',16)?></button></form>
<?php endforeach?></div></section><?php endPage();
