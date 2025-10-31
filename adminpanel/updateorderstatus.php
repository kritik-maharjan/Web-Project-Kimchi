<?php
session_name('admin_session');
session_start();
include 'adminauth.php';
require 'food/sendmail.php'; // Ensure you have a sendMail function
redirectIfNotAuthenticated();
include 'dbCon.php';


// Ensure form is submitted
if (isset($_POST['id'], $_POST['action'], $_POST['csrf_token']) && $_POST['csrf_token'] === $_SESSION['csrf_token']) {
    $order_id = (int)$_POST['id'];
    $new_status = $_POST['action'];

    // Define valid statuses
    $valid_statuses = ['Pending', 'Accepted', 'Preparing', 'Completed', 'Cancelled'];
    if (!in_array($new_status, $valid_statuses)) {
        $_SESSION['order_message'] = "Invalid order status.";
        header("Location: dashboard.php");
        exit();
    }

    // Fetch user details from the order
    $query = "SELECT email, menu_item FROM orders WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $order = $result->fetch_assoc();
    $stmt->close();

    if (!$order) {
        $_SESSION['order_message'] = "Order not found.";
        header("Location: dashboard.php");
        exit();
    }

    $user_email = $order['email'];
    $order_items = $order['menu_item'];

    // Update the order status
    $update_sql = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $update_sql->bind_param("si", $new_status, $order_id);
    
    if ($update_sql->execute()) {
        $_SESSION['order_message'] = "Order status updated successfully.";

        // Send Email Notification
        $subject = "Your Order #$order_id Status Update";
        $message = "Dear Customer,\n\nYour order containing: $order_items has been updated to: $new_status.\n\nThank you for choosing us!";
        sendMail($user_email, $subject, $message);
    } else {
        $_SESSION['order_message'] = "Error updating order status: " . $conn->error;
    }

    $update_sql->close();
    $conn->close();
    
    header("Location: dashboard.php");
    exit();
}
?>
