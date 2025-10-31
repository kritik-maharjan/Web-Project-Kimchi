<?php 
include 'dbCon.php'; 
session_start();

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['name'], $_POST['email'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);

    $current_time = new DateTime();

    $stmt = $conn->prepare("SELECT id, time_of_day FROM orders WHERE name = ? AND email = ?");
    if ($stmt === false) {
        $message = 'Error preparing statement: ' . htmlspecialchars($conn->error);
    } else {
        $stmt->bind_param("ss", $name, $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $stmt->bind_result($id, $time_of_day);
            $stmt->fetch();

            $order_time = new DateTime($time_of_day);
            $interval = $order_time->getTimestamp() - $current_time->getTimestamp();
            $minutes_difference = $interval / 60; // Convert to minutes

            if ($minutes_difference >= 10) { // Check if at least 10 minutes before order time
                $delete_stmt = $conn->prepare("DELETE FROM orders WHERE id = ?");
                if ($delete_stmt === false) {
                    $message = 'Error preparing delete statement: ' . htmlspecialchars($conn->error);
                } else {
                    $delete_stmt->bind_param("i", $id);
                    if ($delete_stmt->execute()) {
                        $message = "Your order has been successfully canceled.";
                    } else {
                        $message = "Error canceling order.";
                    }
                    $delete_stmt->close();
                }
            } else {
                $message = "You can only cancel at least 10 minutes before the order time.";
            }
        } else {
            $message = "No order found with the provided name and email.";
        }

        $stmt->close();
    }

    $conn->close();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cancel Order</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f3f4f6;
            margin: 0;
            padding: 20px;
        }
        .cancel-form {
            max-width: 600px;
            margin: auto;
            padding: 20px;
            border: 1px solid #ccc;
            border-radius: 5px;
            background-color: #ffffff;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        .cancel-form h2 {
            margin-bottom: 20px;
            text-align: center;
            color: #333;
        }
        .cancel-form label {
            display: block;
            margin: 10px 0 5px;
            font-weight: bold;
            color: #555;
        }
        .cancel-form input[type="text"],
        .cancel-form input[type="email"] {
            width: 100%;
            padding: 10px;
            margin: 5px 0 15px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 16px;
        }
        .cancel-form input[type="submit"] {
            width: 100%;
            background-color: #f57c00;
            color: white;
            border: none;
            padding: 15px;
            text-transform: uppercase;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            border-radius: 5px;
        }
        .cancel-form input[type="submit"]:hover {
            background-color: #e67e22;
        }
        .message {
            margin-top: 15px;
            font-size: 16px;
            font-weight: bold;
            text-align: center;
            color: #333;
        }
        .return-link {
            text-align: center;
            margin-top: 20px;
        }
        .return-link a {
            font-size: 1.2rem;
            color: #f57c00;
            text-decoration: none;
        }
        .return-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="cancel-form">
        <h2>Cancel Your Order</h2>
        <form action="" method="POST">
            <label for="name"> Name:</label>
            <input type="text" id="name" name="name" placeholder="Enter your name" required>

            <label for="email">Email Address:</label>
            <input type="email" id="email" name="email" placeholder="Enter your email" required>

            <input type="submit" name="cancel" value="Cancel Order">
        </form>

        <?php if (!empty($message)): ?>
            <p class="message"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>
    </div>

    <div class="return-link">
        <a href="index.php">&larr; Return to Home</a>
    </div>
</body>
</html>
