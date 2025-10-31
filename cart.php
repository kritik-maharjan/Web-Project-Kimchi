<?php
session_start();
include 'dbCon.php';

if (!isset($_SESSION['cart']) || count($_SESSION['cart']) === 0) {
    echo "<h2>Your cart is empty</h2><a href='index.php'>Back to shop</a>";
    exit();
}

// Handle remove
if (isset($_POST['remove'])) {
    $id = $_POST['remove'];
    unset($_SESSION['cart'][$id]);
    header("Location: cart.php");
    exit();
}

// Handle quantity update
if (isset($_POST['update'])) {
    foreach ($_POST['quantities'] as $id => $qty) {
        $_SESSION['cart'][$id] = max(1, intval($qty));
    }
    header("Location: cart.php");
    exit();
}

$ids = implode(",", array_keys($_SESSION['cart']));
$items = $conn->query("SELECT * FROM menu_items WHERE id IN ($ids)");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Kimchikart | Cart</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<h1>Your Cart</h1>
<form method="POST">
<table>
    <tr>
        <th>Item</th>
        <th>Price</th>
        <th>Qty</th>
        <th>Total</th>
        <th>Action</th>
    </tr>
    <?php
    $grand_total = 0;
    while ($item = $items->fetch_assoc()):
        $id = $item['id'];
        $qty = $_SESSION['cart'][$id];
        $total = $item['price'] * $qty;
        $grand_total += $total;
    ?>
    <tr>
        <td><?php echo $item['name']; ?></td>
        <td>Rs <?php echo $item['price']; ?></td>
        <td><input type="number" name="quantities[<?php echo $id; ?>]" value="<?php echo $qty; ?>" min="1"></td>
        <td>Rs <?php echo number_format($total, 2); ?></td>
        <td>
            <form method="POST" style="display:inline;">
                <button type="submit" name="remove" value="<?php echo $id; ?>">Remove</button>
            </form>
        </td>
    </tr>
    <?php endwhile; ?>
</table>
<p><strong>Total: Rs <?php echo number_format($grand_total, 2); ?></strong></p>
<button type="submit" name="update">Update Cart</button>
</form>
<a href="index.php">← Continue Shopping</a>
<!-- Optional: <a href="checkout.php">Proceed to Checkout</a> -->
</body>
</html>
