<?php
session_start();
include 'auth.php';
redirectIfNotAuthenticated();
include 'dbCon.php';

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Ensure the user is authenticated and retrieve their user ID
$user_id = $_SESSION['user_id']; // Assuming user_id is stored in the session

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $conn->real_escape_string($_POST['name']);
    $feedback = $conn->real_escape_string($_POST['feedback']);

    // Insert data into the feedback table, including the user_id
    $sql = "INSERT INTO feedback (name, feedback, user_id) VALUES ('$name', '$feedback', '$user_id')";
    
    if ($conn->query($sql) === TRUE) {
        echo "Thank you for your feedback! We will get back to you soon.";
    } else {
        echo "Error: " . $sql . "<br>" . $conn->error;
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Let Us Know What You Think</title> 
    <style>
        /* Your CSS styles */
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
        }

        .section__container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .section-title h2 {
            text-align: center;
            font-size: 2rem;
            margin-bottom: 20px;
            color: #333;
        }

        .contact-info {
            margin-bottom: 40px;
        }

        .row {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
        }

        .col-12 {
            width: 100%;
            margin-bottom: 20px;
        }

        .contact-form {
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .contact-form .form-group {
            margin-bottom: 15px;
        }

        .contact-form label {
            font-weight: bold;
            display: block;
            margin-bottom: 5px;
            color: #333;
        }

        .contact-form input,
        .contact-form textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 1rem;
        }

        .contact-form input:focus,
        .contact-form textarea:focus {
            outline: none;
            border-color: #f1c40f;
            box-shadow: 0 0 5px rgba(241, 196, 15, 0.5);
        }

        .contact-form .btn {
            background: #f1c40f;
            border: none;
            padding: 10px 20px;
            color: #fff;
            font-size: 1rem;
            border-radius: 4px;
            cursor: pointer;
        }

        .contact-form .btn:hover {
            background: #d4a017;
        }
    </style>
</head>
<body>
    <header>
        <?php include 'header.php'; ?>
    </header>

    <section id="contact">
        <div class="section__container">
            <div class="section-title">
                <h2>Let Us Know What You Think</h2> 
            </div>
            <div class="contact-info">
                <div class="row">
                    <div class="col-12">
                        <!-- Contact Form -->
                        <div class="contact-form">
                            <h3>Send Your Feedback</h3>
                            <form id="contactForm" method="post" action="feedback.php">
                                <div class="form-group">
                                    <label for="name">Your Name </label>
                                    <input type="text" id="name" name="name" placeholder="Enter your name" oninput="this.value = this.value.replace(/[^A-Z a-z]/g, '')" required>
                                </div>
                                <div class="form-group">
                                    <label for="feedback">Your Feedback</label>
                                    <textarea id="feedback" name="feedback" placeholder="Enter your feedback" maxlength="200" required></textarea>
                                </div>
                                <button type="submit" class="btn">Send Feedback</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer><?php include 'footer.php';?></footer>
</body>
</html>
