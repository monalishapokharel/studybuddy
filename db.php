<?php
$host = "localhost";
$username = "root";
$password = "";
$database = "login";  // Note: avoid space in DB name; use `log_in` or `login` instead if possible.

$con = new mysqli($host, $username, $password, $database);

// Check connection
if ($con->connect_error) {
    die("Connection failed: " . $con->connect_error);
}
?>
