<?php
session_start();
include 'dbCon.php';
$message = ''; // Initialize message variable

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Prepare SQL query to fetch user data
    $stmt = $conn->prepare("SELECT id, password, address FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->bind_result($id, $hashed_password, $address);

    if ($stmt->fetch() && password_verify($password, $hashed_password)) {
        $_SESSION['user_id'] = $id;
        $_SESSION['address'] = $address;

        // Check if there's a redirect URL
        if (isset($_GET['redirect'])) {
            header('Location: ' . $_GET['redirect']);
            exit;
        } else {
            header('Location: index.php');
            exit;
        }
    } else {
        $message = 'Invalid email or password.';
    }

    $stmt->close();
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - KIMCHIKART</title>
    <style>
        body { 
            font-family: 'Noto Sans KR', Arial, sans-serif; 
            background-color: #f8f9fa; 
            margin: 0; 
            padding: 0;
            color: #333;
        }
        .container { 
            max-width: 400px; 
            margin: 50px auto; 
            padding: 30px; 
            background: #fff; 
            border-radius: 12px; 
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1); 
        }
        h2 { 
            text-align: center; 
            color: #E31B23; 
            margin-bottom: 20px;
            font-weight: 700;
        }
        input { 
            width: 100%; 
            padding: 12px 15px; 
            margin: 10px 0; 
            border: 1px solid #ddd; 
            border-radius: 6px; 
            font-size: 16px;
            transition: all 0.3s;
        }
        input:focus {
            border-color: #E31B23;
            outline: none;
            box-shadow: 0 0 0 3px rgba(227, 27, 35, 0.1);
        }
        button { 
            width: 100%; 
            padding: 12px; 
            background: linear-gradient(135deg, #E31B23 0%, #FF6B6B 100%);
            color: #fff; 
            border: none; 
            border-radius: 6px; 
            cursor: pointer; 
            font-size: 16px;
            font-weight: 600;
            margin-top: 10px;
            transition: all 0.3s;
        }
        button:hover { 
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(227, 27, 35, 0.3);
        }
        .message { 
            text-align: center; 
            margin-bottom: 20px; 
            padding: 12px; 
            border-radius: 6px; 
            color: #fff;
            font-weight: 500;
        }
        .error { 
            background: linear-gradient(135deg, #ff4d4d 0%, #ff8a8a 100%);
        }
        .success { 
            background: linear-gradient(135deg, #4caf50 0%, #81c784 100%);
        }
        .register-link { 
            text-align: center; 
            margin-top: 20px; 
            color: #666;
        }
        .register-link a { 
            color: #E31B23; 
            text-decoration: none;
            font-weight: 600;
        }
        .register-link a:hover { 
            text-decoration: underline;
        }
        .forgot-password {
            text-align: right;
            margin-top: 5px;
        }
        .forgot-password a {
            color: #666;
            font-size: 14px;
            text-decoration: none;
        }
        .forgot-password a:hover {
            color: #E31B23;
            text-decoration: underline;
        }
    </style>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+KR:wght@400;500;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="container">
        <h2>Login</h2>
        <?php if ($message): ?>
            <div class="message error"><?php echo $message; ?></div>
        <?php endif; ?>
        <form method="POST">
            <input type="email" name="email" placeholder="Email" 
                   pattern="^(?=[^@]*[a-zA-Z])[^@]+@[^@]+\.[a-zA-Z]{2,}$"
                   title="Email must contain at least one letter before the @ symbol." required>
            
            <input type="password" name="password" placeholder="Password" required>
            
            <div class="forgot-password">
                <a href="forgot-password.php">Forgot password?</a>
            </div>
            
            <button type="submit">Login</button>
        </form>
        <div class="register-link">
            <p>Don't have an account? <a href="register.php">Register here</a></p>
        </div>
    </div>
</body>
</html>