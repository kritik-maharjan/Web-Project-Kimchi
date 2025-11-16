<?php
include 'adminpanel/dbCon.php';
session_start();

// Initialize cart if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle adding items to cart
if (isset($_POST['add_to_cart'])) {
    $item_id = (int)$_POST['item_id'];
    $quantity = (int)$_POST['quantity'];
    
    // Validate quantity
    if ($quantity < 1) {
        $_SESSION['item_errors'] = "Quantity must be at least 1";
        header("Location: index.php");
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
            
            // Update stock in database (optional)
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
    header("Location: index.php");
    exit();
}

// Fetch data for the page
$categories_query = "SELECT * FROM categories";
$categories_result = mysqli_query($conn, $categories_query);
$categories = [];
if ($categories_result) {
    while ($row = mysqli_fetch_assoc($categories_result)) {
        $categories[] = $row;
    }
}

$menu_query = "SELECT * FROM menu_items ORDER BY id DESC LIMIT 8";
$menu_result = mysqli_query($conn, $menu_query);
$menu_items = [];
if ($menu_result) {
    while ($row = mysqli_fetch_assoc($menu_result)) {
        $menu_items[] = $row;
    }
}

$testimonials_query = "SELECT feedback.*, users.name FROM feedback JOIN users ON feedback.user_id = users.id ORDER BY id DESC LIMIT 3";
$testimonials_result = mysqli_query($conn, $testimonials_query);
$testimonials = [];
if ($testimonials_result) {
    while ($row = mysqli_fetch_assoc($testimonials_result)) {
        $testimonials[] = $row;
    }
}

$page_sql = "SELECT name, image FROM pages LIMIT 1";
$page_result = $conn->query($page_sql);
$page_data = $page_result->fetch_assoc();

mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="keywords" content="Korean food, kimchi, Buldak, Korean delivery, authentic Korean">
    <title><?php echo htmlspecialchars($page_data['name'] ?? 'Kimchikart'); ?> - Authentic Korean Food Delivery</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/remixicon/fonts/remixicon.css" rel="stylesheet">
    <script async src="https://www.googletagmanager.com/gtag/js?id=GA_MEASUREMENT_ID"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());
      gtag('config', 'GA_MEASUREMENT_ID');
    </script>
    <style>
        :root {
            --primary: #000000;
            --secondary: #f3f3f3;
            --dark: #2c3e50;
            --light: #ffffff;
            --success: #2ecc71;
            --text-color: #333333;
            --border-color: #e1e1e1;
            --accent: #ff4d4d; /* Added accent color for Shopify-like feel */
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
        
        /* Shopify-like Hero Section */
        .hero {
            padding: 120px 0;
            text-align: center;
            background-color: var(--secondary);
            position: relative;
            background-size: cover;
            background-position: center;
        }
        
        .hero-content {
            max-width: 800px;
            margin: 0 auto;
            position: relative;
            z-index: 2;
        }
        
        .hero h1 {
            font-size: 48px;
            font-weight: 700;
            margin-bottom: 20px;
            color: var(--primary);
            line-height: 1.2;
        }
        
        .hero p {
            font-size: 20px;
            max-width: 600px;
            margin: 0 auto 40px;
            color: var(--text-color);
        }
        
        .hero-actions {
            display: flex;
            justify-content: center;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .hero-btn {
            display: inline-block;
            padding: 14px 32px;
            background-color: var(--accent);
            color: var(--light);
            text-decoration: none;
            border-radius: 4px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }
        
        .hero-btn.secondary {
            background-color: transparent;
            color: var(--primary);
            border: 1px solid var(--primary);
        }
        
        .hero-btn:hover {
            background-color: #e63939;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .hero-btn.secondary:hover {
            background-color: rgba(0,0,0,0.05);
        }
        
        /* Search Form */
        .search-form {
            max-width: 500px;
            margin: 30px auto 0;
            position: relative;
        }
        
        .search-input {
            width: 100%;
            padding: 14px 20px;
            border: 1px solid var(--border-color);
            border-radius: 4px;
            font-size: 16px;
            padding-right: 50px;
        }
        
        .search-button {
            position: absolute;
            right: 5px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--primary);
            font-size: 20px;
            cursor: pointer;
            padding: 5px 10px;
        }
        
        /* Product Grid - Shopify Style */
        .product-grid {
            padding: 80px 0;
        }
        
        .section-title {
            text-align: center;
            margin-bottom: 50px;
        }
        
        .section-title h2 {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 15px;
            color: var(--primary);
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
        
        /* Testimonials */
        .testimonials {
            padding: 80px 0;
            background-color: var(--secondary);
        }
        
        .testimonial-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 30px;
        }
        
        .testimonial-card {
            background: var(--light);
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .testimonial-text {
            font-style: italic;
            margin-bottom: 20px;
            font-size: 16px;
            line-height: 1.7;
        }
        
        .testimonial-author {
            display: flex;
            align-items: center;
        }
        
        .testimonial-author img {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            margin-right: 15px;
            object-fit: cover;
        }
        
        .author-name {
            font-weight: 600;
        }
        
        /* Notification */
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
            .hero {
                padding: 100px 0;
            }
            
            .hero h1 {
                font-size: 36px;
            }
            
            .hero p {
                font-size: 18px;
            }
            
            .grid {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
                gap: 20px;
            }
        }
        
        @media (max-width: 480px) {
            .hero {
                padding: 80px 0;
            }
            
            .hero h1 {
                font-size: 28px;
            }
            
            .hero p {
                font-size: 16px;
            }
            
            .hero-actions {
                flex-direction: column;
                align-items: center;
            }
            
            .hero-btn {
                width: 100%;
                max-width: 300px;
            }
            
            .grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <!-- Hero Section -->
    <section class="hero" style="background-image: linear-gradient(rgba(255,255,255,0.9), rgba(255,255,255,0.9)), url('assets/images/hero-bg.jpg');">
        <div class="container">
            <img src="uploads/a.jpg"/>
            <div class="hero-content">
                
                <h1>Authentic Korean Food Delivered</h1>
                <p>Discover the rich flavors of Korea with our premium selection of traditional dishes made with authentic ingredients.</p>
                
                <div class="hero-actions">
                    <a href="#products" class="hero-btn">Shop Now</a>
                    <a href="#products" class="hero-btn secondary">View Product</a>
                </div>
                
                <form class="search-form" action="search.php" method="GET">
                    <input type="text" name="q" class="search-input" placeholder="Search for dishes..." aria-label="Search">
                    <button type="submit" class="search-button">
                        <i class="ri-search-line"></i>
                    </button>
                </form>
            </div>
        </div>
    </section>

    <!-- Product Grid -->
    <section class="product-grid" id="products">
        <div class="container">
            <div class="section-title">
                <h2>Our Menu</h2>
                <p>Explore our selection of authentic Korean dishes</p>
            </div>
            <div class="grid">
                <?php if(!empty($menu_items)): ?>
                    <?php foreach($menu_items as $item): ?>
                        <div class="product-card">
                            <?php if($item['Quantity'] < 5 && $item['Quantity'] > 0): ?>
                                <div class="product-badge">Low Stock</div>
                            <?php endif; ?>
                            <div class="product-image">
                                <img src="<?php echo htmlspecialchars($item['img_url'] ?? 'assets/images/menu/default.jpg'); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                            </div>
                            <div class="product-info">
                                <h3 class="product-title"><?php echo htmlspecialchars($item['name']); ?></h3>
                                <div class="product-price">Rs<?php echo number_format($item['price'], 2); ?></div>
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
                <?php else: ?>
                    <p>No menu items found.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Testimonials -->
    <section class="testimonials">
        <div class="container">
            <div class="section-title">
                <h2>What Our Customers Say</h2>
                <p>Hear from people who love our products</p>
            </div>
            <div class="testimonial-grid">
                <?php if(!empty($testimonials)): ?>
                    <?php foreach($testimonials as $testimonial): ?>
                        <div class="testimonial-card">
                            <p class="testimonial-text">"<?php echo htmlspecialchars($testimonial['feedback']); ?>"</p>
                            <div class="testimonial-author">
                                <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($testimonial['name']); ?>&background=random" alt="<?php echo htmlspecialchars($testimonial['name']); ?>">
                                <div>
                                    <div class="author-name"><?php echo htmlspecialchars($testimonial['name']); ?></div>
                                    <div>Happy Customer</div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No testimonials found.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>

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