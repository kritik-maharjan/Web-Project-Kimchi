<?php
// Use environment variables with fallbacks
$host = getenv('DB_HOST') ?: 'localhost';
$username = getenv('DB_USERNAME') ?: 'root';
$password = getenv('DB_PASSWORD') ?: '';
$dbname = getenv('DB_NAME') ?: 'food';

$conn = mysqli_connect($host, $username, $password, $dbname);

if (!$conn) {
    die("MySQL connection failed: " . mysqli_connect_error());
}
?>