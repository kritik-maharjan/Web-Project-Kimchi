<?php
// dbCon.php - PostgreSQL version
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Get environment variables
$host = getenv("DB_HOST") ?: $_ENV["DB_HOST"] ?? 'localhost';
$user = getenv("DB_USER") ?: $_ENV["DB_USER"] ?? 'renderuser_9x8a';
$pass = getenv("DB_PASS") ?: $_ENV["DB_PASS"] ?? '';
$db   = getenv("DB_NAME") ?: $_ENV["DB_NAME"] ?? 'food_cgg6';
$port = getenv("DB_PORT") ?: $_ENV["DB_PORT"] ?? 5432;

// PostgreSQL connection string
$dsn = "pgsql:host=$host;port=$port;dbname=$db;";

try {
    // Create PDO connection
    $con = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    
    error_log("PostgreSQL connected successfully!");
    
} catch (PDOException $e) {
    error_log("PostgreSQL connection error: " . $e->getMessage());
    die("Database connection failed: " . $e->getMessage());
}

// For backward compatibility with mysqli functions
function getDBConnection() {
    global $con;
    return $con;
}
?>
