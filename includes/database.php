<?php
// Local installation: never fall back to a privileged or shared account.
$dbName = getenv('CARE_DB');
$dbUser = getenv('CARE_DB_USER');
$dbPassword = getenv('CARE_DB_PASSWORD');
if (!$dbName || !$dbUser || !$dbPassword) {
    throw new RuntimeException('Local database settings are missing. See docs/local-setup.md.');
}
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn = new mysqli('127.0.0.1', $dbUser, $dbPassword, $dbName, 3306);
unset($dbName, $dbUser, $dbPassword);
