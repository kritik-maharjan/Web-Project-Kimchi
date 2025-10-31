
<?php
session_start();
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
} else {
    $user_id = '';
}
include 'algo.php';  // This file should define getContentBasedRecommendations()

$host = "localhost";
$user = "root";
$password = "";
$dbname = "food ";

$conn = new mysqli($host, $user, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch unique categories
$categoryQuery = "SELECT DISTINCT category FROM menu_items";
$categoryResult = $conn->query($categoryQuery);

// Initialize the cart session if not already set
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle category filter (you can remove subcategory parts if not used)
$categoryFilter = isset($_GET['category']) ? $_GET['category'] : 'All';

// Build the menu query based on the category filter
if ($categoryFilter === 'All') {
    $menuQuery = "SELECT * FROM menu_items";
    $stmt = $conn->prepare($menuQuery);
} else {
    $menuQuery = "SELECT * FROM menu_items WHERE category = ?";
    $stmt = $conn->prepare($menuQuery);
    $stmt->bind_param("s", $categoryFilter);
}
$stmt->execute();
$menuResult = $stmt->get_result();

// (Optional) If you are not using subcategories, you can remove or comment this section.
$subcategoryFilter = isset($_GET['subcategory']) ? $_GET['subcategory'] : 'All';
$categoryQuery = "SELECT category, GROUP_CONCAT(DISTINCT subcategory) AS subcategories FROM menu_items GROUP BY category";
$categoryResult = $conn->query($categoryQuery);

// Create array of categories with their subcategories
$categories = [];
while ($row = $categoryResult->fetch_assoc()) {
    $categories[$row['category']] = explode(',', $row['subcategories']);
}

// (Optional) Additional filtering for subcategory if needed
$menuQuery = "SELECT * FROM menu_items";
$whereClauses = [];
$params = [];
$types = '';

if ($categoryFilter !== 'All') {
    $whereClauses[] = "category = ?";
    $params[] = $categoryFilter;
    $types .= 's';
}
if ($subcategoryFilter !== 'All') {
    $whereClauses[] = "subcategory = ?";
    $params[] = $subcategoryFilter;
    $types .= 's';
}
if (!empty($whereClauses)) {
    $menuQuery .= " WHERE " . implode(" AND ", $whereClauses);
}
$stmt = $conn->prepare($menuQuery);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$menuResult = $stmt->get_result();

// Handle Add to Cart / Remove from Cart
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_to_cart'])) {
        $itemId = $_POST['id'];
        $itemName = $_POST['name'];
        $itemPrice = $_POST['price'];
        $itemQuantity = (int)$_POST['quantity'];
        $itemImage = $_POST['image'];

        // Update session cart
        if (isset($_SESSION['cart'][$itemId])) {
            $_SESSION['cart'][$itemId]['quantity'] += $itemQuantity;
            if ($_SESSION['cart'][$itemId]['quantity'] > 5) {
                $_SESSION['cart'][$itemId]['quantity'] = 5;
            }
        } else {
            $_SESSION['cart'][$itemId] = [
                'name' => $itemName,
                'price' => $itemPrice,
                'quantity' => $itemQuantity,
                'image' => $itemImage,
            ];
        }

        // Insert into cart table only if user is logged in
        if ($user_id) {
            $insertQuery = "INSERT INTO cart (user_id, item_id, quantity, price, image) VALUES (?, ?, ?, ?, ?)";
            $insertStmt = $conn->prepare($insertQuery);
            $insertStmt->bind_param("siids", $user_id, $itemId, $itemQuantity, $itemPrice, $itemImage);
            $insertStmt->execute();
        }

        // Redirect to prevent form resubmission
        header("Location: menu.php");
        exit();
    }
    if (isset($_POST['remove_item'])) {
        $itemId = $_POST['id'];
        unset($_SESSION['cart'][$itemId]);

        // Remove from cart table only if user is logged in
        if ($user_id) {
            $deleteQuery = "DELETE FROM cart WHERE user_id = ? AND item_id = ?";
            $deleteStmt = $conn->prepare($deleteQuery);
            $deleteStmt->bind_param("si", $user_id, $itemId);
            $deleteStmt->execute();
        }

        header("Location: menu.php");
        exit();
    }
}

// Get recommended items based on the current cart content
$recommendations = getContentBasedRecommendations($conn, $_SESSION['cart'], 4);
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
        body {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
            background-color: #ffffff;
        }
        .container {
            display: flex;
            gap: 10px;
            padding: 10px;
            max-width: 1300px;
            margin: 0 auto;
        }
        .menu-section {
            flex: 3;
        }
        .menu-items {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
        }
        @media (max-width: 992px) {
            .menu-items {
                grid-template-columns: 1fr;
            }
        }
        .menu-card {
            background: #fff;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 3px 15px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            border: 1px solid #eee;
        }
        .menu-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }
        .menu-card img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-bottom: 3px solid #ff6b6b;
        }
        .menu-card-content {
            padding: 20px;
        }
        .menu-card h3 {
            margin: 0 0 12px;
            font-size: 1.3rem;
            font-weight: 600;
            color: #2d3436;
        }
        .price {
            font-size: 1.3rem;
            font-weight: 700;
            color: #ff6b6b;
            margin: 15px 0;
        }
        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 18px 0;
        }
        .quantity-controls button {
            background: #f8f9fa;
            border: 1px solid #ddd;
            color: #444;
            width: 35px;
            height: 35px;
            border-radius: 8px;
            font-size: 1.1rem;
            transition: all 0.2s ease;
        }
        .quantity-controls button:hover {
            background: #ff6b6b;
            color: white;
            border-color: #ff6b6b;
        }
        .quantity-controls input {
            width: 60px;
            padding: 8px;
            text-align: center;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
        }
        .add-to-cart-btn {
            width: 100%;
            padding: 12px;
            background: #ff6b6b;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
        }
        .add-to-cart-btn:hover {
            background: #ff5252;
            transform: translateY(-2px);
        }
        .categories {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 30px;
        }
        .categories a {
            text-decoration: none;
            padding: 10px 20px;
            background: #f8f9fa;
            color: #666;
            border-radius: 30px;
            font-size: 0.95rem;
            transition: all 0.2s ease;
            border: 1px solid #eee;
        }
        .categories a.active {
            background: #ff6b6b;
            color: white;
            border-color: #ff6b6b;
        }
        .categories a:hover {
            background: #ff6b6b;
            color: white;
        }
        /* Recommendations Section */
        .recommendations-section {
            max-width: 1300px;
            margin: 40px auto 0;
            padding: 0 10px;
        }
        .recommendations-section h2 {
            font-size: 1.8rem;
            color: #2d3436;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <header>
        <?php include 'header.php'; ?>
    </header>
    <div class="container">
        <!-- Menu Section -->
        <div class="menu-section">
            <h2>Menu</h2>
            <div class="categories">
                <a href="menu.php?category=All" class="<?= $categoryFilter === 'All' ? 'active' : '' ?>">All</a>
                <?php foreach ($categories as $category => $subcats): ?>
                    <a href="menu.php?category=<?= urlencode($category) ?>" 
                       class="<?= $categoryFilter === $category ? 'active' : '' ?>">
                        <?= htmlspecialchars($category) ?>
                    </a>
                <?php endforeach; ?>
            </div>
            <!-- Menu Items -->
            <div class="menu-items">
                <?php
                if ($menuResult->num_rows > 0) {
                    while ($row = $menuResult->fetch_assoc()) {
                        ?>
                        <div class="menu-card">
                            <img src="<?= htmlspecialchars($row['img_url']); ?>" alt="<?= htmlspecialchars($row['name']); ?>">
                            <div class="menu-card-content">
                                <h3><?= htmlspecialchars($row['name']); ?></h3>
                                <p class="price">Rs <?= htmlspecialchars($row['price']); ?>
                                    <?php if ($row['unit'] != 'None') echo "<span>" . htmlspecialchars($row['unit']) . "</span>"; ?>
                                </p>
                                <form method="POST" action="">
                                    <div class="quantity-controls">
                                        <button type="button" class="decrement">-</button>
                                        <input type="number" name="quantity" class="quantity" value="1" min="1" max="5">
                                        <button type="button" class="increment">+</button>
                                    </div>
                                    <input type="hidden" name="id" value="<?= $row['id']; ?>">
                                    <input type="hidden" name="name" value="<?= htmlspecialchars($row['name']); ?>">
                                    <input type="hidden" name="price" value="<?= $row['price']; ?>">
                                    <input type="hidden" name="image" value="<?= htmlspecialchars($row['img_url']); ?>">
                                    <button type="submit" name="add_to_cart" class="add-to-cart-btn">Order Now</button>
                                </form>
                            </div>
                        </div>
                        <?php
                    }
                } else {
                    echo "<p>No items available.</p>";
                }
                ?>
            </div>
        </div>
    </div>
    
    <!-- Recommended For You Section (placed below the menu items) -->
    <div class="recommendations-section">
        <h2>Recommended for You</h2>
        <div class="menu-items">
            <?php if (!empty($recommendations)): ?>
                <?php foreach ($recommendations as $item): ?>
                    <div class="menu-card">
                        <img src="<?= htmlspecialchars($item['img_url']); ?>" alt="<?= htmlspecialchars($item['name']); ?>">
                        <div class="menu-card-content">
                            <h3><?= htmlspecialchars($item['name']); ?></h3>
                            <p class="price">Rs <?= htmlspecialchars($item['price']); ?> 
                                <?php if ($item['unit'] != 'None') echo "<span>" . htmlspecialchars($item['unit']) . "</span>"; ?>
                            </p>
                            <form method="POST" action="">
                                <div class="quantity-controls">
                                    <button type="button" class="decrement">-</button>
                                    <input type="number" name="quantity" class="quantity" value="1" min="1" max="5">
                                    <button type="button" class="increment">+</button>
                                </div>
                                <input type="hidden" name="id" value="<?= $item['id']; ?>">
                                <input type="hidden" name="name" value="<?= htmlspecialchars($item['name']); ?>">
                                <input type="hidden" name="price" value="<?= $item['price']; ?>">
                                <input type="hidden" name="image" value="<?= htmlspecialchars($item['img_url']); ?>">
                                <button type="submit" name="add_to_cart" class="add-to-cart-btn">Order Now</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No recommendations available at the moment.</p>
            <?php endif; ?>
        </div>
    </div>
    <script>
document.addEventListener('DOMContentLoaded', function() {
  const badge = document.querySelector('.cart-badge');
  if (badge) {
    badge.classList.add('animate-badge');
    setTimeout(() => {
      badge.classList.remove('animate-badge');
    }, 500);
  }
});
</script>
<?php 
unset($_SESSION['cart_updated']);
} ?>
    <script>
        // Add quantity control functionality
        document.querySelectorAll('.quantity-controls').forEach(controls => {
            const decrement = controls.querySelector('.decrement');
            const increment = controls.querySelector('.increment');
            const quantityInput = controls.querySelector('.quantity');

            decrement.addEventListener('click', () => {
                if (quantityInput.value > 1) {
                    quantityInput.value--;
                }
            });

            increment.addEventListener('click', () => {
                if (quantityInput.value < 5) {
                    quantityInput.value++;
                }
            });
        });
    </script>
    <footer>
        <?php include 'footer.php'; ?>
    </footer>
</body>
</html>
