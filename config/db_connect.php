<?php
// Database connection file. Include it in every page that needs the database.
require_once __DIR__ . '/config.php';

// Make mysqli throw errors so we notice them while developing
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$host = "localhost";
$dbUser = "root";
$dbPass = "";
$dbName = "vexaA";

$conn = new mysqli($host, $dbUser, $dbPass, $dbName);
$conn->set_charset("utf8mb4");
