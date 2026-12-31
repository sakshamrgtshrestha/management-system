<?php
// Disable mysqli exceptions so we can handle errors manually
mysqli_report(MYSQLI_REPORT_OFF);

$host     = "localhost";
$dbname   = "bms";
$username = "root";
$password = "";

$conn = @mysqli_connect($host, $username, $password, $dbname);

if(!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}
?>