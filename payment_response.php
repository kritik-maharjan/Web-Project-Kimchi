<?php
session_start();
include 'dbCon.php'; 
require 'sendmail.php'; // Include your mail function

// Retrieve the Khalti payment token from GET
$pidx = $_GET['pidx'] ?? null;

if ($pidx) {
    // Initialize cURL for Khalti payment lookup
    $curl = curl_init();
    curl_setopt_array($curl, array(
        CURLOPT_URL => 'https://a.khalti.com/api/v2/epayment/lookup/',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => array(
            'Authorization: key live_secret_key_68791341fdd94846a146f0457ff7b455', 
            'Content-Type: application/json',
        ),
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => json_encode(['pidx' => $pidx]),
    ));
    
    $response = curl_exec($curl);
    curl_close($curl);
    
    if ($response) {
        $responseArray = json_decode($response, true);
        $lookupStatus = $responseArray['status'] ?? 'Failed';
        
        if ($lookupStatus === 'Completed') {
            // Extract payment details from Khalti response
              $address = $_SESSION['khalti_order']['address'] ?? '';
    
    if (empty($address)) {
        $_SESSION['transaction_msg'] = '<script>
            Swal.fire({ icon: "error", title: "Delivery address missing", timer: 1500 });
        </script>';
        header("Location: checkout.php");
        exit();
    }
            $txn_id = $responseArray['transaction_id'] ?? null;
            $amountFromKhalti = ($responseArray['total_amount'] ?? 0) / 100; // Convert from paisa to rupees
            $user_id = $_SESSION['user_id'] ?? null;
            $cart_items = $_SESSION['cart'] ?? [];
            
            if (!$txn_id || !$user_id || empty($cart_items)) {
                $_SESSION['transaction_msg'] = '<script>
                    Swal.fire({ icon: "error", title: "Transaction failed. Missing required data.", timer: 1500 });
                </script>';
                header("Location: checkout.php");
                exit();
            }
            
            // Prepare order details from the cart
            $totalPrice = 0;
            $totalQuantity = 0;
            $menu_item = []; // Store formatted items like "1 x Momo"
            $menuItemIds = []; // Store menu item IDs and quantities for stock update

            foreach ($cart_items as $item) {
                $totalPrice += $item['price'] * $item['quantity'];
                $totalQuantity += $item['quantity'];
                $menu_item[] = $item['quantity'] . " x " . $item['name'];
                
                // Get menu item ID from database
                $nameQuery = $conn->prepare("SELECT id FROM menu_items WHERE name = ?");
                $nameQuery->bind_param("s", $item['name']);
                $nameQuery->execute();
                $nameResult = $nameQuery->get_result();
                
                if ($nameResult->num_rows > 0) {
                    $menuItem = $nameResult->fetch_assoc();
                    $menuItemIds[] = [
                        'id' => $menuItem['id'],
                        'quantity' => $item['quantity']
                    ];
                }
                $nameQuery->close();
            }
            
            $menu_item_str = implode(", ", $menu_item); 
            
            if ($totalPrice <= 0) {
                $totalPrice = $amountFromKhalti;
            }
            
            
            
            // User details
            $name = $_SESSION['name'] ?? 'Guest';
            $email = $_SESSION['email'] ?? 'unknown@example.com';
            $phone = $_SESSION['phone'] ?? "9800000000"; // Retrieve phone number
            $paymentMethod = 'Khalti';
            $payment_status = 'Success';
            $orderStatus = 'Accepted'; // Default status, to be modified by admin later
            
            // Begin a database transaction
            $conn->begin_transaction();
            try {
                // Insert the order into the orders table
               $stmt = $conn->prepare("INSERT INTO orders (user_id, name, email, total_price, payment_method, status, address, quantity, menu_item) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("issdsssis", $user_id, $name, $email, $totalPrice, $paymentMethod, $orderStatus, $address, $totalQuantity, $menu_item_str);
                
                if (!$stmt->execute()) {
                    throw new Exception("Order insertion failed: " . $stmt->error);
                }
                $order_id = $conn->insert_id;
                
                // Insert payment details into the payments table
                $stmt = $conn->prepare("INSERT INTO payments (order_id, payment_method, payment_status, transaction_id, phone) 
                VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("issss", $order_id, $paymentMethod, $payment_status, $txn_id, $phone);
                
                if (!$stmt->execute()) {
                    throw new Exception("Payment insertion failed: " . $stmt->error);
                }
                
                // Update stock quantities for all items
                foreach ($menuItemIds as $menuItem) {
                    $updateStock = $conn->prepare("UPDATE menu_items SET quantity = quantity - ? WHERE id = ?");
                    $updateStock->bind_param("ii", $menuItem['quantity'], $menuItem['id']);
                    if (!$updateStock->execute()) {
                        throw new Exception("Failed to update stock for item ID: " . $menuItem['id']);
                    }
                    $updateStock->close();
                }
                
                $conn->commit();
                unset($_SESSION['cart']); // Clear the cart
                unset($_SESSION['selected_time']); // Clear selected time
                
                // Send email notification to user
                $subject = "Order Confirmation - Canteen";
                $body = "
                    <h2>Dear $name,</h2>
                    <p>Thank you for placing an order with our canteen.</p>
                    <p><strong>Order Details:</strong></p>
                    <p><strong>Order ID:</strong> $order_id</p>
                    <p><strong>Items:</strong> " . implode(", ", $menu_item) . "</p>
                    <p><strong>Total Price:</strong> Rs $totalPrice</p>
                    <p><strong>Payment Method:</strong> $paymentMethod</p>
                    <p><strong>Status:</strong> $orderStatus</p>
                    <p><strong>Address:</strong> $address</p>
                    <p>We will notify you when your order status is updated.</p>
                    <p>Thank you!</p>
                    <p><strong>Canteen Team</strong></p>
                ";
            
                sendMail($email, $subject, $body);
            
                $_SESSION['transaction_msg'] = '<script>
                    Swal.fire({ icon: "success", title: "Transaction successful.", timer: 1500 });
                </script>';
                header("Location: my_acc.php");
                exit();
                
            } catch (Exception $e) {
                $conn->rollback();
                $_SESSION['transaction_msg'] = '<script>
                    Swal.fire({ icon: "error", title: "Transaction failed.", text: "Database error: ' . addslashes($e->getMessage()) . '", timer: 1500 });
                </script>';
                header("Location: checkout.php");
                exit();
            }
        } else {
            $_SESSION['transaction_msg'] = '<script>
                Swal.fire({ icon: "error", title: "Transaction failed.", timer: 1500 });
            </script>';
            header("Location: checkout.php");
            exit();
        }
    }
}
?>