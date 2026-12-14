<?php
// One shared database connection for every page.
// Settings come from config.php (or environment variables on Cloud Run).
$cfg = require __DIR__ . '/config.php';

mysqli_report(MYSQLI_REPORT_OFF);
$conn = new mysqli(
    $cfg['db_socket'] ? null : $cfg['db_host'],
    $cfg['db_user'],
    $cfg['db_pass'],
    $cfg['db_name'],
    $cfg['db_port'],
    $cfg['db_socket'] ?: null
);

if ($conn->connect_error) {
    error_log('StudyBuddy DB connection failed: ' . $conn->connect_error);
    http_response_code(500);
    exit('Database connection failed. Check the database settings in config.php.');
}
$conn->set_charset('utf8mb4');

// Some pages use $con, others $conn: both point to the same connection.
$con = $conn;
