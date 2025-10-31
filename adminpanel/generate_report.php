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
    die(json_encode(['error' => 'Connection failed']));
}


$query = "SELECT COUNT(*) as count FROM menu_items WHERE Quantity <= 5";
$result = $conn->query($query);
$count = $result->fetch_assoc()['count'];

header('Content-Type: application/json');
echo json_encode(['count' => $count]);
?>