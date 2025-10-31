<?php
$message = ''; // Initialize message variable

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
    $phone = $_POST['phone'];
    $address = $_POST['address'];

    // Validate phone number (Nepali format: must start with 97 or 98 and have 10 digits)
    if (!preg_match('/^9[78]\d{8}$/', $phone)) {
        $message = 'Invalid Nepali phone number. Must start with 97 or 98 and have 10 digits.';
    } else {
        $conn = new mysqli('localhost', 'root', '', 'food');

        if ($conn->connect_error) {
            die("Connection failed: " . $conn->connect_error);
        }

        // Check if phone number already exists
        $check_phone = $conn->prepare("SELECT id FROM users WHERE phone = ?");
        $check_phone->bind_param("s", $phone);
        $check_phone->execute();
        $check_phone->store_result();

        if ($check_phone->num_rows > 0) {
            $message = 'This phone number is already registered. Please use a different one.';
        } else {
            // Insert new user (no role, but added address)
            $stmt = $conn->prepare("INSERT INTO users (name, email, password, phone, address) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $name, $email, $password, $phone, $address);

            if ($stmt->execute()) {
                $message = 'Registration successful! Please log in.';
            } else {
                $message = 'Error: ' . $stmt->error;
            }

            $stmt->close();
        }

        $check_phone->close();
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f0f8ff; margin: 0; padding: 0; }
        .container { max-width: 400px; margin: 50px auto; padding: 20px; background: #fff; border-radius: 8px; box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2); }
        h2 { text-align: center; color: darkblue; }
        input, textarea { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ccc; border-radius: 4px; }
        button { width: 100%; padding: 10px; background-color: darkblue; color: #fff; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background-color: darkblue; }
        .message { text-align: center; margin-bottom: 10px; padding: 10px; border-radius: 4px; color: #fff; }
        .error { background-color: #ff4d4d; }
        .success { background-color: #4caf50; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Register</h2>
        <?php if ($message): ?>
            <div class="message <?php echo (strpos($message, 'successful') !== false) ? 'success' : 'error'; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        <form method="POST">
            <input type="text" name="name" placeholder="Full Name" oninput="this.value = this.value.replace(/[^A-Z a-z]/g, '')" required>
            
            <input type="email" name="email" placeholder="Email"
                pattern="^(?=[^@]*[a-zA-Z])[^@]+@[^@]+\.[a-zA-Z]{2,}$"
                title="Email must contain at least one letter before the @ symbol." required>

            <input type="password" name="password" placeholder="Password" required>

            <input type="text" name="phone" placeholder="Phone (e.g., 9800000000 or 9700000000)" required>

            <textarea name="address" placeholder="Address" required></textarea>

            <button type="submit">Register</button>
        </form>
        <div class="register-link">
            <p>Already have an account? <a href="sign.php">Login here</a></p>
        </div>
    </div>
</body>
</html>
