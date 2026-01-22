<?php
// Database configuration
$host = 'localhost';
$user = 'root';
$password = '';
$dbname = 'furniture';

$conn = new mysqli($host, $user, $password, $dbname);
if (!$conn) {
    die("Connection failed: " . $conn->connect_error);
}

?>
