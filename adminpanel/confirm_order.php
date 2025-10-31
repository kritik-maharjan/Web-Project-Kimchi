<?php
session_start();
$host = "localhost";
$user = "root";
$password = "";
$dbname = "food";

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
    $_SESSION['cart'] = []; // Ensure it is an array
}

$quantity = 0; // Initialize quantity
foreach ($_SESSION['cart'] as $item) {
    $quantity += $item['quantity'];
}

foreach ($_SESSION['cart'] as $item) {
    // Check if 'id' and 'quantity' exist in the cart item
    if (isset($item['id']) && isset($item['quantity'])) {
        $menuItemId = $item['id']; 
        $orderedQuantity = $item['quantity'];

        $updateStmt = $conn->prepare("UPDATE menu_items SET quantity = quantity - ? WHERE id = ?");
        
        if ($updateStmt === false) {
            $errorMessage = "Failed to prepare the query. Please try again.";
        } else {
            $updateStmt->bind_param("ii", $orderedQuantity, $menuItemId);

            if ($updateStmt->execute()) {
                // Success
            } else {
                $errorMessage = "Failed to update the quantity for item ID: $menuItemId. Please try again.";
            }

            $updateStmt->close();
        }
    }
}

$day_of_week = date("Y-m-d");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
        $errorMessage = "Your cart is empty!";
    } else {
        $cart = $_SESSION['cart'];
        $totalAmount = 0;
        $items = [];

        // Check if any item has a quantity greater than 25
        $quantityExceedsLimit = false;
        foreach ($cart as $item) {
            if ($item['quantity'] > 25) {
                $quantityExceedsLimit = true;
                break;
            }
        }

        // Format each item in the cart as "item_name x quantity"
        foreach ($cart as $item) {
            $items[] = $item['name'] . " x " . $item['quantity'];
            $totalAmount += $item['price'] * $item['quantity'];
        }

        $itemsList = implode(", ", $items); // Comma-separated string of items
        $paymentMethod = htmlspecialchars($_POST['payment_method']);
        $orderTime = $_POST['order_time'];
        $status = ($paymentMethod === 'khalti') ? 'Pending Payment' : 'Pending';

        // Validate order time
        date_default_timezone_set("Asia/Kathmandu");
        $currentTimestamp = time();
        $orderTimestamp = strtotime($orderTime);

        $startTime = strtotime("08:00");
        $endTime = strtotime("16:00");

        if ($orderTimestamp < $startTime || $orderTimestamp > $endTime) {
            $errorMessage = "Invalid order time! Please select a time between 08:00 AM and 04:00 PM.";
        } elseif ($orderTimestamp - $currentTimestamp < 1200) {
            $errorMessage = "You must place your order at least 20 minutes before your selected time.";
        } elseif ($orderTimestamp < $currentTimestamp) {
            $errorMessage = "Invalid order time. Please select a time that is not in the past.";
        }

        if (!isset($errorMessage)) {
            // If quantity exceeds limit, adjust the order time by adding 1 hour
            if ($quantityExceedsLimit) {
                $orderTime = date("H:i", strtotime($orderTime . ' +1 hour'));
            }

            // Continue with order processing.
            $quantity = 0;
            $menu_item = ''; // Initialize the menu_item string
            foreach ($cart as $item) {
                $quantity += $item['quantity'];
                $menu_item .= $item['name'] . " x " . $item['quantity'] . ", "; // Format the item details
            }
            $menu_item = rtrim($menu_item, ", "); // Remove trailing comma

            if ($paymentMethod === 'khalti') {
                $_SESSION['selected_time'] = $orderTime; // Store order time in session
                
                // Redirect to payment page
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
                // Insert order for cash payment
                $stmt = $conn->prepare("INSERT INTO orders (user_id, name, email, total_price, payment_method, status, time_of_day, quantity, menu_item) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("issdsssis", $user_id, $name, $email, $totalAmount, $paymentMethod, $status, $orderTime, $quantity, $menu_item);
        
                // Include the sendMail function
                require 'sendmail.php';

                if ($stmt->execute()) {
                    $order_id = $conn->insert_id;
                
                    // Prepare the order confirmation email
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
                
                    $payment_stmt = $conn->prepare("INSERT INTO payments (order_id, payment_method, payment_status, phone) VALUES (?, ?, ?, ?)");
                    $payment_status = 'Pending';
                    $payment_stmt->bind_param("isss", $order_id, $paymentMethod, $payment_status, $phone);

                    if ($payment_stmt->execute()) {
                        $_SESSION['cart'] = []; // Clear the cart after successful order
                        header("Location: my_acc.php");
                        exit();
                    } else {
                        $errorMessage = "Failed to record payment details. Please try again.";
                    }
                } else {
                    $errorMessage = "Failed to place the order. Please try again.";
                }
                
                $stmt->close();
                $payment_stmt->close();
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
            padding: 8px;  /* Reduced padding */
            font-size: 14px;  /* Smaller font */
            border: 1px solid #ddd;
            border-radius: 6px;  /* Slightly smaller rounded corners */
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

    <form method="POST" action="checkout.php">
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
            <input type="time" id="order_time" name="order_time" min="08:00" max="16:00" required>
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
    <script>// Assuming `menu_item` is an array with items like "Momo x 1"
menu_item.forEach(function(item) {
    var listItem = document.createElement('li');
    listItem.textContent = item; // This will display "Momo x 1"
    document.getElementById('orderList').appendChild(listItem);
});
</script>
    <footer><?php include 'footer.php'; ?></footer>
</body>
</html>