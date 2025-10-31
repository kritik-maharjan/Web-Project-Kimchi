<?php
session_name('admin_session');
session_start();
include 'adminauth.php';
redirectIfNotAuthenticated();
include 'dbCon.php';
header('Content-Type: application/json');

if (isset($_POST['id'], $_POST['payment_status'], $_POST['csrf_token']) && $_POST['csrf_token'] === $_SESSION['csrf_token']) {
    $id = (int)$_POST['id'];
    $payment_status = $_POST['payment_status'];

    if (in_array($payment_status, ['Pending', 'Success', 'Failed'])) {
        //$conn = new mysqli("localhost", "root", "", "food ");

        if ($conn->connect_error) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Database connection failed.']);
            exit;
        }

        $select_sql = $conn->prepare("SELECT payment_status FROM payments WHERE id = ?");
        $select_sql->bind_param("i", $id);
        $select_sql->execute();
        $select_sql->store_result();
        $select_sql->bind_result($current_status);
        $select_sql->fetch();
        $select_sql->close();

        if ($current_status === 'Success') {
            echo json_encode(['success' => false, 'message' => "Status is already 'Success'. Cannot modify."]);
        } else {
            $update_sql = $conn->prepare("UPDATE payments SET payment_status = ? WHERE id = ?");
            $update_sql->bind_param("si", $payment_status, $id);

            if ($update_sql->execute()) {
                // If updating to Success, also update the order status
                if ($payment_status === 'Success') {
                    $order_sql = $conn->prepare("UPDATE orders SET status = 'Completed' WHERE id = (SELECT order_id FROM payments WHERE id = ?)");
                    $order_sql->bind_param("i", $id);
                    $order_sql->execute();
                    $order_sql->close();
                }
                
                echo json_encode(['success' => true, 'message' => "Payment status updated successfully"]);
            } else {
                echo json_encode(['success' => false, 'message' => "Update failed: " . $conn->error]);
            }

            $update_sql->close();
        }

        $conn->close();
    } else {
        echo json_encode(['success' => false, 'message' => "Invalid status provided."]);
    }
} else {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid request or CSRF token.']);
}
?>