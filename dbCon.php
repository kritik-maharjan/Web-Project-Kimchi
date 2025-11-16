<?php
// Use environment variables with fallbacks for local development
$host = getenv('DB_HOST') ?: 'localhost';
$username = getenv('DB_USERNAME') ?: 'root';
$password = getenv('DB_PASSWORD') ?: 'password';
$dbname = getenv('DB_NAME') ?: 'food';

$conn = mysqli_connect($host, $username, $password, $dbname);

if (!$conn) {
    die("MySQL connection failed: " . mysqli_connect_error());
}
$conn = mysqli_connect($servername, $username, $password, $dbname);

?>
