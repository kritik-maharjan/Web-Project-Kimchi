<?php
session_start();
include 'header.php'; // Include header

// Database Connection
$host = "localhost";
$user = "root";
$password = "";
$database = "project"; // Change to your database name
$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch menu items
$sql = "SELECT * FROM menu_items";
$result = $conn->query($sql);

// Add to Cart Logic
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["add_to_cart"])) {
    $id = $_POST["id"];
    $name = $_POST["name"];
    $price = $_POST["price"];
    $img_url = $_POST["img_url"];

    if (!isset($_SESSION["cart"])) {
        $_SESSION["cart"] = [];
    }

    $found = false;
    foreach ($_SESSION["cart"] as &$item) {
        if ($item["id"] == $id) {
            $item["quantity"] += 1;
            $found = true;
            break;
        }
    }

    if (!$found) {
        $_SESSION["cart"][] = [
            "id" => $id,
            "name" => $name,
            "price" => $price,
            "img_url" => $img_url,
            "quantity" => 1
        ];
    }
}

// Remove item from cart
if (isset($_GET["remove"])) {
    $remove_index = $_GET["remove"];
    unset($_SESSION["cart"][$remove_index]);
    $_SESSION["cart"] = array_values($_SESSION["cart"]);
}

// Update quantity
if (isset($_GET["update_quantity"])) {
    $index = $_GET["index"];
    $action = $_GET["action"];

    if ($action == "increase") {
        $_SESSION["cart"][$index]["quantity"] += 1;
    } elseif ($action == "decrease") {
        if ($_SESSION["cart"][$index]["quantity"] > 1) {
            $_SESSION["cart"][$index]["quantity"] -= 1;
        } else {
            unset($_SESSION["cart"][$index]);
            $_SESSION["cart"] = array_values($_SESSION["cart"]);
        }
    }
    header("Location: b.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title> Menu</title>
    
    <style>

       
        /* Apply universal box-sizing for consistent layout */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

/* Header Styling */
.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #f8dede;
    padding: 15px 50px;
    width: 100%;
}

.navbar {
    display: flex;
    gap: 20px;
}

.navbar a {
    text-decoration: none;
    color: black;
    font-weight: bold;
}

.logout-btn {
    background-color: darkblue;
    color: white;
    padding: 10px 20px;
    border-radius: 20px;
    border: none;
    cursor: pointer;
}

/* Main container */
.container {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    width: 90%;
    margin: 20px auto;
    gap: 20px;
}

/* Sidebar Categories */
.categories {
    width: 20%;
    background-color: orange;
    padding: 15px;
    border-radius: 10px;
    text-align: center;
}

.categories button {
    display: block;
    width: 100%;
    margin: 5px 0;
    padding: 10px;
    border: none;
    cursor: pointer;
    background: #ff9800;
    color: white;
    font-size: 16px;
}

/* Menu Section */
.menu {
    width: 55%;
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 20px;
}

.menu-item {
    width: 200px;
    text-align: center;
    border: 2px solid #ddd;
    border-radius: 10px;
    padding: 10px;
    background-color: white;
    box-shadow: 2px 2px 10px rgba(0, 0, 0, 0.1);
}

.menu-item img {
    width: 100%;
    height: auto;
    border-radius: 10px;
}

.menu-item button {
    margin-top: 10px;
    background: #ff9800;
    color: white;
    padding: 10px;
    border: none;
    cursor: pointer;
    border-radius: 5px;
}

/* Cart Section */
.cart {
    width: 25%;
    background-color: #f8f8f8;
    padding: 15px;
    border-radius: 10px;
}

.cart table {
    width: 100%;
    text-align: center;
}

.cart table th,
.cart table td {
    padding: 10px;
    border-bottom: 1px solid #ddd;
}

/* Responsive Design */
@media (max-width: 1024px) {
    .container {
        flex-direction: column;
        align-items: center;
    }

    .categories,
    .menu,
    .cart {
        width: 100%;
        text-align: center;
    }

    .menu {
        justify-content: center;
    }
}

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            border: 1px solid black;
            padding: 5px;
            text-align: center;
        }
        .quantity-btn {
            padding: 5px;
            background: #007bff;
            color: white;
            border: none;
            cursor: pointer;
        }
    </style>
</head>
<body>

    <div class="container">
        <!-- Left Side: Category List -->
        <div class="category-section">
            <h2>Categories</h2>
            <ul>
                <li onclick="filterMenu('all')">All</li>
                <li onclick="filterMenu('Dinner')">Dinner</li>
                <li onclick="filterMenu('Lunch')">Lunch</li>
                <li onclick="filterMenu('Drinks')">Drinks</li>
                <li onclick="filterMenu('Starter')">Starter</li>
                <li onclick="filterMenu('Dessert')">Dessert</li>
            </ul>
        </div>

        <!-- Center: Menu Items -->
        <div class="menu-section">
            <h1 class="menu-title">Our Menu</h1>
            <div class="menu-container">
                <?php while ($row = $result->fetch_assoc()): ?>
                    <div class="menu-item" data-category="<?php echo $row['category']; ?>">
                        <img src="<?php echo $row['img_url']; ?>" alt="<?php echo $row['name']; ?>" class="menu-image" onclick="enlargeImage(this)">
                        <h2><?php echo $row['name']; ?></h2>
                        <p class="price">Rs<?php echo $row['price']; ?></p>
                        <form method="POST">
                            <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                            <input type="hidden" name="name" value="<?php echo $row['name']; ?>">
                            <input type="hidden" name="price" value="<?php echo $row['price']; ?>">
                            <input type="hidden" name="img_url" value="<?php echo $row['img_url']; ?>">
                            <button type="submit" name="add_to_cart">Order</button>
                        </form>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>

        <!-- Right Side: Cart Section -->
        <div class="cart-section">
            <h2>Your Cart 🛒</h2>
            <?php if (!empty($_SESSION["cart"])): ?>
                <table>
                    <tr>
                        <th>Item</th>
                        <th>Qty</th>
                        <th>Price</th>
                        <th>Action</th>
                    </tr>
                    <?php foreach ($_SESSION["cart"] as $index => $item): ?>
                        <tr>
                            <td><?php echo $item["name"]; ?></td>
                            <td>
                                <a href="b.php?update_quantity&index=<?php echo $index; ?>&action=decrease">➖</a>
                                <?php echo $item["quantity"]; ?>
                                <a href="b.php?update_quantity&index=<?php echo $index; ?>&action=increase">➕</a>
                            </td>
                            <td>Rs<?php echo $item["price"] * $item["quantity"]; ?></td>
                            <td><a href="b.php?remove=<?php echo $index; ?>">❌</a></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            <?php else: ?>
                <p>Cart is empty.</p>
            <?php endif; ?>
        </div>
    </div>

<?php include 'footer.php'; ?>
</body>
</html>  