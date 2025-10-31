<?php
session_start();
include 'auth.php';
redirectIfNotAuthenticated();
$host = "localhost";
$user = "root";
$password = "";
$dbname = "food ";

$conn = new mysqli($host, $user, $password, $dbname); 

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$sql = "SELECT * FROM menu_items";
$result = $conn->query($sql);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restaurant Menu</title>
    <link
        href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Zilla+Slab&display=swap"
        rel="stylesheet"
    />
    <style>
            * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            background-color: #f1f5f8;
            font-family: "Zilla Slab", serif;
        }

        h2 {
            word-spacing: 30px;
            font-family: "Great Vibes", cursive;
            font-size: 3rem;
            text-align: center;
            color: #ff6a23;
            padding-top: 50px;
        }

        footer > h2 {
            font-family: "Great Vibes", cursive;
            font-size: 2rem;
            text-align: center;
            color: #964b29;
        }

        .btn-container {
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 40px 0;
        }

        .btn-cat {
            padding: 0.7rem 1.2rem;
            cursor: pointer;
            margin: 0 15px;
            border: 1px solid black;
            font-size: 1rem;
            border-radius: 5px;
            transition: all 0.3s ease-in-out;
        }

        .btn-cat:hover,
        .btn-cat.active_btn {
            background-color: #ff6a23;
            color: #fff;
        }

        .menu_items_container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            grid-gap: 20px;
            margin: 20px;
        }

        .img_cards {
            border: 1px solid red;
            box-shadow: 0px 4px 8px rgba(0, 0, 0, 0.2);
            text-align: center;
            padding: 15px;
            border-radius: 10px;
        }

        .img_cards img {
            display: block;
            width: 100%;
            height: 200px;
            object-fit: cover;
            margin-bottom: 15px;
            transition: transform 0.3s ease-in-out;
            cursor: pointer;
        }

        .img_cards img.enlarged {
            transform: scale(1.5);
            z-index: 1000;
        }

        .img_cards .price {
            color: #e00a00;
            font-size: 1.5rem;
        }

        footer {
            margin-top: 50px;
            text-align: center;
            padding: 20px 0;
            background-color: #f1f5f8;
        }

        @media (max-width: 520px) {
            .menu_items_container {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
<header>
    <?php include 'header.php'; ?>
</header>
<h2>RESTAURANT MENU</h2>

<div class="btn-container">
    <button type="button" class="btn-cat" data-id="all">ALL DISHES</button>
    <button type="button" class="btn-cat" data-id="Lunch">LUNCH</button>
    <button type="button" class="btn-cat" data-id="Drinks">DRINKS</button>
    <button type="button" class="btn-cat" data-id="Snacks">SNACKS</button>
    <button type="button" class="btn-cat" data-id="Dessert">DESSERT</button>
</div>

<div id="menuItemsContainer" class="menu_items_container">
    <?php
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            if ($row["price"] >= 0) {
                echo '<div class="img_cards" data-category="' . htmlspecialchars($row["category"]) . '">';
                echo '<img src="' . htmlspecialchars($row["img_url"]) . '" alt="' . htmlspecialchars($row["name"]) . '">';
                echo '<p class="price">Rs ' . htmlspecialchars($row["price"]) . '</p>';
                echo '<p>' . htmlspecialchars($row["name"]) . '</p>';
                echo '<form action="addtocart.php" method="POST">';
                echo '<input type="hidden" name="id" value="' . htmlspecialchars($row["id"]) . '">';
                echo '<input type="hidden" name="name" value="' . htmlspecialchars($row["name"]) . '">';
                echo '<input type="hidden" name="price" value="' . htmlspecialchars($row["price"]) . '">';
                echo '<button type="submit" name="add_to_cart">Add to Cart</button>';
                echo '</form>';
                echo '</div>';
            } else {
                echo "<p>Invalid price for item: " . htmlspecialchars($row["name"]) . "</p>";
            }
        }
    } else {
        echo "<p>No menu items found.</p>";
    }
    ?>
</div>

<footer>
    <div class="return-link">
        <a href="index.php" style="display: block; text-align: center; font-size: 1.2rem; color: #ff6a23; margin-bottom: 20px;">&larr; Return to Home</a>
    </div>
    <h2>Thank You for Visiting</h2>
</footer>

<script>
     document.querySelectorAll('.img_cards img').forEach(img => {
            img.addEventListener('click', () => {
                img.classList.toggle('enlarged');
            });
        });

        document.querySelectorAll('.btn-cat').forEach(button => {
            button.addEventListener('click', () => {
                const category = button.getAttribute('data-id');
                document.querySelectorAll('.img_cards').forEach(item => {
                    item.style.display = (category === 'all' || item.getAttribute('data-category') === category) ? 'block' : 'none';
                });
            });
        });
</script>
</body>
</html>

<?php
$conn->close();
?>
