<?php
session_start();
$host = "localhost";
$user = "root";
$password = "";
$dbname = "food ";

$conn = new mysqli($host, $user, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (!isset($_SESSION['user_id'])) {
    die("You must be logged in to submit a review. <a href='sign.php'>Login here</a>");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_SESSION['user_id'];
    $menu_item_id = $_POST['menu_item_id'];
    $rating = $_POST['rating'];
    $review = $_POST['review'];

    // Prevent duplicate reviews from the same user on the same menu item
    $check_query = "SELECT * FROM ratings WHERE user_id = ? AND menu_item_id = ?";
    $stmt = $conn->prepare($check_query);
    $stmt->bind_param("ii", $user_id, $menu_item_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 0) {
        $insert_query = "INSERT INTO ratings (user_id, menu_item_id, rating, review) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($insert_query);
        $stmt->bind_param("iiis", $user_id, $menu_item_id, $rating, $review);

        if ($stmt->execute()) {
            echo "Review submitted successfully! <a href='menu.php'>Go back to menu</a>";
        } else {
            echo "Error submitting review.";
        }
    } else {
        echo "You have already reviewed this menu item. <a href='menu.php'>Go back</a>";
    }
}
?>
