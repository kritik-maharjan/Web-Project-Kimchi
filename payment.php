<?php
include 'dbCon.php'; 

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $order_id = $_POST['order_id'];
    $payment_method = $_POST['payment_method'];
    $transaction_id = $_POST['transaction_id'] ?? NULL; 
    $payment_status = ($payment_method === "Cash") ? "Pending" : "Success"; 

    // Check if the order already has a payment
    $checkPayment = "SELECT p.payment_status, o.status FROM payments p 
                     JOIN orders o ON p.order_id = o.id WHERE o.id = ?";
    $stmtCheck = $conn->prepare($checkPayment);
    $stmtCheck->bind_param("i", $order_id);
    $stmtCheck->execute();
    $stmtCheck->bind_result($existing_status, $order_status);
    $stmtCheck->fetch();
    $stmtCheck->close();

    // If payment is already set and not pending, prevent modification
    if ($existing_status && $existing_status !== "Pending") {
        echo "Payment has already been recorded and cannot be changed.";
    } elseif ($order_status === "Completed") {
        echo "This order is completed, and payment status cannot be modified.";
    } else {
        // Insert into payments table
        $sql = "INSERT INTO payments (order_id, payment_method, payment_status, transaction_id) 
                VALUES (?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isss", $order_id, $payment_method, $payment_status, $transaction_id);

        if ($stmt->execute()) {
            $payment_id = $stmt->insert_id; 

            // Update orders table with payment_id
            $updateOrder = "UPDATE orders SET payment_id = ? WHERE id = ?";
            $stmt2 = $conn->prepare($updateOrder);
            $stmt2->bind_param("ii", $payment_id, $order_id);

            if ($stmt2->execute()) {
                echo "Payment recorded successfully!";
            } else {
                echo "Error updating order: " . $conn->error;
            }

            $stmt2->close();
        } else {
            echo "Error inserting payment: " . $conn->error;
        }

        $stmt->close();
    }

    $conn->close();
}
?>
