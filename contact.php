<?php
session_start();

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "food";


$conn = new mysqli($servername, $username, $password, $dbname);


if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $conn->real_escape_string($_POST['name']);
    $email = $conn->real_escape_string($_POST['email']);
    $number = $conn->real_escape_string($_POST['number']);
    $message = $conn->real_escape_string($_POST['message']);

    
    $sql = "INSERT INTO contact_messages (name, email, number, message) VALUES ('$name', '$email', '$number', '$message')";
    
    if ($conn->query($sql) === TRUE) {
        echo "Thank you for contacting us! We will get back to you soon.";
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
    <title>Contact Us</title>
    <style>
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

        .col-md-4 {
            width: 30%;
        }

        .contact-card {
            background: #f9f9f9;
            border: 1px solid #ddd;
            border-radius: 8px;
            text-align: center;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s;
        }

        .contact-card:hover {
            transform: translateY(-5px);
        }

        .contact-card .icon {
            margin-bottom: 10px;
        }

        .contact-card h3 {
            font-size: 1.2rem;
            margin-bottom: 10px;
            color: #333;
        }

        .contact-card a {
            color: #555;
            text-decoration: none;
            display: block;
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
    <header>
        <?php include 'header.php'; ?>
    </header>

    <section id="contact">
        <div class="section__container">
            <div class="section-title">
                <h2>Contact Us</h2>
            </div>
            <div class="contact-info">
                <div class="row">
                    <div class="col-12 col-md-4">
                        <div class="contact-card">
                            <div class="icon">
                                <i class="fa fa-map-marker" style="font-size: 36px; color: #f1c40f;"></i>
                            </div>
                            <h3>Location</h3>
                            <a href="https://goo.gl/maps/Zft7s6gNxbNj4UsaA" target="_blank">Khusibun, Nayabazar, Kathmandu</a>
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <div class="contact-card">
                            <div class="icon">
                                <i class="fa fa-envelope" style="font-size: 36px; color: #f1c40f;"></i>
                            </div>
                            <h3>Email</h3>
                            <a href="mailto:info@prime.edu.np">info@prime.edu.np</a>
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                 <div class="contact-card">
                 <div class="icon">
                              <i class="fa fa-phone" style="font-size: 36px; color: #f1c40f;"></i>
                           </div>
                          <h3>Contact</h3>
                          <div style="display: flex; gap: 10px;">
                            <a href="tel:01-4961690">01-4961690</a>
                               <span>/</span>
                               <a href="tel:01-4970072">01-4970072</a>
                            </div>
  </div>
</div></div>
            <!-- <div class="contact-form">
                <h3>Send Your Message</h3>
                <form id="contactForm" method="post" action="contact.php">
                    <div class="form-group">
                        <label for="name">Your Name <span>*</span></label>
                        <input type="text" id="name" name="name" placeholder="Enter your name"  oninput="this.value = this.value.replace(/[^A-Z a-z]/g, '')" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email Address <span>*</span></label>
                        <input type="email" id="email" name="email" placeholder="Enter your email address" required>
                    </div>
                    <div class="form-group">
                        <label for="number">Mobile Number</label>
                        <input type="number" id="number" name="number" placeholder="01XXXXXXXXX|97XXXXXXXX|98XXXXXXXX">
                    </div>
                    <div class="form-group">
                        <label for="message">Message <span>*</span></label>
                        <textarea id="message" name="message" placeholder="Write your message" required></textarea>
                    </div>
                    <button type="submit" class="btn">Send Message</button>
                </form>
            </div>
        </div> -->
    </section>
    <footer><?php include 'footer.php';?></footer>
</body>
</html>

