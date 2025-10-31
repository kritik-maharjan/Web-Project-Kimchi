<?php
session_start();
include 'dbCon.php';

$response = ['success' => false];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = $_POST['product_id'] ?? null;
    $quantity = (int)($_POST['quantity'] ?? 0);

    if ($product_id && $quantity > 0) {
        // Check available quantity in database
        $stmt = $conn->prepare("SELECT Quantity FROM menu_items WHERE id = ?");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $item = $result->fetch_assoc();
            $availableQuantity = $item['Quantity'];
            
            if ($quantity <= $availableQuantity) {
                // Update cart
                $_SESSION['cart'][$product_id]['quantity'] = $quantity;
                $response['success'] = true;
            } else {
                $response['error'] = "Only $availableQuantity available in stock!";
                $quantity = $availableQuantity;
                $_SESSION['cart'][$product_id]['quantity'] = $quantity;
                $response['success'] = true; // Still success but with adjusted quantity
            }
        }

        // Calculate total items and price
        $totalItems = 0;
        $totalPrice = 0;
        if (!empty($_SESSION['cart'])) {
            foreach ($_SESSION['cart'] as $item) {
                $totalItems += $item['quantity'];
                $totalPrice += $item['price'] * $item['quantity'];
            }
        }

        // Generate updated cart HTML
        ob_start();
        if (!empty($_SESSION['cart'])) {
            foreach ($_SESSION['cart'] as $product_id => $item) {
                // Get current available quantity for this product
                $stmt = $conn->prepare("SELECT Quantity FROM menu_items WHERE id = ?");
                $stmt->bind_param("i", $product_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $stock = $result->fetch_assoc();
                $availableQuantity = $stock['Quantity'];
                ?>
                <li data-product-id="<?= $product_id ?>">
                    <div class="item-info">
                        <div class="item-name"><?= htmlspecialchars($item['name']) ?></div>
                        <div class="item-price">Rs <?= $item['price'] ?> each</div>
                    </div>
                    <div class="quantity-controls">
                        
                        <input type="number" class="quantity-input" 
                               value="<?= $item['quantity'] ?>" 
                               min="1" 
                               max="<?= $availableQuantity ?>"
                               data-product-id="<?= $product_id ?>">
                 
                    </div>
                    <div>
                        <span class="item-total">Rs <?= $item['price'] * $item['quantity'] ?></span>
                        <a href="?remove=<?= $product_id ?>" class="remove-item">Remove</a>
                    </div>
                </li>
                <?php
            }
        } else {
            ?>
            <li class="empty-cart">
                <i class="ri-shopping-cart-line"></i>
                <p>Your cart is empty!</p>
            </li>
            <?php
        }
        $response['cart_html'] = ob_get_clean();
        $response['totalPrice'] = $totalPrice;
        $response['totalItems'] = $totalItems;
    }
}

header('Content-Type: application/json');
echo json_encode($response);
?>