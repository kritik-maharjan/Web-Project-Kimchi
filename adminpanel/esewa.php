
<?php
session_name('admin_session');
session_start();

include 'adminauth.php';

$host = "localhost";
$username = "root";
$password = "";
$dbname = "food ";

$conn = new mysqli($host, $username, $password, $dbname);
if ($conn->connect_error) {
    die(json_encode(['error' => 'Connection failed: ' . $conn->connect_error]));
}

// Query to count menu items with quantity <= 5
$query = "SELECT COUNT(*) AS low_stock_count FROM menu_items WHERE Quantity <= 5";
$result = $conn->query($query);

if ($result) {
    $row = $result->fetch_assoc();
    echo json_encode([
        'low_stock_count' => $row['low_stock_count']
    ]);
} else {
    echo json_encode(['error' => 'Error checking stock levels']);
}

$conn->close();
?>