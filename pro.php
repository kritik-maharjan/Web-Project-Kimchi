<?php
session_start();

// Database connection
$host = "localhost";
$user = "root";
$password = "";
$dbname = "food";

$conn = new mysqli($host, $user, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    die("User is not logged in. <a href='sign.php'>Login here</a>");
}

$user_id = $_SESSION['user_id'];
$name = $_SESSION['name'] ?? '';
$email = $_SESSION['email'] ?? '';

// Fetch user details if not in session
if (empty($name) || empty($email)) {
    $stmt = $conn->prepare("SELECT name, email FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $_SESSION['name'] = $row['name'];
        $_SESSION['email'] = $row['email'];
        $name = $row['name'];
        $email = $row['email'];
    } else {
        die("User not found.");
    }
}

// Process order on form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
        $errorMessage = "Your cart is empty!";
    } else {
        $cart = $_SESSION['cart'];
        $totalAmount = 0;
        $items = [];

        // Calculate total amount and prepare items list
        foreach ($cart as $item) {
            $items[] = $item['name'] . " x " . $item['quantity'];
            $totalAmount += $item['price'] * $item['quantity'];
        }

        $itemsList = implode(", ", $items);
        $paymentMethod = htmlspecialchars($_POST['payment_method']);
        $orderTime = $_POST['order_time'];
        $status = ($paymentMethod === 'Khalti') ? 'Pending Payment' : 'Pending';

        // Time validation
        date_default_timezone_set("Asia/Kathmandu");
        $currentTimestamp = time();
        $orderTimestamp = strtotime($orderTime);

        $startTime = strtotime("08:00");
        $endTime = strtotime("16:00");

        if ($orderTimestamp < $startTime || $orderTimestamp > $endTime) {
            die("Invalid order time! Please select a time between 08:00 AM and 04:00 PM.");
        }

        if ($orderTimestamp - $currentTimestamp < 1200) {
            die("You must place your order at least 20 minutes before your selected time.");
        }

        if ($orderTimestamp < $currentTimestamp) {
            die("Invalid order time. Please select a time that is not in the past.");
        }

        // Prepare order data
        $quantity = 0;
        $menu_item = '';
        foreach ($cart as $item) {
            $quantity += $item['quantity'];
            $menu_item .= $item['name'] . ", ";
        }
        $menu_item = rtrim($menu_item, ", ");

        // Insert order into database
        $stmt = $conn->prepare("INSERT INTO orders (user_id, name, email, total_price, payment_method, status, time_of_day, quantity, menu_item) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issdsssis", $user_id, $name, $email, $totalAmount, $paymentMethod, $status, $orderTime, $quantity, $menu_item);

        if ($stmt->execute()) {
            if ($paymentMethod === 'Khalti') {
                $order_id = $conn->insert_id;
                header("Location: khalti_payment.php?order_id=$order_id&amount=$totalAmount");
                exit();
            } else {
                $_SESSION['cart'] = [];
                $successMessage = "Order placed successfully!";
            }
        } else {
            $errorMessage = "Failed to place the order. Please try again.";
        }
        $stmt->close();
    }
}

// Calculate total amount for display
$totalAmount = 0;
if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $totalAmount += $item['price'] * $item['quantity'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout</title>
    <link href="https://fonts.googleapis.com/css2?family=Zilla+Slab&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Zilla Slab', serif;
            margin: 0;
            padding: 0;
            background-color: #f9f9f9;
        }

        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            box-sizing: border-box;
        }

        h1, h2 {
            text-align: center;
            margin-bottom: 30px;
            color: #333;
        }

        .cart-items {
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .cart-items p {
            margin: 10px 0;
            font-size: 16px;
            color: #555;
        }

        .total {
            font-weight: bold;
            margin: 20px 0;
            text-align: right;
            font-size: 20px;
            color: #333;
            background: #fff;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .form-group {
            margin-bottom: 20px;
            width: 100%;
            display: block;
        }

        .form-group label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
            color: #333;
        }

        .form-group input, 
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 16px;
            box-sizing: border-box;
        }

        .form-group button {
            background-color: #4CAF50;
            color: white;
            padding: 15px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 18px;
            width: 100%;
            transition: background 0.3s;
        }

        .form-group button:hover {
            background-color: #45a049;
        }

        .message {
            text-align: center;
            margin-top: 20px;
            font-size: 16px;
        }

        .error {
            color: #ff4444;
        }

        .success {
            color: #4CAF50;
        }

        @media (max-width: 768px) {
            .container {
                padding: 15px;
            }

            .cart-items, .total {
                padding: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Order Summary</h1>
        <div class="cart-items">
            <?php if (!empty($_SESSION['cart'])): ?>
                <?php foreach ($_SESSION['cart'] as $item): ?>
                    <p><?php echo htmlspecialchars($item['name']); ?> x <?php echo $item['quantity']; ?> - Rs <?php echo $item['price'] * $item['quantity']; ?></p>
                <?php endforeach; ?>
            <?php else: ?>
                <p>Your cart is empty!</p>
            <?php endif; ?>
        </div>
        <div class="total">
            Total: Rs <?php echo $totalAmount; ?>
        </div>
        <form method="POST" action="checkout_process.php">
            <div class="form-group">
                <label for="customer_name">Full Name</label>
                <input type="text" id="customer_name" name="customer_name" value="<?php echo htmlspecialchars($name); ?>" readonly>
            </div>
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" readonly>
            </div>
            <div class="form-group">
                <label for="order_time">Time of Day</label>
                <input type="time" id="order_time" name="order_time" min="08:00" max="16:00" required>
            </div>
            <div class="form-group">
                <label for="payment_method">Payment Method</label>
                <select name="payment_method" required>
                    <option value="Khalti">Khalti</option>
                    <option value="Cash">Cash</option>
                </select>
            </div>
            <div class="form-group">
                <button type="submit">Place Order</button>
            </div>
        </form>
        <div class="message">
            <?php if (isset($successMessage)): ?>
                <p class="success"><?php echo $successMessage; ?></p>
            <?php elseif (isset($errorMessage)): ?>
                <p class="error"><?php echo $errorMessage; ?></p>
            <?php endif; ?>
        </div>
    </div>
    <footer><?php include 'footer.php'; ?></footer>
</body>
</html>