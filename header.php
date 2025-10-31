<?php

include 'dbCon.php';

if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
} else {
    $user_id = '';
}

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle adding items to the cart
// Handle adding items to the cart
if (isset($_POST['add_to_cart'])) {
    // Check if all required fields exist
    if (isset($_POST['product_id'], $_POST['product_name'], $_POST['product_price'], $_POST['quantity'])) {
        $product_id    = $_POST['product_id'];
        $product_name  = $_POST['product_name'];
        $product_price = $_POST['product_price'];
        $quantity      = $_POST['quantity'];

        if (isset($_SESSION['cart'][$product_id])) {
            $_SESSION['cart'][$product_id]['quantity'] += $quantity;
        } else {
            $_SESSION['cart'][$product_id] = [
                'name'     => $product_name,
                'price'    => $product_price,
                'quantity' => $quantity
            ];
        }
    }
}

// Handle removing items from the cart
if (isset($_GET['remove'])) {
    $product_id = $_GET['remove'];
    unset($_SESSION['cart'][$product_id]);
}

// Handle updating item quantity in the cart
if (isset($_POST['update_quantity'])) {
    $product_id = $_POST['product_id'];
    $quantity   = $_POST['quantity'];
    
    if ($quantity <= 0) {
        unset($_SESSION['cart'][$product_id]);
    } else {
        $_SESSION['cart'][$product_id]['quantity'] = $quantity;
    }
}

// Calculate total price
$totalPrice = 0;
if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $totalPrice += $item['price'] * $item['quantity'];
    }
}

// fetch name and image from pages table
$page_sql = "SELECT name, image FROM pages LIMIT 1";
$page_result = $conn->query($page_sql);
$page_data = $page_result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_data['name'] ?? 'Kimchikart'); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/remixicon/fonts/remixicon.css" rel="stylesheet">
    <style>
    :root {
        --primary-color: #e74c3c;
        --primary-color-dark: #c0392b;
        --secondary-color: #f39c12;
        --dark-color: #2c3e50;
        --light-color: #ecf0f1;
        --success-color: #2ecc71;
    }

    body {
        font-family: 'Poppins', sans-serif;
        margin: 0;
        padding-top: 80px;
    }

    /* Navigation */
  /* Navigation */
    nav {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        background-color: white;
        z-index: 99;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        border-bottom: 1px solid var(--border-color);
    }

    .nav-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        height: 80px;
    }

    .nav__logo a {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--primary-color);
        text-decoration: none;
    }

    .nav__menu__btn {
        font-size: 1.5rem;
        color: var(--dark-color);
        cursor: pointer;
        display: none;
    }

    .nav__links {
        display: flex;
        align-items: center;
        gap: 2rem;
        list-style: none;
        margin: 0;
        padding: 0;
    }

    .nav__links a {
        font-weight: 500;
        color: var(--text-color);
        text-decoration: none;
        transition: color 0.2s;
        font-size: 0.95rem;
    }

    .nav__links a:hover {
        color: var(--primary-color);
    }

    .nav__actions {
        display: flex;
        align-items: center;
        gap: 1.5rem;
    }


    .btn {
        padding: 0.75rem 1.5rem;
        outline: none;
        border: none;
        font-size: 1rem;
        white-space: nowrap;
        color: white;
        background-color: var(--primary-color);
        border-radius: 5px;
        transition: 0.3s;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .btn:hover {
        background-color: var(--primary-color-dark);
    }

    /* Cart Icon */
    .cart-container {
        position: relative;
        cursor: pointer;
    }

    .cart-icon {
        display: flex;
        align-items: center;
        gap: 5px;
        color: var(--dark-color);
        padding: 8px 15px;
        border-radius: 30px;
        transition: all 0.3s;
    }

    .cart-icon:hover {
        background-color: var(--light-color);
    }

    .cart-badge {
        background-color: var(--primary-color);
        color: white;
        font-size: 0.75rem;
        font-weight: 600;
        padding: 3px 6px;
        border-radius: 50%;
        position: absolute;
        top: -5px;
        right: -5px;
        min-width: 20px;
        text-align: center;
    }

       /* Cart Sidebar */
    .cart-sidebar {
        display: none;
        position: fixed;
        top: 0;
        right: -100%;
        width: 100%;
        max-width: 400px;
        height: 100vh;
        background: var(--light-color);
        box-shadow: -8px 0 30px rgba(0, 0, 0, 0.1);
        transition: 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        z-index: 1000;
        padding: 20px;
        overflow-y: auto;
    }

    .cart-sidebar.open {
        right: 0;
    }

    .cart-sidebar h4 {
        font-size: 1.5rem;
        color: var(--dark-color);
        margin: 0 0 20px;
        padding-bottom: 15px;
        border-bottom: 2px solid var(--secondary-color);
        text-align: center;
    }

    .cart-items {
        list-style: none;
        padding: 0;
        max-height: 60vh;
        overflow-y: auto;
        scrollbar-width: thin;
        scrollbar-color: var(--primary-color) var(--light-color);
    }

    .cart-items::-webkit-scrollbar {
        width: 6px;
    }

    .cart-items::-webkit-scrollbar-thumb {
        background-color: var(--primary-color);
        border-radius: 4px;
    }

    .cart-items li {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 15px;
        margin: 8px 0;
        background: white;
        border-radius: 10px;
        box-shadow: 0 3px 10px rgba(0,0,0,0.05);
        transition: transform 0.2s ease;
    }

    .cart-items li:hover {
        transform: translateX(3px);
    }

    .item-info {
        flex: 1;
    }

    .item-name {
        font-weight: 600;
        margin-bottom: 5px;
    }

    .item-price {
        color: var(--dark-color);
        font-size: 0.9rem;
    }

    .quantity-controls {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .quantity-input {
        width: 50px;
        padding: 5px;
        text-align: center;
        border: 1px solid #ddd;
        border-radius: 5px;
        font-size: 0.9rem;
    }

    .quantity-btn {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        background: var(--secondary-color);
        color: white;
        border: none;
        font-size: 16px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s ease;
    }

    .quantity-btn:hover {
        background: var(--primary-color);
        transform: scale(1.1);
    }

    .item-total {
        font-weight: 600;
        margin-left: 10px;
    }

    .remove-item {
        color: #ff6b6b;
        font-size: 12px;
        text-decoration: none;
        margin-left: 10px;
        transition: all 0.2s ease;
    }

    .remove-item:hover {
        text-decoration: underline;
    }

    .empty-cart {
        text-align: center;
        color: #999;
        padding: 30px 20px;
        background: white;
        border-radius: 12px;
        margin: 20px 0;
    }

    .empty-cart i {
        font-size: 2rem;
        display: block;
        margin-bottom: 10px;
        color: var(--secondary-color);
    }

    .cart-footer {
        text-align: center;
        padding-top: 20px;
        margin-top: 20px;
        border-top: 2px solid var(--secondary-color);
    }

    .checkout-btn, .continue-ordering-btn {
        display: block;
        padding: 12px;
        border-radius: 30px;
        text-decoration: none;
        font-size: 1rem;
        font-weight: 600;
        width: 100%;
        text-align: center;
        transition: all 0.3s ease;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        margin-bottom: 10px;
    }

    .checkout-btn {
        background: var(--primary-color);
        color: white;
    }

    .continue-ordering-btn {
        background: var(--secondary-color);
        color: white;
    }

    .checkout-btn:hover, .continue-ordering-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(0,0,0,0.15);
        opacity: 0.95;
    }

    /* Close Button */
    .close-cart {
        position: absolute;
        top: 20px;
        right: 20px;
        font-size: 24px;
        cursor: pointer;
        color: var(--dark-color);
        transition: transform 0.2s ease;
    }

    .close-cart:hover {
        color: var(--primary-color);
        transform: rotate(90deg);
    }

    /* Overlay */
    .overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.4);
        backdrop-filter: blur(5px);
        display: none;
        z-index: 999;
        transition: all 0.3s ease;
    }

    .overlay.active {
        display: block;
    }

    /* Responsive */
    @media (min-width: 768px) {
        body {
            padding-top: 100px;
        }

        nav {
            padding: 1.5rem 1rem;
        }

        .nav__header {
            padding: 0;
            background-color: transparent;
        }

        .nav__menu__btn {
            display: none;
        }

        .nav__links {
            position: static;
            width: auto;
            padding: 0;
            flex-direction: row;
            background-color: transparent;
            transform: none;
            opacity: 1;
            z-index: 1;
        }

        .nav__btns {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .cart-container {
            margin-left: 1rem;
        }
    }
    </style>
</head>
<body>
    <nav>
        <div class="nav-container">
            <div class="nav__logo">
                <a href="index.php" class="logo">
                    <span><?php echo htmlspecialchars($page_data['name'] ?? 'Kimchikart'); ?></span>
                </a>
            </div>

            <ul class="nav__links" id="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="menu.php">Shop</a></li>
                <li><a href="contact.php">Contact</a></li>
                
                <?php if(isset($_SESSION['user_id'])): ?>
                    <li><a href="my_acc.php">Profile</a></li>
                <?php endif; ?>
            </ul>

           <div class="nav__actions">
    <!-- Remove the conditional check for user login or menu page -->
    <div class="cart-container">
        <i class="ri-shopping-cart-line cart-icon" id="cart-icon"></i>
        <span class="cart-badge" id="cart-badge">
            <?php 
            $totalItems = 0;
            if (!empty($_SESSION['cart'])) {
                foreach ($_SESSION['cart'] as $item) {
                    $totalItems += $item['quantity'];
                }
            }
            echo $totalItems > 0 ? $totalItems : '';
            ?>
        </span>
    </div>

    <div class="nav__menu__btn" id="menu-btn">
        <i class="ri-menu-line"></i>
    </div>

    <?php if(isset($_SESSION['user_id'])): ?>
          <a href="logout1.php">
                        <button class="btn">
                            <span><i class="ri-login-box-line"></i></span>
                            Logout
                        </button>
                    </a>
    <?php else: ?>
<a href="sign.php">
                            <button class="btn">
                                <span><i class="ri-login-box-line"></i></span>
                                Login
                            </button>
                        </a>
    <?php endif; ?>
</div>
        </div>
    </nav>
    

 <div id="cart-sidebar" class="cart-sidebar">
        <span class="close-cart" id="close-cart">&times;</span>
        <h4>Your Cart</h4>
        <ul class="cart-items" id="cart-items">
            <?php if (!empty($_SESSION['cart'])): ?>
                <?php foreach ($_SESSION['cart'] as $product_id => $item): ?>
                    <li data-product-id="<?php echo $product_id; ?>">
                        <div class="item-info">
                            <div class="item-name"><?php echo htmlspecialchars($item['name']); ?></div>
                            <div class="item-price">Rs <?php echo $item['price']; ?> each</div>
                        </div>
                        <div class="quantity-controls">
                           
                            <input type="number" class="quantity-input" value="<?php echo $item['quantity']; ?>" min="1" data-product-id="<?php echo $product_id; ?>">
                            
                        </div>
                        <div>
                            <span class="item-total">Rs <?php echo $item['price'] * $item['quantity']; ?></span>
                            <a href="?remove=<?php echo $product_id; ?>" class="remove-item">Remove</a>
                        </div>
                    </li>
                <?php endforeach; ?>
            <?php else: ?>
                <li class="empty-cart">
                    <i class="ri-shopping-cart-line"></i>
                    <p>Your cart is empty!</p>
                </li>
            <?php endif; ?>
        </ul>
        <div class="cart-footer">
            <p id="cart-total">Total: Rs <?php echo $totalPrice; ?></p>
            <a href="menu.php" class="continue-ordering-btn">Continue Ordering</a>
            <?php if (!isset($_SESSION['user_id'])): ?>
                <a href="sign.php?redirect=checkout.php" class="checkout-btn">
                    Proceed to Checkout
                </a>
            <?php else: ?>
                <a href="checkout.php" class="checkout-btn">
                    Proceed to Checkout
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Overlay -->
    <div id="overlay" class="overlay"></div>

    <script>
    document.addEventListener("DOMContentLoaded", function () {
        // Mobile menu toggle
        const menuBtn = document.getElementById("menu-btn");
        const navLinks = document.getElementById("nav-links");
        
        menuBtn.addEventListener("click", function() {
            navLinks.classList.toggle("open");
        });

        // Cart functionality (keep your existing cart JavaScript)
        const cartIcon = document.getElementById("cart-icon");
        const cartSidebar = document.getElementById("cart-sidebar");
        const closeCart = document.getElementById("close-cart");
        const overlay = document.getElementById("overlay");

        function showCart() {
            cartSidebar.style.display = "block";
            overlay.classList.add("active");
            setTimeout(() => {
                cartSidebar.classList.add("open");
            }, 10);
        }

        function hideCart() {
            cartSidebar.classList.remove("open");
            overlay.classList.remove("active");
            setTimeout(() => {
                cartSidebar.style.display = "none";
            }, 300);
        }

        cartIcon?.addEventListener("click", function (event) {
            event.stopPropagation();
            showCart();
        });

        closeCart?.addEventListener("click", hideCart);
        overlay?.addEventListener("click", hideCart);
         function handleQuantityChange(input) {
        const productId = input.dataset.productId;
        const quantity = parseInt(input.value);
        const maxQuantity = parseInt(input.max) || Infinity;
        
        if (quantity > 0) {
            // First check if we have stock data from the menu page
            if (quantity > maxQuantity) {
                showNotification(`Only ${maxQuantity} available in stock!`);
                input.value = maxQuantity;
                return;
            }
            
            fetch('update_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `product_id=${productId}&quantity=${quantity}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update cart badge
                    const badge = document.getElementById('cart-badge');
                    if (badge) {
                        badge.textContent = data.totalItems > 0 ? data.totalItems : '';
                        badge.classList.add('animate-badge');
                        setTimeout(() => {
                            badge.classList.remove('animate-badge');
                        }, 500);
                    }
                    
                    // Update cart items and total
                    const cartItems = document.getElementById('cart-items');
                    if (cartItems) cartItems.innerHTML = data.cart_html;
                    
                    const cartTotal = document.getElementById('cart-total');
                    if (cartTotal) cartTotal.textContent = 'Total: Rs ' + data.totalPrice;
                    
                    // Reattach event listeners with stock limits
                    attachEventListeners();
                } else if (data.error) {
                    showNotification(data.error);
                    input.value = quantity - 1;
                }
            })
            .catch(error => console.error('Error:', error));
        } else {
            input.value = 1;
        }
    }

    function attachEventListeners() {
        // Quantity buttons
        document.querySelectorAll('.quantity-btn').forEach(button => {
            button.addEventListener('click', function() {
                const action = this.dataset.action;
                const input = this.parentElement.querySelector('.quantity-input');
                let value = parseInt(input.value);
                const max = parseInt(input.max) || Infinity;
                
                if (action === 'increase') {
                    if (value < max) {
                        value++;
                    } else {
                        showNotification(`Only ${max} available in stock!`);
                    }
                } else if (action === 'decrease' && value > 1) {
                    value--;
                }
                
                input.value = value;
                handleQuantityChange(input);
            });
        });

        // Quantity input changes
        document.querySelectorAll('.quantity-input').forEach(input => {
            input.addEventListener('change', function() {
                handleQuantityChange(this);
            });
        });
    }

    // Initial attachment of event listeners
    attachEventListeners();


        // Your existing quantity control and cart update logic
    });
    </script>
</body>
</html>