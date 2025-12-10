<?php
require_once 'dbCon.php';

echo "<h2>PostgreSQL Connection Test</h2>";

try {
    // Test query
    $stmt = $con->query("SELECT version()");
    $version = $stmt->fetchColumn();
    echo "✓ PostgreSQL Version: " . $version . "<br>";
    
    // List tables
    echo "<h3>Database Tables:</h3>";
    $stmt = $con->query("SELECT table_name FROM information_schema.tables WHERE table_schema = 'public'");
    $tables = $stmt->fetchAll();
    
    if (count($tables) > 0) {
        echo "<ul>";
        foreach ($tables as $table) {
            echo "<li>" . $table['table_name'] . "</li>";
        }
        echo "</ul>";
    } else {
        echo "No tables found in database.<br>";
        echo "You may need to import your MySQL data to PostgreSQL.";
    }
    
} catch (PDOException $e) {
    echo "✗ Error: " . $e->getMessage();
}
?>
