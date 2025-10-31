<?php
include 'dbCon.php';
session_start();

// Initialize cart if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle search query
$search_query = '';
$results = [];
$has_results = false;
$category_results = [];

if (isset($_GET['q'])) {
    $search_query = trim($_GET['q']);
    
    if (!empty($search_query)) {
        // Prepare search query with wildcards
        $search_term = "%{$search_query}%";
        
        // Search in menu_items table (name and unit)
        $search_sql = "SELECT * FROM menu_items 
                      WHERE name LIKE ? OR unit LIKE ?
                      ORDER BY name ASC";
        
        $stmt = $conn->prepare($search_sql);
        $stmt->bind_param("ss", $search_term, $search_term);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $has_results = true;
            while ($row = $result->fetch_assoc()) {
                $results[] = $row;
            }
        }
        $stmt->close();
        
        // Search for categories and get their products
        $category_sql = "SELECT c.id, c.name, 
                         (SELECT COUNT(*) FROM menu_items WHERE category = c.name) as product_count
                         FROM categories c 
                         WHERE c.name LIKE ?";
        
        $stmt = $conn->prepare($category_sql);
        $stmt->bind_param("s", $search_term);
        $stmt->execute();
        $category_result = $stmt->get_result();
        
        if ($category_result->num_rows > 0) {
            while ($category = $category_result->fetch_assoc()) {
                // Get products for this category
                $products_sql = "SELECT * FROM menu_items WHERE category = ?";
                $products_stmt = $conn->prepare($products_sql);
                $products_stmt->bind_param("s", $category['name']);
                $products_stmt->execute();
                $products_result = $products_stmt->get_result();
                
                if ($products_result->num_rows > 0) {
                    $has_results = true;
                    while ($product = $products_result->fetch_assoc()) {
                        $category_results[] = $product;
                    }
                }
                $products_stmt->close();
            }
        }
        $stmt->close();
        
        // Merge both results arrays
        $results = array_merge($results, $category_results);
    }
}

// Handle adding items to cart
if (isset($_POST['add_to_cart'])) {
    $item_id = (int)$_POST['item_id'];
    $quantity = (int)$_POST['quantity'];
    
    // Validate quantity
    if ($quantity < 1) {
        $_SESSION['item_errors'] = "Quantity must be at least 1";
        header("Location: search.php?q=" . urlencode($search_query));
        exit();
    }

    // Get item details from database
    $item_query = "SELECT * FROM menu_items WHERE id = ?";
    $stmt = $conn->prepare($item_query);
    $stmt->bind_param("i", $item_id);
    $stmt->execute();
    $item_result = $stmt->get_result();
    
    if ($item_result->num_rows > 0) {
        $item = $item_result->fetch_assoc();
        
        // Check stock availability
        if (isset($item['Quantity']) && $item['Quantity'] >= $quantity) {
            // Initialize cart item if not exists
            if (!isset($_SESSION['cart'][$item_id])) {
                $_SESSION['cart'][$item_id] = [
                    'name' => $item['name'],
                    'price' => $item['price'],
                    'quantity' => 0,
                    'image' => $item['img_url']
                ];
            }
            
            // Update quantity
            $_SESSION['cart'][$item_id]['quantity'] += $quantity;
            
            // Set success message
            $_SESSION['item_success'] = $item['name'] . " added to cart!";
            
            // Update stock in database
            $new_quantity = $item['Quantity'] - $quantity;
            $update_query = "UPDATE menu_items SET Quantity = ? WHERE id = ?";
            $update_stmt = $conn->prepare($update_query);
            $update_stmt->bind_param("ii", $new_quantity, $item_id);
            $update_stmt->execute();
            
        } else {
            $_SESSION['item_errors'] = "Sorry, " . $item['name'] . " is out of stock or insufficient quantity available.";
        }
    } else {
        $_SESSION['item_errors'] = "Item not found.";
    }
    
    // Redirect to prevent form resubmission
    header("Location: search.php?q=" . urlencode($search_query));
    exit();
}

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Results - <?php echo htmlspecialchars($search_query); ?> | Kimchikart</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/remixicon/fonts/remixicon.css" rel="stylesheet">
    <style>
        /* Reuse the same styles from index.php */
        :root {
            --primary: #000000;
            --secondary: #f3f3f3;
            --dark: #2c3e50;
            --light: #ffffff;
            --success: #2ecc71;
            --text-color: #333333;
            --border-color: #e1e1e1;
            --accent: #ff4d4d;
        }
        
        body {
            font-family: 'Helvetica Neue', Arial, sans-serif;
            margin: 0;
            padding: 0;
            color: var(--text-color);
            background-color: var(--light);
            line-height: 1.6;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
        }
        
        /* Search Header */
        .search-header {
            padding: 60px 0 30px;
            text-align: center;
        }
        
        .search-header h1 {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 15px;
        }
        
        .search-query {
            color: var(--accent);
            font-weight: 700;
        }
        
        .results-count {
            font-size: 18px;
            color: #666;
        }
        
        /* Category Results */
        .category-title {
            font-size: 24px;
            font-weight: 600;
            margin: 40px 0 20px;
            text-align: center;
            color: var(--primary);
        }
        
        /* Product Grid - Same as index.php */
        .product-grid {
            padding: 40px 0 80px;
        }
        
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 30px;
        }
        
        .product-card {
            background: var(--light);
            border-radius: 8px;
            overflow: hidden;
            transition: all 0.3s ease;
            position: relative;
        }
        
        .product-card:hover {
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            transform: translateY(-5px);
        }
        
        .product-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            background-color: var(--accent);
            color: white;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 600;
            z-index: 2;
        }
        
        .product-image {
            position: relative;
            overflow: hidden;
            height: 300px;
        }
        
        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        
        .product-card:hover .product-image img {
            transform: scale(1.05);
        }
        
        .product-info {
            padding: 20px;
            text-align: center;
        }
        
        .product-title {
            font-size: 18px;
            margin-bottom: 8px;
            font-weight: 600;
        }
        
        .product-category {
            font-size: 14px;
            color: #666;
            margin-bottom: 8px;
        }
        
        .product-price {
            font-size: 20px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 15px;
        }
        
        .add-to-cart-form {
            margin-top: 15px;
        }
        
        .quantity-controls {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
        }
        
        .quantity-controls input {
            width: 60px;
            padding: 8px;
            text-align: center;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            margin: 0 10px;
        }
        
        .add-to-cart-btn {
            width: 100%;
            padding: 12px;
            background-color: var(--accent);
            color: var(--light);
            border: none;
            border-radius: 4px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .add-to-cart-btn:hover {
            background-color: #e63939;
        }
        
        .add-to-cart-btn:disabled {
            background-color: #ccc;
            cursor: not-allowed;
        }
        
        /* No Results */
        .no-results {
            text-align: center;
            padding: 60px 0;
        }
        
        .no-results h2 {
            font-size: 24px;
            margin-bottom: 20px;
        }
        
        .no-results p {
            font-size: 18px;
            margin-bottom: 30px;
        }
        
        .back-to-menu {
            display: inline-block;
            padding: 12px 30px;
            background-color: var(--primary);
            color: var(--light);
            text-decoration: none;
            border-radius: 4px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .back-to-menu:hover {
            background-color: #333;
        }
        
        /* Notification - Same as index.php */
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 25px;
            border-radius: 4px;
            color: white;
            font-weight: 500;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            z-index: 1000;
            animation: slideIn 0.3s ease-out, fadeOut 0.5s ease-in 4.5s forwards;
        }
        
        .success-notification {
            background-color: var(--success);
        }
        
        .error-notification {
            background-color: #e74c3c;
        }
        
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        @keyframes fadeOut {
            to { opacity: 0; }
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .search-header {
                padding: 40px 0 20px;
            }
            
            .search-header h1 {
                font-size: 28px;
            }
            
            .grid {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
                gap: 20px;
            }
        }
        
        @media (max-width: 480px) {
            .search-header {
                padding: 30px 0 15px;
            }
            
            .search-header h1 {
                font-size: 24px;
            }
            
            .grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <!-- Search Header -->
    <section class="search-header">
        <div class="container">
            <h1>Search Results for: <span class="search-query"><?php echo htmlspecialchars($search_query); ?></span></h1>
            <p class="results-count">
                <?php 
                if (!empty($search_query)) {
                    echo $has_results ? count($results) . " results found" : "No results found";
                } else {
                    echo "Please enter a search term";
                }
                ?>
            </p>
        </div>
    </section>

    <!-- Product Grid -->
    <?php if ($has_results): ?>
    <section class="product-grid">
        <div class="container">
            <?php if (!empty($category_results)): ?>
                <h2 class="category-title">Products in Category: <?php echo htmlspecialchars($search_query); ?></h2>
            <?php endif; ?>
            
            <div class="grid">
                <?php foreach($results as $item): ?>
                    <div class="product-card">
                        <?php if($item['Quantity'] < 5 && $item['Quantity'] > 0): ?>
                            <div class="product-badge">Low Stock</div>
                        <?php endif; ?>
                        <div class="product-image">
                            <img src="<?php echo htmlspecialchars($item['img_url'] ?? 'assets/images/menu/default.jpg'); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                        </div>
                        <div class="product-info">
                            <h3 class="product-title"><?php echo htmlspecialchars($item['name']); ?></h3>
                            <?php if (!empty($item['category'])): ?>
                                <div class="product-category">Category: <?php echo htmlspecialchars($item['category']); ?></div>
                            <?php endif; ?>
                            <div class="product-price">$<?php echo number_format($item['price'], 2); ?></div>
                            <form method="POST" action="" class="add-to-cart-form">
                                <?php if ($item['Quantity'] > 0): ?>
                                    <div class="quantity-controls">
                                        <input type="number" name="quantity" value="1" min="1" max="<?php echo htmlspecialchars($item['Quantity']); ?>">
                                    </div>
                                    <p style="font-size: 14px; margin-bottom: 15px;">Available: <?php echo htmlspecialchars($item['Quantity']); ?></p>
                                    <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                    <input type="hidden" name="name" value="<?php echo htmlspecialchars($item['name']); ?>">
                                    <input type="hidden" name="price" value="<?php echo $item['price']; ?>">
                                    <input type="hidden" name="image" value="<?php echo htmlspecialchars($item['img_url']); ?>">
                                    <button type="submit" name="add_to_cart" class="add-to-cart-btn">Add to Cart</button>
                                <?php else: ?>
                                    <p style="color: #e74c3c; margin-bottom: 15px;">Out of Stock</p>
                                    <button type="button" class="add-to-cart-btn" disabled>Add to Cart</button>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php elseif (!empty($search_query)): ?>
    <section class="no-results">
        <div class="container">
            <h2>No products found for "<?php echo htmlspecialchars($search_query); ?>"</h2>
            <p>Try searching for something else or browse our menu</p>
            <a href="index.php" class="back-to-menu">Back to Menu</a>
        </div>
    </section>
    <?php endif; ?>

    <?php include 'footer.php'; ?>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Show notification function
            function showNotification(message, type) {
                // Remove any existing notifications first
                const existing = document.querySelector('.notification');
                if (existing) existing.remove();
                
                const notification = document.createElement('div');
                notification.className = `notification ${type}-notification`;
                notification.textContent = message;
                document.body.appendChild(notification);
                
                setTimeout(() => {
                    notification.remove();
                }, 3000);
            }

            // Check for session messages
            <?php if (isset($_SESSION['item_success'])): ?>
                showNotification("<?php echo $_SESSION['item_success']; ?>", 'success');
                <?php unset($_SESSION['item_success']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['item_errors'])): ?>
                showNotification("<?php echo $_SESSION['item_errors']; ?>", 'error');
                <?php unset($_SESSION['item_errors']); ?>
            <?php endif; ?>
        });
    </script>
</body>
</html>