<?php
session_start();
$host = "localhost";
$user = "root";
$password = "";
$dbname = "food";

// Enable error reporting
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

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
$address = isset($_SESSION['address']) ? $_SESSION['address'] : '';

// Fetch user data if session variables are empty
if (empty($name) || empty($email) || empty($phone) || empty($address)) {
    $result = $conn->query("SELECT name, email, phone, address FROM users WHERE id = '$user_id'");
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $_SESSION['name'] = $row['name'];
        $_SESSION['email'] = $row['email'];
        $_SESSION['phone'] = $row['phone'];
        $_SESSION['address'] = $row['address'];
        $name = $row['name'];
        $email = $row['email'];
        $phone = $row['phone'];
        $address = $row['address'];
    } else {
        die("User not found.");
    }
}

// Initialize cart if not set
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
} 

// Calculate total quantity
$quantity = 0;
foreach ($_SESSION['cart'] as $item) {
    $quantity += $item['quantity'];
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
        $errorMessage = "Your cart is empty!";
    } else {
        $cart = $_SESSION['cart'];
        $totalAmount = 0;
        $items = [];

        // Check stock availability
        $outOfStockItems = [];
        $menuItemIds = [];

        foreach ($cart as $item) {
            $nameQuery = $conn->prepare("SELECT id, quantity FROM menu_items WHERE name = ?");
            $nameQuery->bind_param("s", $item['name']);
            $nameQuery->execute();
            $nameResult = $nameQuery->get_result();

            if ($nameResult->num_rows > 0) {
                $menuItem = $nameResult->fetch_assoc();
                $menuItemIds[] = [
                    'id' => $menuItem['id'],
                    'quantity' => $item['quantity']
                ];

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
            // Process order
            foreach ($cart as $item) {
                $items[] = $item['name'] . " x " . $item['quantity'];
                $totalAmount += $item['price'] * $item['quantity'];
            }

            $paymentMethod = isset($_POST['payment_method']) ? htmlspecialchars($_POST['payment_method']) : '';
            $address = isset($_POST['address']) ? trim(htmlspecialchars($_POST['address'])) : '';
            
            // Validate address
            if (empty($address)) {
                $errorMessage = "Please enter a delivery address";
            } else {
                $status = ($paymentMethod === 'khalti') ? 'Pending Payment' : 'Pending';
                $menu_item = '';
                
                foreach ($cart as $item) {
                    $menu_item .= $item['name'] . " x " . $item['quantity'] . ", ";
                }
                $menu_item = rtrim($menu_item, ", ");

                // In the Khalti payment section (around line 150)
if ($paymentMethod === 'khalti') {
    // Store all order details in session
    $_SESSION['khalti_order'] = [
        'amount' => $totalAmount,
        'address' => $address,
        'items' => $menu_item,
        'quantity' => $quantity,
        'payment_method' => 'khalti'
    ];
    ?>
    <form id="paymentForm" method="POST" action="payment_request.php">
        <input type="hidden" name="amount" value="<?php echo $totalAmount; ?>">
        <input type="hidden" name="address" value="<?php echo htmlspecialchars($address); ?>">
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
                        // Insert order with address
                        $stmt = $conn->prepare("INSERT INTO orders (user_id, name, email, total_price, payment_method, status, quantity, menu_item, address) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                        if (!$stmt) {
                            throw new Exception("Prepare failed: " . $conn->error);
                        }
                        
                        $bind = $stmt->bind_param("issdssiss", $user_id, $name, $email, $totalAmount, $paymentMethod, $status, $quantity, $menu_item, $address);
                        if (!$bind) {
                            throw new Exception("Bind failed: " . $stmt->error);
                        }
                        
                        if (!$stmt->execute()) {
                            throw new Exception("Execute failed: " . $stmt->error);
                        }

                        $order_id = $conn->insert_id;

                        // Update stock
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

                        if (!$payment_stmt->execute()) {
                            throw new Exception("Failed to record payment details");
                        }

                        // Commit transaction
                        $conn->commit();

                        // Send confirmation email
                        require 'sendmail.php';
                        $subject = "Order Confirmation - Kimchikart";
                        $body = "
                            <h2>Dear $name,</h2>
                            <p>Thank you for placing an order with our canteen.</p>
                            <p><strong>Order Details:</strong></p>
                            <p><strong>Order ID:</strong> $order_id</p>
                            <p><strong>Items:</strong> $menu_item</p>
                            <p><strong>Total Price:</strong> Rs $totalAmount</p>
                            <p><strong>Payment Method:</strong> $paymentMethod</p>
                            <p><strong>Status:</strong> $status</p>
                            <p><strong>Delivery Address:</strong> $address</p>
                            <p>We will notify you when your order status is updated.</p>
                            <p>Thank you!</p>
                            <p><strong>Kimchikart Team</strong></p>
                        ";

                        sendMail($email, $subject, $body);

                        $_SESSION['cart'] = [];
                        header("Location: my_acc.php");
                        exit();
                    } catch (Exception $e) {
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

// Calculate total amount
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
    <title>Checkout - KIMCHIKART</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --primary-color: #ff6f00;
            --primary-hover: #e65c00;
            --secondary-color: #4a4a4a;
            --light-gray: #f8f9fa;
            --border-color: #e1e1e1;
            --text-color: #333;
            --text-light: #6c757d;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }
        
        body {
            background-color: #f5f5f5;
            color: var(--text-color);
        }
        
        .checkout-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px 15px;
            display: grid;
            grid-template-columns: 1fr;
            gap: 30px;
        }
        
        @media (min-width: 992px) {
            .checkout-container {
                grid-template-columns: 1.5fr 1fr;
            }
        }
        
        .checkout-header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--border-color);
        }
        
        .checkout-header h1 {
            font-size: 28px;
            font-weight: 600;
            color: var(--secondary-color);
            margin-bottom: 10px;
        }
        
        .checkout-progress {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
        }
        
        .progress-step {
            flex: 1;
            text-align: center;
            position: relative;
            padding-bottom: 15px;
        }
        
        .progress-step.active .step-number {
            background-color: var(--primary-color);
            color: white;
        }
        
        .progress-step.completed .step-number {
            background-color: #28a745;
            color: white;
        }
        
        .step-number {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background-color: var(--light-gray);
            color: var(--text-light);
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .step-title {
            font-size: 14px;
            color: var(--text-light);
        }
        
        .progress-step.active .step-title {
            color: var(--primary-color);
            font-weight: 500;
        }
        
        .progress-step.completed .step-title {
            color: #28a745;
        }
        
        .progress-step:not(:last-child):after {
            content: '';
            position: absolute;
            top: 15px;
            left: 50%;
            right: -50%;
            height: 2px;
            background-color: var(--border-color);
            z-index: -1;
        }
        
        .progress-step.completed:not(:last-child):after {
            background-color: #28a745;
        }
        
        .checkout-section {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            padding: 25px;
            margin-bottom: 20px;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--border-color);
        }
        
        .section-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--secondary-color);
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: 500;
            color: var(--secondary-color);
        }
        
        .form-control {
            width: 100%;
            padding: 10px 12px;
            font-size: 15px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            transition: border-color 0.2s;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 2px rgba(255, 111, 0, 0.1);
        }
        
        .payment-methods {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .payment-method {
            display: flex;
            align-items: center;
            padding: 15px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .payment-method:hover {
            border-color: var(--primary-color);
        }
        
        .payment-method.active {
            border-color: var(--primary-color);
            background-color: rgba(255, 111, 0, 0.05);
        }
        
        .payment-method input {
            margin-right: 15px;
        }
        
        .payment-icon {
            width: 40px;
            height: 25px;
            margin-right: 15px;
            object-fit: contain;
        }
        
        .payment-details {
            flex: 1;
        }
        
        .payment-title {
            font-weight: 500;
            margin-bottom: 3px;
        }
        
        .payment-description {
            font-size: 13px;
            color: var(--text-light);
        }
        
        .order-summary {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            padding: 25px;
        }
        
        .summary-title {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--border-color);
        }
        
        .cart-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--border-color);
        }
        
        .item-details {
            flex: 1;
        }
        
        .item-name {
            font-weight: 500;
            margin-bottom: 5px;
        }
        
        .item-quantity {
            font-size: 14px;
            color: var(--text-light);
        }
        
        .item-price {
            font-weight: 500;
        }
        
        .summary-total {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid var(--border-color);
            font-size: 18px;
            font-weight: 600;
        }
        
        .btn-primary {
            width: 100%;
            padding: 12px;
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.2s;
            margin-top: 20px;
        }
        
        .btn-primary:hover {
            background-color: var(--primary-hover);
        }
        
        .error-message {
            color: #dc3545;
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            padding: 10px 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        
        .success-message {
            color: #28a745;
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
            padding: 10px 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="checkout-container">
        <div class="checkout-main">
            <div class="checkout-header">
                <h1>Checkout</h1>
                <div class="checkout-progress">
                    <div class="progress-step completed">
                        <div class="step-number">1</div>
                        <div class="step-title">Cart</div>
                    </div>
                    <div class="progress-step active">
                        <div class="step-number">2</div>
                        <div class="step-title">Information</div>
                    </div>
                    <div class="progress-step">
                        <div class="step-number">3</div>
                        <div class="step-title">Payment</div>
                    </div>
                </div>
            </div>
            
            <?php if (isset($_SESSION['transaction_msg'])): ?>
                <div class="success-message"><?php echo $_SESSION['transaction_msg']; ?></div>
                <?php unset($_SESSION['transaction_msg']); ?>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['validate_msg'])): ?>
                <div class="error-message"><?php echo $_SESSION['validate_msg']; ?></div>
                <?php unset($_SESSION['validate_msg']); ?>
            <?php endif; ?>
            
            <?php if (isset($errorMessage)): ?>
                <div class="error-message"><?php echo $errorMessage; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="checkout.php">
                <div class="checkout-section">
                    <div class="section-header">
                        <h2 class="section-title">Contact Information</h2>
                    </div>
                    
                    <div class="form-group">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($email); ?>" readonly>
                    </div>
                </div>
                
                <div class="checkout-section">
                    <div class="section-header">
                        <h2 class="section-title">Delivery Information</h2>
                    </div>
                    
                    <div class="form-group">
                        <label for="customer_name" class="form-label">Full Name</label>
                        <input type="text" id="customer_name" name="customer_name" class="form-control" value="<?php echo htmlspecialchars($name); ?>" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label for="address" class="form-label">Delivery Address</label>
                        <textarea id="address" name="address" class="form-control" rows="3" required><?php echo htmlspecialchars($address); ?></textarea>
                    </div>
                </div>
                
                <div class="checkout-section">
                    <div class="section-header">
                        <h2 class="section-title">Payment Method</h2>
                    </div>
                    
                    <div class="payment-methods">
                        <label class="payment-method <?php echo (isset($_POST['payment_method'])) && $_POST['payment_method'] === 'khalti' ? 'active' : ''; ?>">
                            <input type="radio" name="payment_method" value="khalti" <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] === 'khalti') ? 'checked' : 'checked'; ?> required>
                            <img src="https://web.khalti.com/static/img/logo.png" alt="Khalti" class="payment-icon">
                            <div class="payment-details">
                                <div class="payment-title">Khalti</div>
                                <div class="payment-description">Pay securely with Khalti</div>
                            </div>
                        </label>
                        
                        <label class="payment-method <?php echo (isset($_POST['payment_method'])) && $_POST['payment_method'] === 'Cash' ? 'active' : ''; ?>">
                            <input type="radio" name="payment_method" value="Cash" <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] === 'Cash') ? 'checked' : ''; ?> required>
                            <img src="https://cdn-icons-png.flaticon.com/512/2703/2703544.png" alt="Cash" class="payment-icon">
                            <div class="payment-details">
                                <div class="payment-title">Cash on Delivery</div>
                                <div class="payment-description">Pay when you receive your order</div>
                            </div>
                        </label>
                    </div>
                </div>
                
                <button type="submit" class="btn-primary">Complete Order</button>
            </form>
        </div>
        
        <div class="order-summary">
            <h2 class="summary-title">Order Summary</h2>
            
            <?php if (!empty($_SESSION['cart'])): ?>
                <?php foreach ($_SESSION['cart'] as $item): ?>
                    <div class="cart-item">
                        <div class="item-details">
                            <div class="item-name"><?php echo htmlspecialchars($item['name']); ?></div>
                            <div class="item-quantity">Qty: <?php echo $item['quantity']; ?></div>
                        </div>
                        <div class="item-price">Rs <?php echo $item['price'] * $item['quantity']; ?></div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>Your cart is empty</p>
            <?php endif; ?>
            
            <div class="summary-total">
                <span>Total</span>
                <span>Rs <?php echo $totalAmount; ?></span>
            </div>
        </div>
    </div>
    
    <footer><?php include 'footer.php'; ?></footer>
    
    <script>
        // Highlight selected payment method
        document.querySelectorAll('.payment-method input').forEach(radio => {
            radio.addEventListener('change', function() {
                document.querySelectorAll('.payment-method').forEach(method => {
                    method.classList.remove('active');
                });
                
                if (this.checked) {
                    this.closest('.payment-method').classList.add('active');
                }
            });
        });
    </script>
</body>
</html>