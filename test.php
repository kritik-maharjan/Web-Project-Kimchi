<?php
session_start();
$host = "localhost";
$user = "root";
$password = "";
$dbname = "food ";

$conn = new mysqli($host, $user, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Ensure the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: sign.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$name = isset($_SESSION['name']) ? $_SESSION['name'] : '';
$email = isset($_SESSION['email']) ? $_SESSION['email'] : '';
$phone = isset($_SESSION['phone']) ? $_SESSION['phone'] : '';

if (empty($name) || empty($email) || empty($phone)) {
    $result = $conn->query("SELECT name, email, phone FROM users WHERE id = '$user_id'");
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $_SESSION['name'] = $row['name'];
        $_SESSION['email'] = $row['email'];
        $_SESSION['phone'] = $row['phone'];
        $name = $row['name'];
        $email = $row['email'];
        $phone = $row['phone'];
    } else {
        die("User not found.");
    }
}

if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
} 

$quantity = 0;
foreach ($_SESSION['cart'] as $item) {
    $quantity += $item['quantity'];
}

$day_of_week = date("Y-m-d");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
        $errorMessage = "Your cart is empty!";
    } else {
        $cart = $_SESSION['cart'];
        $totalAmount = 0;
        $items = [];
        
        // Check stock availability for all items
        $outOfStockItems = [];
        $menuItemIds = []; // Store menu item IDs for later update
        
        foreach ($cart as $item) {
            // First get the menu item details from database using name
            $nameQuery = $conn->prepare("SELECT id, quantity FROM menu_items WHERE name = ?");
            $nameQuery->bind_param("s", $item['name']);
            $nameQuery->execute();
            $nameResult = $nameQuery->get_result();
            
            if ($nameResult->num_rows > 0) {
                $menuItem = $nameResult->fetch_assoc();
                $menuItemId = $menuItem['id'];
                
                // Store the ID and quantity for later update
                $menuItemIds[] = [
                    'id' => $menuItemId,
                    'quantity' => $item['quantity']
                ];
                
                // Now check stock quantity
                if ($menuItem['quantity'] < $item['quantity']) {
                    $outOfStockItems[] = $item['name'] . " (Available: " . $menuItem['quantity'] . ")";
                }
            } else {
                $outOfStockItems[] = $item['name'] . " (Item not found)";
            }
            $nameQuery->close();
        }
        
        if (!empty($outOfStockItems)) {
            $errorMessage = "Some items in your cart are not available in the requested quantity:<br>";
            $errorMessage .= implode("<br>", $outOfStockItems);
        } else {
            // Process order since all items are available
            foreach ($cart as $item) {
                $items[] = $item['name'] . " x " . $item['quantity'];
                $totalAmount += $item['price'] * $item['quantity'];
            }

            $itemsList = implode(", ", $items);
            $paymentMethod = isset($_POST['payment_method']) ? htmlspecialchars($_POST['payment_method']) : '';
            $orderTime = isset($_POST['order_time']) ? $_POST['order_time'] : '';
            
            $status = ($paymentMethod === 'khalti') ? 'Pending Payment' : 'Pending';

            date_default_timezone_set("Asia/Kathmandu");
            $currentTimestamp = time();
            $orderTimestamp = strtotime($orderTime);

            if ($quantity > 25) {
                $selectedTime = strtotime($orderTime);
                $currentTime = time();
                $timeDifference = $selectedTime - $currentTime;

                if ($timeDifference < 3600) {
                    $errorMessage = "Your order will take approximately 1 hour to prepare. Please select a time frame of at least 1 hour.";
                }
            }

            // $startTime = strtotime("06:00");
            // $endTime = strtotime("16:00");
           
            // if ($orderTimestamp < $startTime || $orderTimestamp > $endTime) {
            //     $errorMessage = "Invalid order time! Please select a time between 06:00 AM and 04:00 PM.";
            // } elseif ($orderTimestamp - $currentTimestamp < 1200) {
            //     $errorMessage = "You must place your order at least 20 minutes before your selected time.";
            // } elseif ($orderTimestamp < $currentTimestamp) {
            //     $errorMessage = "Invalid order time. Please select a time that is not in the past.";
            // }

            if (!isset($errorMessage)) {
                $quantity = 0;
                $menu_item = '';
                foreach ($cart as $item) {
                    $quantity += $item['quantity'];
                    $menu_item .= $item['name'] . " x " . $item['quantity'] . ", ";
                }
                $menu_item = rtrim($menu_item, ", ");

                if ($paymentMethod === 'khalti') {
                    $_SESSION['selected_time'] = $orderTime;
                    ?>
                    <form id="paymentForm" method="POST" action="payment_request.php">
                        <input type="hidden" name="amount" value="<?php echo $totalAmount; ?>">
                        <input type="hidden" name="order_time" value="<?php echo $orderTime; ?>">
                        <input type="hidden" name="items" value="<?php echo htmlspecialchars($menu_item); ?>">
                        <input type="hidden" name="quantity" value="<?php echo $quantity; ?>">
                        <input type="hidden" name="payment_method" value="khalti">
                    </form>
                    <script>
                        document.getElementById("paymentForm").submit();
                    </script>
                    <?php
                    exit();
                } else {
                    // Start transaction
                    $conn->begin_transaction();
                    
                    try {
                        // Insert order
                        $stmt = $conn->prepare("INSERT INTO orders (user_id, name, email, total_price, payment_method, status, time_of_day, quantity, menu_item) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                        $stmt->bind_param("issdsssis", $user_id, $name, $email, $totalAmount, $paymentMethod, $status, $orderTime, $quantity, $menu_item);
                
                        if ($stmt->execute()) {
                            $order_id = $conn->insert_id;
                            
                            // Update stock quantities for all items
                            foreach ($menuItemIds as $menuItem) {
                                $updateStock = $conn->prepare("UPDATE menu_items SET quantity = quantity - ? WHERE id = ?");
                                $updateStock->bind_param("ii", $menuItem['quantity'], $menuItem['id']);
                                if (!$updateStock->execute()) {
                                    throw new Exception("Failed to update stock for item ID: " . $menuItem['id']);
                                }
                                $updateStock->close();
                            }
                            
                            // Insert payment record
                            $payment_stmt = $conn->prepare("INSERT INTO payments (order_id, payment_method, payment_status, phone) VALUES (?, ?, ?, ?)");
                            $payment_status = 'Pending';
                            $payment_stmt->bind_param("isss", $order_id, $paymentMethod, $payment_status, $phone);
                            
                            if ($payment_stmt->execute()) {
                                // Commit transaction if all queries succeeded
                                $conn->commit();
                                
                                // Send confirmation email
                                require 'sendmail.php';
                                $subject = "Order Confirmation - Canteen";
                                $body = "
                                    <h2>Dear $name,</h2>
                                    <p>Thank you for placing an order with our canteen.</p>
                                    <p><strong>Order Details:</strong></p>
                                    <p><strong>Order ID:</strong> $order_id</p>
                                    <p><strong>Items:</strong> $menu_item</p>
                                    <p><strong>Total Price:</strong> Rs $totalAmount</p>
                                    <p><strong>Payment Method:</strong> $paymentMethod</p>
                                    <p><strong>Status:</strong> $status</p>
                                    <p><strong>Scheduled Time:</strong> $orderTime</p>
                                    <p>We will notify you when your order status is updated.</p>
                                    <p>Thank you!</p>
                                    <p><strong>Canteen Team</strong></p>
                                ";
                            
                                sendMail($email, $subject, $body);
                            
                                $_SESSION['cart'] = [];
                                header("Location: my_acc.php");
                                exit();
                            } else {
                                throw new Exception("Failed to record payment details");
                            }
                        } else {
                            throw new Exception("Failed to place the order");
                        }
                    } catch (Exception $e) {
                        // Rollback transaction if any query fails
                        $conn->rollback();
                        $errorMessage = $e->getMessage() . ". Please try again.";
                    }
                    
                    if (isset($stmt)) $stmt->close();
                    if (isset($payment_stmt)) $payment_stmt->close();
                }
            }
        }
    }
}

$totalAmount = 0;
if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $totalAmount += $item['price'] * $item['quantity'];
    }
}
include 'header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }

        body {
            background-color: #f5f5f5;
            justify-content: center;
        }

        h1 {
            text-align: center;
            font-weight: 600;
            margin-bottom: 20px;
            color: #333;
        }

        .order-summary { 
            margin: 50px auto;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            background: #f9f9f9;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .order-summary p {
            font-size: 16px;
            color: #555;
        }

        .total {
            font-weight: bold;
            font-size: 18px;
            color: #333;
            text-align: right;
            margin-top: 10px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .form-group label {
            font-weight: 600;
            margin-bottom: 5px;
            color: #444;
        }

        .form-group input, 
        .form-group select {
            width: 100%;
            padding: 8px;
            font-size: 14px;
            border: 1px solid #ddd;
            border-radius: 6px;
            transition: 0.3s;
        }

        .form-group input:focus, 
        .form-group select:focus {
            border-color: #ff6f00;
            outline: none;
            box-shadow: 0 0 3px rgba(255, 111, 0, 0.3);
        }

        .confirm-btn {
            background-color: #f1c40f;
            color: white;
            border: none;
            padding: 10px 20px;
            font-size: 1rem;
            border-radius: 4px;
            cursor: pointer;
            margin-top: 10px;
        }

        .confirm-btn:hover {
            background-color: #d4a017;
        }

        .form-group input[readonly] {
            background-color: #eee;
        }

        .place-order-btn {
            width: 100%;
            padding: 12px;
            background: #ff6f00;
            color: white;
            font-size: 18px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            transition: 0.3s;
        }

        .place-order-btn:hover {
            background: #e65c00;
        }

        .out-of-stock {
            color: #e74c3c;
            font-weight: bold;
        }

        .low-stock {
            color: #f39c12;
            font-weight: bold;
        }

        @media (max-width: 768px) {
            .container {
                margin: 30px 15px;
                padding: 15px;
            }
        }
    </style>
</head>
<body>
    <?php
        if (isset($_SESSION['transaction_msg'])) {
            echo $_SESSION['transaction_msg'];
            unset($_SESSION['transaction_msg']);
        }

        if (isset($_SESSION['validate_msg'])) {
            echo $_SESSION['validate_msg'];
            unset($_SESSION['validate_msg']);
        }
    ?>

    <div class="order-summary">
        <h2>Order Summary</h2>
        <?php if (!empty($_SESSION['cart'])): ?>
            <?php foreach ($_SESSION['cart'] as $item): ?>
                <p><?php echo htmlspecialchars($item['name']); ?> x <?php echo $item['quantity']; ?> - Rs <?php echo $item['price'] * $item['quantity']; ?></p>
            <?php endforeach; ?>
        <?php else: ?>
            <p>Your cart is empty!</p>
        <?php endif; ?>
        <div class="total">Total: Rs <?php echo $totalAmount; ?></div>
    </div>

    <form method="POST" action="test.php">
        <div class="form-group">
            <label for="customer_name">Full Name</label>
            <input type="text" id="customer_name" name="customer_name" value="<?php echo htmlspecialchars($name); ?>" readonly>
        </div>

        <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" readonly>
        </div>

        <div class="form-group">
            <label for="day_of_week">Day</label>
            <input type="date" id="day_of_week" name="day_of_week" value="<?php echo $day_of_week; ?>" readonly>
        </div>

        <div class="form-group">
            <label for="order_time">Time of Day</label>
            <input type="time" id="order_time" name="order_time"  required>
        </div>

        <div class="form-group">
            <label for="payment_method">Payment Method</label>
            <select name="payment_method" required>
                <option value="khalti">khalti</option>
                <option value="Cash">Cash</option>
            </select>
        </div>
    
        <div class="form-group">
            <button type="submit" class="place-order-btn">Place Order</button>
        </div>
    </form>

    <div class="message">
    <?php if (isset($successMessage)): ?>
        <p class="success"><?php echo $successMessage; ?></p>
    <?php elseif (isset($errorMessage)): ?>
        <p class="error"><?php echo $errorMessage; ?></p>
    <?php endif; ?>
    </div>
    
    <footer><?php include 'footer.php'; ?></footer>
</body>
</html>