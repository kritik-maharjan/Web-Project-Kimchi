<?php
session_name('admin_session');
session_start();
include 'adminauth.php';
redirectIfNotAuthenticated();

// Set JSON header
header('Content-Type: application/json');

$response = [
    'success' => false,
    'message' => '',
    'error' => ''
];

// Validate CSRF token
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    $response['error'] = 'Invalid CSRF token';
    echo json_encode($response);
    exit;
}

// Validate payment ID
if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
    $response['error'] = 'Invalid payment ID';
    echo json_encode($response);
    exit;
}

$host = "localhost";
$username = "root";
$password = "";
$dbname = "food";

try {
    $conn = new mysqli($host, $username, $password, $dbname);
    if ($conn->connect_error) {
        throw new Exception("Database connection failed: " . $conn->connect_error);
    }

    $id = (int)$_POST['id'];

    // First check if payment exists
    $check_sql = $conn->prepare("SELECT id FROM payments WHERE id = ?");
    $check_sql->bind_param("i", $id);
    $check_sql->execute();
    $check_result = $check_sql->get_result();
    
    if ($check_result->num_rows === 0) {
        throw new Exception("Payment not found");
    }
    $check_sql->close();

    // Delete the payment
    $delete_sql = $conn->prepare("DELETE FROM payments WHERE id = ?");
    $delete_sql->bind_param("i", $id);

    if ($delete_sql->execute()) {
        $response['success'] = true;
        $response['message'] = "Payment deleted successfully";
        
        // Optionally delete related order if needed
        // $conn->query("DELETE FROM orders WHERE payment_id = $id");
    } else {
        throw new Exception("Error deleting payment: " . $conn->error);
    }
    
    $delete_sql->close();
} catch (Exception $e) {
    $response['error'] = $e->getMessage();
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}

echo json_encode($response);
exit;