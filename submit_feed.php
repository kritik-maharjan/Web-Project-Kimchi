<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: sign.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    include 'db_connection.php'; // Include your database connection file

    $user_id = $_SESSION['user_id'];
    $name = $_SESSION['user_name'];
    $email = $_SESSION['user_email'];
    $message = htmlspecialchars($_POST['message']);

    $sql = "INSERT INTO feedback (user_id, name, email, message) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isss", $user_id, $name, $email, $message);

    if ($stmt->execute()) {
        echo "<p>Thank you for your feedback!</p>";
        echo "<a href='feedback.php'>View Feedback</a>";
    } else {
        echo "<p>Failed to submit feedback. Please try again.</p>";
    }

    $stmt->close();
    $conn->close();
}
?>
