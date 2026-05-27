<?php
$host = "localhost";
$username = "root";
$password = "";
$dbname = "food ";

$conn = new mysqli($host, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$sql = "SELECT m.name, m.category, m.price, m.img_url 
        FROM daily_specials d 
        JOIN menu_items m ON d.menu_item_id = m.id 
        WHERE d.day_of_week = DAYNAME(CURDATE())";
    
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    echo "<h2>Today's Specials</h2>";
    while ($row = $result->fetch_assoc()) {
        echo "<div class='menu-item'>";
        echo "<h3>" . htmlspecialchars($row['name']) . "</h3>";
        echo "<p>Category: " . htmlspecialchars($row['category']) . "</p>";
        echo "<p>Price: $" . number_format($row['price'], 2) . "</p>";
        echo "<img src='" . htmlspecialchars($row['img_url']) . "' alt='" . htmlspecialchars($row['name']) . "'>";
        echo "</div>";
    }
} else {
    echo "No specials for today!";
}

$conn->close();
?>
