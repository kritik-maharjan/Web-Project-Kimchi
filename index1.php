<?php
session_start();
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
} else {
    $user_id = '';
}
include 'algo.php';
include 'dbCon.php';

// Get all unique categories and units for filtering
$categoryQuery = "SELECT DISTINCT category FROM menu_items";
$categoryResult = $conn->query($categoryQuery);

$unitQuery = "SELECT DISTINCT unit FROM menu_items WHERE unit != 'None'";
$unitResult = $conn->query($unitQuery);

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$categoryFilter = isset($_GET['category']) ? $_GET['category'] : 'All';
$unitFilter = isset($_GET['unit']) ? $_GET['unit'] : 'All';

// Build the menu query based on filters
$whereClauses = ["Quantity > 0"];
$params = [];
$types = "";

if ($categoryFilter !== 'All') {
    $whereClauses[] = "category = ?";
    $params[] = $categoryFilter;
    $types .= "s";
}

if ($unitFilter !== 'All') {
    $whereClauses[] = "unit = ?";
    $params[] = $unitFilter;
    $types .= "s";
}

$menuQuery = "SELECT * FROM menu_items WHERE " . implode(" AND ", $whereClauses);
$stmt = $conn->prepare($menuQuery);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$menuResult = $stmt->get_result();

// Get all categories and units for filter display
$categories = [];
while ($row = $categoryResult->fetch_assoc()) {
    $categories[] = $row['category'];
}

$units = [];
while ($row = $unitResult->fetch_assoc()) {
    $units[] = $row['unit'];
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_to_cart'])) {
        $itemId = $_POST['id'];
        $itemName = $_POST['name'];
        $itemPrice = $_POST['price'];
        $itemQuantity = (int)$_POST['quantity'];
        $itemImage = $_POST['image'];

        $stockQuery = "SELECT Quantity FROM menu_items WHERE id = ?";
        $stockStmt = $conn->prepare($stockQuery);
        $stockStmt->bind_param("i", $itemId);
        $stockStmt->execute();
        $stockResult = $stockStmt->get_result();
        
        if ($stockResult->num_rows > 0) {
            $stock = $stockResult->fetch_assoc();
            $availableQuantity = $stock['Quantity'];
            
            if ($itemQuantity > $availableQuantity) {
                $_SESSION['item_errors'][$itemId] = "Only $availableQuantity of $itemName are available!";
                header("Location: menu.php");
                exit();
            }
            
            $currentCartQuantity = isset($_SESSION['cart'][$itemId]) ? $_SESSION['cart'][$itemId]['quantity'] : 0;
            $totalRequested = $currentCartQuantity + $itemQuantity;
            
            if ($totalRequested > $availableQuantity) {
                $remaining = $availableQuantity - $currentCartQuantity;
                $_SESSION['item_errors'][$itemId] = "You can only add $remaining more of $itemName to your cart!";
                header("Location: menu.php");
                exit();
            }

            if (isset($_SESSION['cart'][$itemId])) {
                $_SESSION['cart'][$itemId]['quantity'] += $itemQuantity;
            } else {
                $_SESSION['cart'][$itemId] = [
                    'name' => $itemName,
                    'price' => $itemPrice,
                    'quantity' => $itemQuantity,
                    'image' => $itemImage,
                ];
            }
            
            $_SESSION['item_success'][$itemId] = "$itemQuantity $itemName added to cart!";
            header("Location: menu.php");
            exit();
        }
    }

    if (isset($_POST['remove_item'])) {
        $itemId = $_POST['id'];
        unset($_SESSION['cart'][$itemId]);
        $_SESSION['success'] = "Item removed from cart!";
        header("Location: menu.php");
        exit();
    }
}
$cart = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
$recommendations = getContentBasedRecommendations($conn, $_SESSION['cart'], 4, $categoryFilter);
?>
// Rest of your existing PHP code for cart handling...
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu Page</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        :root {
            --primary-color: #2a9d8f;
            --primary-dark: #21867a;
            --secondary-color: #264653;
            --accent-color: #e9c46a;
            --light-color: #f8f9fa;
            --dark-color: #2d3436;
            --danger-color: #e76f51;
            --border-radius: 12px;
            --box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            --transition: all 0.3s ease;
        }

        body {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f5f7fa;
            color: var(--dark-color);
        }

        .common-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        .menu-section,
        .recommendations-section {
            margin-bottom: 50px;
        }

        .section-title {
            font-size: 2rem;
            font-weight: 600;
            color: var(--secondary-color);
            margin-bottom: 25px;
            position: relative;
            padding-bottom: 10px;
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 60px;
            height: 3px;
            background: var(--primary-color);
            border-radius: 3px;
        }

        .filters-container {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 30px;
            align-items: center;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            margin-right: 20px;
        }

        .filter-label {
            font-size: 0.9rem;
            font-weight: 500;
            margin-bottom: 8px;
            color: var(--secondary-color);
        }

        .filter-options {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .filter-btn {
            padding: 8px 18px;
            background: white;
            color: var(--dark-color);
            border: 1px solid #ddd;
            border-radius: 30px;
            font-size: 0.9rem;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .filter-btn:hover {
            border-color: var(--primary-color);
            color: var(--primary-color);
        }

        .filter-btn.active {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        .filter-btn.active:hover {
            background: var(--primary-dark);
        }

        .filter-btn i {
            font-size: 0.8rem;
        }

        .menu-items {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 30px;
        }

        .menu-card {
            background: white;
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--box-shadow);
            transition: var(--transition);
            position: relative;
        }

        .menu-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.12);
        }

        .menu-card-img {
            width: 100%;
            height: 220px;
            object-fit: cover;
            border-bottom: 3px solid var(--primary-color);
        }

        .menu-card-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: var(--accent-color);
            color: var(--secondary-color);
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .menu-card-content {
            padding: 20px;
        }

        .menu-card-title {
            margin: 0 0 10px;
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--secondary-color);
        }

        .menu-card-description {
            color: #666;
            font-size: 0.95rem;
            margin-bottom: 15px;
            line-height: 1.5;
        }

        .menu-card-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
        }

        .price {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--primary-color);
        }

        .unit {
            font-size: 0.9rem;
            color: #777;
            margin-left: 3px;
        }

        .quantity {
            font-size: 0.95rem;
            color: #555;
            margin: 10px 0;
        }

        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 15px 0;
        }

        .quantity-controls button {
            background: var(--light-color);
            border: 1px solid #ddd;
            color: var(--dark-color);
            width: 32px;
            height: 32px;
            border-radius: 8px;
            font-size: 1rem;
            transition: var(--transition);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .quantity-controls button:hover {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        .quantity-controls button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            background: var(--light-color);
        }

        .quantity-controls input {
            width: 50px;
            padding: 8px;
            text-align: center;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
        }

        .add-to-cart-btn {
            width: 100%;
            padding: 12px;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: var(--border-radius);
            font-weight: 600;
            letter-spacing: 0.5px;
            transition: var(--transition);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .add-to-cart-btn:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        .add-to-cart-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
        }

        .item-message {
            font-size: 0.9rem;
            margin-top: 10px;
            padding: 8px 12px;
            border-radius: 5px;
            text-align: center;
            transition: var(--transition);
        }

        .item-error {
            background: rgba(231, 111, 81, 0.1);
            color: var(--danger-color);
            border: 1px solid rgba(231, 111, 81, 0.3);
        }

        .item-success {
            background: rgba(42, 157, 143, 0.1);
            color: var(--primary-dark);
            border: 1px solid rgba(42, 157, 143, 0.3);
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .menu-items {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
                gap: 20px;
            }
            
            .filters-container {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .filter-group {
                margin-right: 0;
                margin-bottom: 15px;
                width: 100%;
            }
            
            .filter-options {
                width: 100%;
                overflow-x: auto;
                padding-bottom: 10px;
            }
        }

        /* Notification styles */
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 25px;
            border-radius: var(--border-radius);
            color: white;
            font-weight: 500;
            box-shadow: var(--box-shadow);
            z-index: 1000;
            animation: slideIn 0.3s ease-out, fadeOut 0.5s ease-in 4.5s forwards;
        }

        .error-notification {
            background: var(--danger-color);
        }

        .success-notification {
            background: var(--primary-color);
        }

        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        @keyframes fadeOut {
            to { opacity: 0; }
        }

        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            grid-column: 1 / -1;
        }

        .empty-state i {
            font-size: 3rem;
            color: #ccc;
            margin-bottom: 20px;
        }

        .empty-state p {
            color: #777;
            font-size: 1.1rem;
        }
    </style>
</head>
<body>
    <header>
        <?php include 'header.php'; ?>
    </header>
   
    <div class="common-container">
        <div class="menu-section">
            <h2 class="section-title">Our Menu</h2>
            
            <!-- Enhanced Filter System -->
            <div class="filters-container">
                <div class="filter-group">
                    <div class="filter-label">Categories</div>
                    <div class="filter-options">
                        <a href="menu.php?category=All&unit=<?= urlencode($unitFilter) ?>" 
                           class="filter-btn <?= $categoryFilter === 'All' ? 'active' : '' ?>">
                            <i class="fas fa-list"></i> All
                        </a>
                        <?php foreach ($categories as $category): ?>
                            <a href="menu.php?category=<?= urlencode($category) ?>&unit=<?= urlencode($unitFilter) ?>" 
                               class="filter-btn <?= $categoryFilter === $category ? 'active' : '' ?>">
                                <?= htmlspecialchars($category) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <div class="filter-group">
                    <div class="filter-label">Units</div>
                    <div class="filter-options">
                        <a href="menu.php?category=<?= urlencode($categoryFilter) ?>&unit=All" 
                           class="filter-btn <?= $unitFilter === 'All' ? 'active' : '' ?>">
                            <i class="fas fa-weight"></i> All
                        </a>
                        <?php foreach ($units as $unit): ?>
                            <a href="menu.php?category=<?= urlencode($categoryFilter) ?>&unit=<?= urlencode($unit) ?>" 
                               class="filter-btn <?= $unitFilter === $unit ? 'active' : '' ?>">
                                <?= htmlspecialchars($unit) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <div class="menu-items">
                <?php if ($menuResult->num_rows > 0): ?>
                    <?php while ($row = $menuResult->fetch_assoc()): ?>
                        <div class="menu-card">
                            <?php if ($row['unit'] != 'None'): ?>
                                <div class="menu-card-badge"><?= htmlspecialchars($row['unit']) ?></div>
                            <?php endif; ?>
                            <img src="<?= htmlspecialchars($row['img_url']); ?>" alt="<?= htmlspecialchars($row['name']); ?>" class="menu-card-img">
                            <div class="menu-card-content">
                                <h3 class="menu-card-title"><?= htmlspecialchars($row['name']); ?></h3>
                                <?php if (!empty($row['description'])): ?>
                                    <p class="menu-card-description"><?= htmlspecialchars($row['description']) ?></p>
                                <?php endif; ?>
                                
                                <form method="POST" action="">
                                    <?php if ($row['Quantity'] > 0): ?>
                                        <div class="quantity-controls">
                                            <button type="button" class="decrement">-</button>
                                            <input type="number" name="quantity" class="quantity-input" value="1" min="1" max="<?= htmlspecialchars($row['Quantity']); ?>">
                                            <button type="button" class="increment">+</button>
                                        </div>
                                        <p class="quantity">Available: <?= htmlspecialchars($row['Quantity']); ?></p>
                                        <input type="hidden" name="id" value="<?= $row['id']; ?>">
                                        <input type="hidden" name="name" value="<?= htmlspecialchars($row['name']); ?>">
                                        <input type="hidden" name="price" value="<?= $row['price']; ?>">
                                        <input type="hidden" name="image" value="<?= htmlspecialchars($row['img_url']); ?>">
                                        <button type="submit" name="add_to_cart" class="add-to-cart-btn">
                                            <i class="fas fa-shopping-cart"></i> Add to Cart
                                        </button>
                                        <div class="item-message 
                                            <?= isset($_SESSION['item_errors'][$row['id']]) ? 'item-error' : '' ?>
                                            <?= isset($_SESSION['item_success'][$row['id']]) ? 'item-success' : '' ?>">
                                            <?= $_SESSION['item_errors'][$row['id']] ?? $_SESSION['item_success'][$row['id']] ?? '' ?>
                                        </div>
                                    <?php else: ?>
                                        <p class="quantity" style="color: var(--danger-color);">Out of Stock</p>
                                        <button type="button" class="add-to-cart-btn" disabled>
                                            <i class="fas fa-times"></i> Out of Stock
                                        </button>
                                        <div class="item-message item-error">Currently unavailable</div>
                                    <?php endif; ?>
                                </form>
                            </div>
                        </div>
                        <?php 
                        unset($_SESSION['item_errors'][$row['id']]);
                        unset($_SESSION['item_success'][$row['id']]);
                        ?>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-utensils"></i>
                        <p>No items match your selected filters. Try adjusting your criteria.</p>
                        <a href="menu.php?category=All&unit=All" class="filter-btn active" style="margin-top: 15px;">
                            <i class="fas fa-sync"></i> Reset Filters
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="recommendations-section">
            <h2 class="section-title">Recommended for You</h2>
            <div class="menu-items">
                <?php if (!empty($recommendations)): ?>
                    <?php foreach ($recommendations as $item): ?>
                        <?php if ($item['Quantity'] > 0): ?>
                            <div class="menu-card">
                                <?php if ($item['unit'] != 'None'): ?>
                                    <div class="menu-card-badge"><?= htmlspecialchars($item['unit']) ?></div>
                                <?php endif; ?>
                                <img src="<?= htmlspecialchars($item['img_url']); ?>" alt="<?= htmlspecialchars($item['name']); ?>" class="menu-card-img">
                                <div class="menu-card-content">
                                    <h3 class="menu-card-title"><?= htmlspecialchars($item['name']); ?></h3>
                                    <div class="menu-card-footer">
                                        <span class="price">Rs <?= htmlspecialchars($item['price']); ?></span>
                                    </div>
                                    <form method="POST" action="">
                                        <div class="quantity-controls">
                                            <button type="button" class="decrement">-</button>
                                            <input type="number" name="quantity" class="quantity-input" value="1" min="1" max="<?= htmlspecialchars($item['Quantity']); ?>">
                                            <button type="button" class="increment">+</button>
                                        </div>
                                        <p class="quantity">Available: <?= htmlspecialchars($item['Quantity']); ?></p>
                                        <input type="hidden" name="id" value="<?= $item['id']; ?>">
                                        <input type="hidden" name="name" value="<?= htmlspecialchars($item['name']); ?>">
                                        <input type="hidden" name="price" value="<?= $item['price']; ?>">
                                        <input type="hidden" name="image" value="<?= htmlspecialchars($item['img_url']); ?>">
                                        <button type="submit" name="add_to_cart" class="add-to-cart-btn">
                                            <i class="fas fa-shopping-cart"></i> Add to Cart
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-lightbulb"></i>
                        <p>No recommendations available. Add some items to your cart to get personalized suggestions.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    
        <script>
        // Enhanced quantity controls with better UX
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize all quantity controls
            document.querySelectorAll('.quantity-controls').forEach(controls => {
                const decrement = controls.querySelector('.decrement');
                const increment = controls.querySelector('.increment');
                const input = controls.querySelector('.quantity-input');
                const form = controls.closest('form');
                const message = form?.querySelector('.item-message');
                
                if (!decrement || !increment || !input) return;
                
                const max = parseInt(input.max) || 99;
                
                function updateButtons() {
                    const value = parseInt(input.value) || 1;
                    decrement.disabled = value <= 1;
                    increment.disabled = value >= max;
                }
                
                function showMessage(text, type) {
                    if (!message) return;
                    message.textContent = text;
                    message.className = `item-message item-${type}`;
                    setTimeout(() => {
                        message.textContent = '';
                        message.className = 'item-message';
                    }, 3000);
                }
                
                decrement.addEventListener('click', () => {
                    let value = parseInt(input.value) || 1;
                    if (value > 1) {
                        input.value = value - 1;
                        updateButtons();
                    }
                });
                
                increment.addEventListener('click', () => {
                    let value = parseInt(input.value) || 0;
                    if (value < max) {
                        input.value = value + 1;
                        updateButtons();
                    } else {
                        showMessage(`Only ${max} available`, 'error');
                    }
                });
                
                input.addEventListener('change', function() {
                    let value = parseInt(this.value) || 1;
                    
                    if (value < 1) {
                        this.value = 1;
                        showMessage('Minimum quantity is 1', 'error');
                    } else if (value > max) {
                        this.value = max;
                        showMessage(`Only ${max} available`, 'error');
                    }
                    
                    updateButtons();
                });
                
                form?.addEventListener('submit', function(e) {
                    const value = parseInt(input.value) || 1;
                    if (value > max) {
                        e.preventDefault();
                        showMessage(`Only ${max} available`, 'error');
                        input.value = max;
                        updateButtons();
                    }
                });
                
                // Initialize button states
                updateButtons();
            });
            
            // Cart badge animation
            const badge = document.querySelector('.cart-badge');
            if (badge) {
                badge.classList.add('animate-badge');
                setTimeout(() => {
                    badge.classList.remove('animate-badge');
                }, 500);
            }
        });
        </script>
    </div>
    
    <footer>
        <?php include 'footer.php'; ?>
    </footer>
</body>
</html>