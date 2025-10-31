<?php
session_start();
header('Content-Type: application/json');
include 'dbCon.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}



$id = $_POST['id'] ?? null;
$name = trim($_POST['name'] ?? '');

if (empty($id) || empty($name)) {
    echo json_encode(['success' => false, 'error' => 'Missing ID or name']);
    exit;
}

// Optional: sanitize or validate further

$sql = "UPDATE categories SET name = ? WHERE id = ?";
$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param("si", $name, $id);
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Execute failed']);
    }
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'error' => 'Prepare failed']);
}

$conn->close();
?>