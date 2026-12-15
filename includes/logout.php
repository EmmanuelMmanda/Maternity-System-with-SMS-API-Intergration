<?php
require __DIR__.'/care.php';
if(!$isPost)denied(405,'Sign out from the account menu.');
$_SESSION=[];session_destroy();go('../index.php');
