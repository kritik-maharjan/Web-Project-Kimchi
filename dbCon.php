<?php
// dbCon.php - PostgreSQL version
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Get environment variables for PostgreSQL
$host = getenv('DB_HOST') ?: $_ENV['DB_HOST'] ?? 'localhost';
$user = getenv('DB_USER') ?: $_ENV['DB_USER'] ?? 'postgres';
$pass = getenv('DB_PASS') ?: $_ENV['DB_PASS'] ?? '';
$dbname = getenv('DB_NAME') ?: $_ENV['DB_NAME'] ?? 'kimchikart';
$port = getenv('DB_PORT') ?: $_ENV['DB_PORT'] ?? 5432;

// Try PostgreSQL PDO connection first
try {
    $dsn = "pgsql:host=$host;port=$port;dbname=$dbname";
    $conn = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    
    // For backward compatibility, create a mysqli-style global variable
    $GLOBALS['mysqli_conn'] = $conn;
    
} catch (PDOException $e) {
    die("PostgreSQL Connection Error: " . $e->getMessage());
}

// Helper function for mysqli compatibility
function mysqli_query($conn, $sql) {
    if ($conn instanceof PDO) {
        return $conn->query($sql);
    }
    return false;
}

function mysqli_fetch_assoc($result) {
    if ($result instanceof PDOStatement) {
        return $result->fetch(PDO::FETCH_ASSOC);
    }
    return false;
}

function mysqli_num_rows($result) {
    if ($result instanceof PDOStatement) {
        return $result->rowCount();
    }
    return 0;
}

function mysqli_prepare($conn, $sql) {
    if ($conn instanceof PDO) {
        return $conn->prepare($sql);
    }
    return false;
}

function mysqli_stmt_execute($stmt) {
    if ($stmt instanceof PDOStatement) {
        return $stmt->execute();
    }
    return false;
}

function mysqli_stmt_get_result($stmt) {
    return $stmt; // In PDO, the statement itself is the result
}

function mysqli_real_escape_string($conn, $string) {
    if ($conn instanceof PDO) {
        return $conn->quote($string);
    }
    return addslashes($string);
}
?>
