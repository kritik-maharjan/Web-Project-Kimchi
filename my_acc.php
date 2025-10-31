[file content begin]
<?php 
session_start();
require 'sendmail.php';
include 'dbCon.php';

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Ensure the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: sign.php");
    exit();
}
$user_id = $_SESSION['user_id'];

// Check for order success message
$orderSuccess = false;
if (isset($_SESSION['order_success'])) {
    $orderSuccess = true;
    unset($_SESSION['order_success']);
}

// Handle form submission for updating profile
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = $_POST['name'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $address = $_POST['address'] ?? '';
    
    // Validate inputs
    if (!empty($name) && !empty($phone)) {
        $update_query = "UPDATE users SET name = ?, phone = ?, address = ? WHERE id = ?";
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param("sssi", $name, $phone, $address, $user_id);
        
        if ($stmt->execute()) {
            $_SESSION['profile_updated'] = true;
            // Update session variables
            $_SESSION['name'] = $name;
            $_SESSION['phone'] = $phone;
            $_SESSION['address'] = $address;
            
            // Refresh the page to show updated data
            header("Location: my_acc.php");
            exit();
        } else {
            $error = "Failed to update profile. Please try again.";
        }
        $stmt->close();
    } else {
        $error = "Name and phone are required fields.";
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validate inputs
    if (empty($current_password) ){
        $password_error = "Current password is required.";
    } elseif (empty($new_password)) {
        $password_error = "New password is required.";
    } elseif (strlen($new_password) < 6) {
        $password_error = "New password must be at least 6 characters long.";
    } elseif ($new_password !== $confirm_password) {
        $password_error = "New passwords do not match.";
    } else {
        // Verify current password
        $query = "SELECT password FROM users WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user_data = $result->fetch_assoc();
        
        if (password_verify($current_password, $user_data['password'])) {
            // Hash new password and update
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $update_query = "UPDATE users SET password = ? WHERE id = ?";
            $stmt = $conn->prepare($update_query);
            $stmt->bind_param("si", $hashed_password, $user_id);
            
            if ($stmt->execute()) {
                $_SESSION['password_updated'] = true;
                // Refresh the page to show success message
                header("Location: my_acc.php");
                exit();
            } else {
                $password_error = "Failed to update password. Please try again.";
            }
        } else {
            $password_error = "Current password is incorrect.";
        }
        $stmt->close();
    }
}

// Fetch user details
$query = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    die("Error: User not found or query failed.");
}

// Get user's first and last name if available
$fullName = $user['name'];
$nameParts = explode(' ', $fullName);
$firstName = $nameParts[0] ?? '';
$lastName = (count($nameParts) > 1 ? $nameParts[count($nameParts) - 1] : '');

// Fetch user orders with payment and status details
$order_query = "
    SELECT 
        orders.*, 
        payments.payment_status,
        payments.transaction_id,
        payments.created_at as payment_date
    FROM orders 
    LEFT JOIN payments ON orders.id = payments.order_id
    WHERE orders.user_id = ? 
    ORDER BY orders.created_at DESC
";
$stmt = $conn->prepare($order_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$orders = $stmt->get_result();

// Calculate order statistics
$totalOrders = 0;
$completedOrders = 0;
$totalSpent = 0;

if ($orders->num_rows > 0) {
    $totalOrders = $orders->num_rows;
    
    // Reset pointer to iterate again
    $orders->data_seek(0);
    
    while ($order = $orders->fetch_assoc()) {
        if ($order['status'] === 'Completed') {
            $completedOrders++;
        }
        $totalSpent += $order['total_price'];
    }
    
    // Reset pointer once more for later use
    $orders->data_seek(0);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Account - KIMCHIKART</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #ff6f00;
            --primary-hover: #e65c00;
            --secondary-color: #4a4a4a;
            --light-gray: #f8f9fa;
            --border-color: #e1e1e1;
            --text-color: #333;
            --text-light: #6c757d;
            --card-shadow: 0 4px 6px rgba(0, 0, 0, 0.04);
        }
        
        body {
            font-family: 'Inter', sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f5f5f7;
            color: var(--text-color);
            line-height: 1.6;
        }
        
        .account-container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 15px;
        }
        
        .profile-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: var(--card-shadow);
        }
        
        .profile-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, #ff6f00, #ff9d00);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            font-weight: bold;
        }
        
        .profile-info h2 {
            margin: 0 0 5px 0;
            font-size: 24px;
            font-weight: 600;
        }
        
        .profile-info p {
            margin: 5px 0;
            color: var(--text-light);
        }
        
        .account-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
        }
        
        @media (max-width: 992px) {
            .account-content {
                grid-template-columns: 1fr;
            }
        }
        
        .section-card {
            background-color: white;
            border-radius: 12px;
            box-shadow: var(--card-shadow);
            padding: 25px;
            margin-bottom: 25px;
        }
        
        .section-title {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 20px;
            color: var(--secondary-color);
            display: flex;
            align-items: center;
            gap: 10px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--border-color);
        }
        
        .section-title i {
            color: var(--primary-color);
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
        
        .form-value {
            font-size: 16px;
            font-weight: 500;
            padding: 10px 0;
            border-bottom: 1px solid var(--border-color);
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
        
        .btn-primary {
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 6px;
            padding: 10px 20px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        
        .btn-primary:hover {
            background-color: var(--primary-hover);
        }
        
        .btn-outline {
            background-color: transparent;
            color: var(--primary-color);
            border: 1px solid var(--primary-color);
        }
        
        .btn-outline:hover {
            background-color: var(--primary-color);
            color: white;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        
        .stat-card {
            background-color: var(--light-gray);
            border-radius: 8px;
            padding: 15px;
            text-align: center;
        }
        
        .stat-value {
            font-size: 24px;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 14px;
            color: var(--text-light);
        }
        
        .quick-actions {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        
        .action-btn {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 15px;
            background-color: white;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            text-decoration: none;
            color: var(--text-color);
            transition: all 0.2s;
        }
        
        .action-btn:hover {
            border-color: var(--primary-color);
            background-color: rgba(255, 111, 0, 0.05);
        }
        
        .action-btn i {
            width: 20px;
            color: var(--primary-color);
        }
        
        .member-badge {
            display: inline-block;
            background: linear-gradient(135deg, #ff6f00, #ff9d00);
            color: white;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            margin-left: 10px;
        }
        
        .success-message {
            background-color: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .error-message {
            background-color: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .order-history {
            margin-top: 30px;
        }
        
        .order-card {
            border: 1px solid var(--border-color);
            border-radius: 8px;
            margin-bottom: 20px;
            overflow: hidden;
        }
        
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            background-color: var(--light-gray);
            border-bottom: 1px solid var(--border-color);
        }
        
        .order-id {
            font-weight: 600;
        }
        
        .order-date {
            color: var(--text-light);
            font-size: 14px;
        }
        
        .order-status {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 500;
        }
        
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .status-accepted {
            background-color: #c3e6cb;
            color: #155724;
        }
        
        .status-completed {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-cancelled {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .order-body {
            padding: 15px;
        }
        
        .order-items {
            margin-bottom: 15px;
        }
        
        .order-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid var(--border-color);
        }
        
        .order-item:last-child {
            border-bottom: none;
        }
        
        .item-name {
            font-weight: 500;
        }
        
        .item-price {
            color: var(--text-light);
        }
        
        .order-summary {
            display: flex;
            justify-content: space-between;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid var(--border-color);
        }
        
        .order-total {
            font-weight: 600;
        }
        
        .order-payment {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid var(--border-color);
        }
        
        .payment-method {
            font-size: 14px;
        }
        
        .payment-method strong {
            display: block;
            margin-bottom: 5px;
            color: var(--text-light);
        }
        
        .edit-form {
            display: none;
            margin-top: 20px;
        }
        
        .password-toggle {
            cursor: pointer;
            position: absolute;
            right: 10px;
            top: 38px;
            color: var(--text-light);
        }
        
        .password-input-container {
            position: relative;
        }
        
        .password-strength {
            height: 5px;
            margin-top: 5px;
            border-radius: 3px;
            background-color: #eee;
        }
        
        .password-strength-fill {
            height: 100%;
            width: 0%;
            border-radius: 3px;
            transition: width 0.3s, background-color 0.3s;
        }
        
        .password-hint {
            font-size: 12px;
            color: var(--text-light);
            margin-top: 5px;
        }

        /* New styles for order-focused layout */
        .order-focused-layout {
            display: flex;
            flex-direction: column;
        }
        
        .order-section {
            order: 1;
        }
        
        .account-details-section {
            order: 2;
        }
        
        .stats-section {
            order: 3;
        }
        
        .quick-actions-section {
            order: 4;
        }
    </style>
</head>
<body>
<header><?php include 'header.php' ?></header>

<div class="account-container">
    <?php if ($orderSuccess): ?>
        <div class="success-message">
            <i class="fas fa-check-circle" style="font-size: 20px;"></i>
            <div>
                <h4>Order Placed Successfully!</h4>
                <p>Thank you for your order. We've sent a confirmation email to <?php echo htmlspecialchars($user['email']); ?></p>
            </div>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['profile_updated'])): ?>
        <div class="success-message">
            <i class="fas fa-check-circle" style="font-size: 20px;"></i>
            <div>
                <h4>Profile Updated Successfully!</h4>
                <p>Your profile information has been updated.</p>
            </div>
        </div>
        <?php unset($_SESSION['profile_updated']); ?>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['password_updated'])): ?>
        <div class="success-message">
            <i class="fas fa-check-circle" style="font-size: 20px;"></i>
            <div>
                <h4>Password Updated Successfully!</h4>
                <p>Your password has been changed successfully.</p>
            </div>
        </div>
        <?php unset($_SESSION['password_updated']); ?>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="error-message">
            <i class="fas fa-exclamation-circle" style="font-size: 20px;"></i>
            <span><?php echo $error; ?></span>
        </div>
    <?php endif; ?>
    
    <?php if (isset($password_error)): ?>
        <div class="error-message">
            <i class="fas fa-exclamation-circle" style="font-size: 20px;"></i>
            <span><?php echo $password_error; ?></span>
        </div>
    <?php endif; ?>
    
    <div class="profile-header">
        <div class="profile-avatar">
            <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
        </div>
        <div class="profile-info">
            <h2><?php echo htmlspecialchars($user['name']); ?> <span class="member-badge">& Consumer</span></h2>
            <p><?php echo htmlspecialchars($user['email']); ?></p>
            <p>Member since <?php echo date("F j, Y", strtotime($user['created_at'])); ?></p>
        </div>
    </div>
    
    <div class="order-focused-layout">
        <!-- Order History Section - Moved to the top -->
        <div id="order-history" class="order-section section-card">
            <h3 class="section-title">
                <i class="fas fa-history"></i> Order History
            </h3>
            
            <?php if ($orders->num_rows > 0): ?>
                <?php while ($order = $orders->fetch_assoc()): ?>
                    <div class="order-card">
                        <div class="order-header">
                            <div>
                                <span class="order-id">Order #<?php echo $order['id']; ?></span>
                                <span class="order-date">Placed on <?php echo date("M d, Y h:i A", strtotime($order['created_at'])); ?></span>
                            </div>
                            <span class="order-status status-<?php echo strtolower($order['status']); ?>">
                                <?php echo htmlspecialchars($order['status']); ?>
                            </span>
                        </div>
                        
                        <div class="order-body">
                            <div class="order-items">
                                <?php 
                                $items = explode(", ", $order['menu_item']);
                                foreach ($items as $item): 
                                    $parts = explode(" x ", $item);
                                    if (count($parts) === 2):
                                ?>
                                    <div class="order-item">
                                        <span class="item-name"><?php echo htmlspecialchars($parts[0]); ?></span>
                                        <span class="item-price">x<?php echo htmlspecialchars($parts[1]); ?></span>
                                    </div>
                                <?php 
                                    endif;
                                endforeach; 
                                ?>
                            </div>
                            
                            <div class="order-summary">
                                <span>Total</span>
                                <span class="order-total">Rs <?php echo number_format($order['total_price'], 2); ?></span>
                            </div>
                            
                            <div class="order-payment">
                                <div class="payment-method">
                                    <strong>Payment Method</strong>
                                    <?php echo htmlspecialchars($order['payment_method']); ?>
                                </div>
                                <div class="payment-method">
                                    <strong>Payment Status</strong>
                                    <?php echo htmlspecialchars($order['payment_status'] ?? 'N/A'); ?>
                                </div>
                                <?php if (!empty($order['transaction_id'])): ?>
                                    <div class="payment-method">
                                        <strong>Transaction ID</strong>
                                        <?php echo htmlspecialchars($order['transaction_id']); ?>
                                    </div>
                                <?php endif; ?>
                                <div class="payment-method">
                                    <strong>Delivery Address</strong>
                                    <?php echo htmlspecialchars($order['address']); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="text-align: center; padding: 30px;">
                    <i class="fas fa-shopping-bag" style="font-size: 50px; color: var(--border-color); margin-bottom: 15px;"></i>
                    <h4>No Orders Yet</h4>
                    <p>You haven't placed any orders yet. Start shopping now!</p>
                    <a href="menu.php" class="btn-primary" style="text-decoration: none; display: inline-block;">
                        <i class="fas fa-utensils"></i> Browse Menu
                    </a>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="account-content">
            <div class="left-column account-details-section">
                <div class="section-card">
                    <h3 class="section-title">
                        <i class="fas fa-user-circle"></i> Personal Information
                        <span style="font-size: 13px; color: var(--text-light); font-weight: normal; margin-left: auto;">Manage your account information and preferences</span>
                        <button id="toggleEditBtn" class="btn-primary" style="margin-left: auto; padding: 5px 15px; font-size: 14px;">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                    </h3>
                    
                    <div id="viewMode">
                        <div class="form-group">
                            <label class="form-label">Full Name</label>
                            <div class="form-value"><?php echo htmlspecialchars($user['name']); ?></div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Email Address</label>
                            <div class="form-value"><?php echo htmlspecialchars($user['email']); ?></div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Phone Number</label>
                            <div class="form-value"><?php echo htmlspecialchars($user['phone'] ?? 'Not provided'); ?></div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Delivery Address</label>
                            <div class="form-value"><?php echo htmlspecialchars($user['address'] ?? 'Not provided'); ?></div>
                        </div>
                    </div>
                    
                    <form id="editMode" class="edit-form" method="POST" action="">
                        <input type="hidden" name="update_profile" value="1">
                        
                        <div class="form-group">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Email Address</label>
                            <input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                            <small style="color: var(--text-light);">Email cannot be changed</small>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Phone Number</label>
                            <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Delivery Address</label>
                            <textarea name="address" class="form-control" rows="3"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                        </div>
                        
                        <div style="display: flex; gap: 10px;">
                            <button type="submit" class="btn-primary">Save Changes</button>
                            <button type="button" id="cancelEditBtn" class="btn-primary" style="background-color: var(--text-light);">Cancel</button>
                        </div>
                    </form>
                </div>
                
                <div class="section-card">
                    <h3 class="section-title">
                        <i class="fas fa-shield-alt"></i> Account Security
                        <span style="font-size: 13px; color: var(--text-light); font-weight: normal; margin-left: auto;">Manage your account security settings</span>
                        <button id="togglePasswordFormBtn" class="btn-outline" style="margin-left: auto; padding: 5px 15px; font-size: 14px;">
                            <i class="fas fa-key"></i> Change Password
                        </button>
                    </h3>
                    
                    <div class="form-group">
                        <label class="form-label">Password</label>
                        <div class="form-value">Last changed: <?php echo date("F j, Y", strtotime($user['created_at'])); ?></div>
                    </div>
                    
                    <form id="passwordForm" class="edit-form" method="POST" action="">
                        <input type="hidden" name="change_password" value="1">
                        
                        <div class="form-group">
                            <label class="form-label">Current Password</label>
                            <div class="password-input-container">
                                <input type="password" name="current_password" class="form-control" required>
                                <span class="password-toggle" onclick="togglePasswordVisibility(this, 'current_password')">
                                    <i class="fas fa-eye"></i>
                                </span>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">New Password</label>
                            <div class="password-input-container">
                                <input type="password" name="new_password" id="new_password" class="form-control" required 
                                       pattern=".{6,}" title="Password must be at least 6 characters">
                                <span class="password-toggle" onclick="togglePasswordVisibility(this, 'new_password')">
                                    <i class="fas fa-eye"></i>
                                </span>
                            </div>
                            <div class="password-strength">
                                <div class="password-strength-fill" id="passwordStrength"></div>
                            </div>
                            <div class="password-hint">Must be at least 6 characters</div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Confirm New Password</label>
                            <div class="password-input-container">
                                <input type="password" name="confirm_password" class="form-control" required>
                                <span class="password-toggle" onclick="togglePasswordVisibility(this, 'confirm_password')">
                                    <i class="fas fa-eye"></i>
                                </span>
                            </div>
                        </div>
                        
                        <div style="display: flex; gap: 10px;">
                            <button type="submit" class="btn-primary">Update Password</button>
                            <button type="button" id="cancelPasswordBtn" class="btn-primary" style="background-color: var(--text-light);">Cancel</button>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="right-column">
                <div class="stats-section section-card">
                    <h3 class="section-title">
                        <i class="fas fa-chart-pie"></i> Order Statistics
                    </h3>
                    
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-value"><?php echo $totalOrders; ?></div>
                            <div class="stat-label">Total Orders</div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-value"><?php echo $completedOrders; ?></div>
                            <div class="stat-label">Completed</div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-value">Rs <?php echo number_format($totalSpent, 2); ?></div>
                            <div class="stat-label">Total Spent</div>
                        </div>
                        
                       
                    </div>
                </div>
                
                <div class="quick-actions-section section-card">
                    <h3 class="section-title">
                        <i class="fas fa-bolt"></i> Quick Actions
                    </h3>
                    
                    <div class="quick-actions">
                        <a href="#order-history" class="action-btn">
                            <i class="fas fa-history"></i>
                            <span>Order History</span>
                        </a>
                        
                       
                        <a href="menu.php" class="action-btn">
                            <i class="fas fa-utensils"></i>
                            <span>Browse Menu</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<footer><?php include 'footer.php' ?></footer>

<script>
    // Toggle edit mode
    document.getElementById('toggleEditBtn').addEventListener('click', function() {
        document.getElementById('viewMode').style.display = 'none';
        document.getElementById('editMode').style.display = 'block';
    });
    
    document.getElementById('cancelEditBtn').addEventListener('click', function() {
        document.getElementById('viewMode').style.display = 'block';
        document.getElementById('editMode').style.display = 'none';
    });
    
    // Toggle password form
    document.getElementById('togglePasswordFormBtn').addEventListener('click', function() {
        document.getElementById('passwordForm').style.display = 'block';
        this.style.display = 'none';
    });
    
    document.getElementById('cancelPasswordBtn').addEventListener('click', function() {
        document.getElementById('passwordForm').style.display = 'none';
        document.getElementById('togglePasswordFormBtn').style.display = 'block';
        document.getElementById('passwordForm').reset();
    });
    
    // Smooth scrolling for order history link
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            
            const targetId = this.getAttribute('href');
            if (targetId === '#order-history') {
                document.querySelector(targetId).scrollIntoView({
                    behavior: 'smooth'
                });
            }
        });
    });
    
    // Password visibility toggle
    function togglePasswordVisibility(element, inputId) {
        const input = document.querySelector(`[name="${inputId}"]`);
        const icon = element.querySelector('i');
        
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }
    
    // Password strength indicator
    document.getElementById('new_password').addEventListener('input', function() {
        const password = this.value;
        const strengthBar = document.getElementById('passwordStrength');
        let strength = 0;
        
        if (password.length > 5) strength += 25;
        if (password.length > 8) strength += 25;
        if (/[A-Z]/.test(password)) strength += 25;
        if (/[0-9]/.test(password)) strength += 25;
        
        strengthBar.style.width = strength + '%';
        
        if (strength < 50) {
            strengthBar.style.backgroundColor = '#e74c3c';
        } else if (strength < 75) {
            strengthBar.style.backgroundColor = '#f39c12';
        } else {
            strengthBar.style.backgroundColor = '#2ecc71';
        }
    });

    // Scroll to order history on page load if there are orders
    document.addEventListener('DOMContentLoaded', function() {
        <?php if ($orders->num_rows > 0): ?>
            // Small delay to ensure everything is rendered
            setTimeout(function() {
                document.getElementById('order-history').scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }, 300);
        <?php endif; ?>
    });
</script>
</body>
</html>
