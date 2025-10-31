<?php
session_start();
include 'dbCon.php';

if(isset($_SESSION['order_id'])) {
    // Connect to the database and retrieve the order details using the order id
     $order_id = $_SESSION['order_id'];
 }

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Order Confirmation</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <style>
    body { background-color: #f8f9fa; }
    .confirmation-container {
      margin: 50px auto;
      padding: 30px;
      max-width: 600px;
      background: #fff;
      border-radius: 8px;
      box-shadow: 0 2px 5px rgba(0,0,0,0.1);
      text-align: center;
    }
  </style>
</head>
<body>
  <div class="confirmation-container">
    <h1>Thank You for Your Order!</h1>
    <p>Your payment has been successfully processed and your order has been placed.</p>
    <!-- You can display more details if available -->
    <!-- Example: Order ID, Order Summary, etc. -->
    <!-- <p>Your Order ID: <?php //echo htmlspecialchars($order_id); ?></p> -->
    <a href="index.php" class="btn btn-primary mt-3">Return to Home</a>
  </div>
</body>
</html>
