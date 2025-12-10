<?php
// dbCon.php - MySQL version for Render
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Get environment variables
$host = getenv('DB_HOST') ?: 'localhost';
$username = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASS') ?: '';
$dbname = getenv('DB_NAME') ?: 'kimchikart';
$port = getenv('DB_PORT') ?: 3306;

// Create MySQLi connection
$conn = new mysqli($host, $username, $password, $dbname, $port);

if ($conn->connect_error) {
    error_log("MySQL Connection Error: " . $conn->connect_error);
    die("Database connection failed. Please try again later.");
}

// Set charset
$conn->set_charset("utf8mb4");

// For backward compatibility
function getDBConnection() {
    global $conn;
    return $conn;
}
?>
