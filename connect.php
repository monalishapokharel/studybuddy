<?php

$host="127.0.0.1:3306"; // Added :3307 to target your XAMPP MySQL port
$user="root";
$pass="";
$db="login";
$conn = new mysqli("127.0.0.1", "root", "", "login", 3306);
if($conn->connect_error){
    echo "Failed to connect DB".$conn->connect_error;
}
?>

