<?php
require __DIR__.'/../includes/care.php';signedIn('officer');
go('notifications.php','Select a patient to send a message.');
