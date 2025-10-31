<?php
session_name('admin_session');
session_start();

include 'adminauth.php';
include('dbCon.php');
redirectIfNotAuthenticated();


header('Content-Type: application/json');




$response = ['success' => false];

// Make sure the ID is provided
if (isset($_POST['id'])) {
    $id = intval($_POST['id']);

    // Prepare and execute the delete query
    $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        $response['success'] = true;
    } else {
        $response['error'] = 'Database execution failed';
    }
} else {
    $response['error'] = 'Missing category ID';
}

echo json_encode($response);
?>
