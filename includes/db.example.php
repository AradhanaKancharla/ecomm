<?php
// Copy this file to db.php and fill in your own details.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$host = "127.0.0.1";
$user = "root";
$pass = "";          // your MySQL password
$db   = "ecomm";
$port = 3306;        // XAMPP default is 3306

try {
    $conn = new mysqli($host, $user, $pass, $db, $port);
    $conn->set_charset("utf8mb4");
} catch (mysqli_sql_exception $e) {
    die("DB connection error: " . $e->getMessage());
}