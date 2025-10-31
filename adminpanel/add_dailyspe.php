<?php
session_start();
$host = "localhost";
$username = "root";
$password = "";
$dbname = "food";

$conn = new mysqli($host, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $menu_item_id = $_POST['menu_item_id'] ?? 0;
    $day_of_week = $_POST['day_of_week'] ?? '';

    // Input validation
    if (!$menu_item_id || !$day_of_week) {
        $_SESSION['message'] = "Both menu item and day of the week are required.";
        header("Location: dashboard.php");
        exit;
    }

    $sql = "INSERT INTO daily_specials (menu_item_id, day_of_week) VALUES (?, ?)";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("is", $menu_item_id, $day_of_week);
        if ($stmt->execute()) {
            $_SESSION['message'] = "Daily special added successfully.";
        } else {
            $_SESSION['message'] = "Error: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $_SESSION['message'] = "Error preparing statement: " . $conn->error;
    }

    header("Location: dashboard.php");
    exit;
}

$conn->close();
?>
