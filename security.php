<?php
session_start();
include 'adminauth.php';
redirectIfNotAuthenticated();

$host = "localhost";
$username = "root";
$password = "";
$dbname = "food ";

$conn = new mysqli($host, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (isset($_POST['action'], $_POST['id'], $_POST['csrf_token']) && $_POST['csrf_token'] === $_SESSION['csrf_token']) {
    $action = $_POST['action'];
    $order_id = (int)$_POST['id'];

    // Validate the action
    if (in_array($action, ['Pending', 'Completed', 'Cancelled','Preparing','Accepted'])) {
        $update_sql = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $update_sql->bind_param("si", $action, $order_id);

        if ($update_sql->execute()) {
            $_SESSION['message'] = "Order status updated successfully.";
        } else {
            $_SESSION['message'] = "Error updating order: " . $conn->error;
        }
        $update_sql->close();
    } else {
        $_SESSION['message'] = "Invalid action.";
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

$sql = "SELECT name FROM categories";
$result = $conn->query($sql);
$menu_sql = "SELECT * FROM menu_items";
$menu = $conn->query($menu_sql);



$total_order = "SELECT COUNT(*) AS total FROM orders";
$total_order_result = $conn->query($total_order);
$total_orders = $total_order_result->fetch_assoc()['total'];

$status_counts_query = "SELECT status, COUNT(*) AS count FROM `orders` GROUP BY status";
$status_counts_result = $conn->query($status_counts_query);

// Initialize the status counts with default values
$status_counts = ['Completed' => 0, 'Cancelled' => 0, 'Pending' => 0,'Preparing'=>0,'Accepted'=>0];

// Populate the status counts with actual data from the query result
while ($row = $status_counts_result->fetch_assoc()) {
    $status_counts[$row['status']] = $row['count'];
}


// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="styles.css">
     <script type="text/javascript">
        function preventback(){
            window.history.forward()};
            setTimeout("preventback()",0);
            window.onunload=function(){null;}
        
    </script>
    <style type="text/css">

        .total-bookings-card {
            cursor: pointer;
            padding: 20px;
            background-color: #333;
            color: #fff;
            border-radius: 8px;
            transition: background-color 0.3s;
        }
        .total-bookings-card:hover {
            background-color: #444;
        }
        .status-info {
            display: none;
            margin-top: 10px;
            color: #9dd;
        }
         body {
            display: flex;
            min-height: 100vh;
            margin: 0;
        }
        aside {
            min-height: 100vh;
            background-color: #333;
            color: #fff;
            padding: 20px;
        }
        aside h3 {
            margin-bottom: 20px;
        }
        .nav-link {
            color: #fff;
            margin-bottom: 10px;
            transition: color 0.3s;
        }
        .nav-link:hover {
            color: #00b4d8;
        }
        .tab-content {
            padding: 20px;
        }

    </style>
    
</head>
<body>
    <div class="wrapper">
      
        <aside id="sidebar" class="js-sidebar" class="col-3">
            <div class="h-100">
                <div class="sidebar-logo"><a href="#">Zayka</a></div>
                 <nav class="nav flex-column">
                 <a href="#reservations" class="nav-link" data-bs-toggle="tab">Manage Orders</a>
            <a href="#manageuser" class="nav-link" data-bs-toggle="tab">Manage Users</a>
            <a href="#addMenu" class="nav-link" data-bs-toggle="tab">Add Menu</a>
            <a href="#viewMenu" class="nav-link" data-bs-toggle="tab">View/Delete Menu</a>
          
          
        </nav>
            </div>
        </aside>

        <!-- Main Content -->
        <div class="main">
            <nav class="navbar navbar-expand px-3 border-bottom">
                <button class="btn" id="sidebar-toggle" type="button"><span class="navbar-toggler-icon"></span></button>
                <div class="navbar-collapse">
                    <ul class="navbar-nav ms-auto">
                        <li class="nav-item dropdown">
                            <a href="#" class="nav-link" data-bs-toggle="dropdown">
                                <img src="photos/profile.jpg" class="avatar img-fluid rounded" alt="Admin Profile">
                            </a>
                            <div class="dropdown-menu dropdown-menu-end">
                                <a href="#" class="dropdown-item">Profile</a>
                                <a href="logout.html" class="dropdown-item">Logout</a>
                            </div>
                        </li>
                    </ul>
                </div>
            </nav>

            <main class="content px-3 py-2">
                <div class="container-fluid">
                    <div class="mb-3">
                        <h4>Admin Dashboard</h4>
                    </div>
                    <div class="row">
                        <div class="col-12 col-md-6 d-flex">
                            <div class="card flex-fill border-0 illustration">
                                <div class="card-body p-0 d-flex flex-fill">
                                    <div class="row g-0 w-100">
                                        <div class="col-6">
                                            <div class="p-3 m-1">
                                                <h4>Welcome Back, Admin</h4>
                                                <p class="mb-0">Admin Dashboard, Zayka</p>
                                            </div>
                                        </div>
                                        <div class="col-6 align-self-end text-end">
                                            <img src="image/customer-support.jpg" class="img-fluid illustration-img" alt="">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- Total Bookings Card -->
                        <div class="col-12 col-md-6">
                            <div class="total-bookings-card" onclick="toggleStatusInfo()">
                                <h2><?= $total_orders ?></h2>
                                <p>Total Bookings</p>
                                <p class="text-success">All Time</p>
                                <div id="statusInfo" class="status-info">
                                   <p>Confirmed: <?= $status_counts['Confirmed'] ?></p>
                                    <p>Cancelled: <?= $status_counts['Cancelled'] ?></p>
                                    <p>Pending: <?= $status_counts['Pending'] ?></p>
                                    <p>Preparing: <?= $status_counts['Preparing'] ?></p>
                                    <p>Accepted: <?= $status_counts['Accepted'] ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Display success/error messages -->
                    <?php if (!empty($_SESSION['message'])) : ?>
                        <div class="alert alert-success"><?= htmlspecialchars($_SESSION['message']) ?></div>
                        <?php unset($_SESSION['message']); ?>
                    <?php endif; ?>

                    <!-- Reservations Management Table -->
                     <main class="col-9 tab-content">
        <!-- Manage Reservations Section -->
        <div class="tab-pane fade" id="reservations">
        <h3>Manage Orders</h3>
    <?php
    // Fetch all orders from the database
    $order_sql = "SELECT * FROM orders";
    $order_result = $conn->query($order_sql);
    ?>

    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-info">
            <?= $_SESSION['message']; ?>
            <?php unset($_SESSION['message']); ?>
        </div>
    <?php endif; ?>

    <table class="table table-striped">
        <thead>
            <tr>
                <th>ID</th>
                <th>User ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Total Price</th>
                <th>Payment Method</th>
                <th>Status</th>
                <th>Time of Day</th>
                <th>Created At</th>
                <th>Quantity</th>
                <th>Menu Item</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($order_result->num_rows > 0): ?>
                <?php while ($order = $order_result->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($order['id']) ?></td>
                        <td><?= htmlspecialchars($order['user_id']) ?></td>
                        <td><?= htmlspecialchars($order['name']) ?></td>
                        <td><?= htmlspecialchars($order['email']) ?></td>
                        <td>Rs <?= number_format($order['total_price'], 2) ?></td>
                        <td><?= htmlspecialchars($order['payment_method']) ?></td>
                        <td><?= htmlspecialchars($order['status']) ?></td>
                        <td><?= htmlspecialchars($order['time_of_day']) ?></td>
                        <td><?= htmlspecialchars($order['created_at']) ?></td>
                        <td><?= htmlspecialchars($order['quantity']) ?></td>
                        <td><?= htmlspecialchars($order['menu_item']) ?></td>
                        <td>
                            <!-- Form to update order status -->
                            <form method="post" action="" style="display: inline;">
                                <input type="hidden" name="id" value="<?= htmlspecialchars($order['id']) ?>">
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                <select name="action" class="form-select form-select-sm" onchange="this.form.submit()">
                                    <option value="Pending" <?= $order['status'] === 'Pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="Accepted" <?= $order['status'] === 'Accepted' ? 'selected' : '' ?>>Accepted</option>
                                    <option value="Preparing" <?= $order['status'] === 'Preparing' ? 'selected' : '' ?>>Preparing</option>
                                    <option value="Completed" <?= $order['status'] === 'Completed' ? 'selected' : '' ?>>Completed</option>
                                    <option value="Cancelled" <?= $order['status'] === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                    
                                    
                                </select>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="12" class="text-center">No orders found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Add Menu Section -->
<div class="tab-pane fade" id="addMenu">
    <h3>Add Menu Item</h3>
    <form action="addmenu.php" method="POST" enctype="multipart/form-data">
        <div class="mb-3">
            <label for="itemName" class="form-label">Item Name</label>
            <input type="text" pattern="[A-Z a-z]*" class="form-control" id="itemName" name="name" oninput="this.value = this.value.replace(/[^A-Z a-z]/g, '')" max="20" required>
        </div>

        <div class="mb-3">
            <label for="category" class="form-label">Category</label>
            <select class="form-control" id="category" name="category" required>
                <option value="">Select Category</option>
                <?php
                if ($result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        echo "<option value='" . htmlspecialchars($row['name']) . "'>" . htmlspecialchars($row['name']) . "</option>";
                    }
                } else {
                    echo "<option value=''>No Categories Found</option>";
                }
                ?>
            </select>
        </div>

        <div class="mb-3">
            <label for="price" class="form-label">Price</label>
            <input type="number" step="0.01" class="form-control" id="price" name="price" min="1" max="5000" required>
        </div>

        <div class="mb-3">
            <label for="unit" class="form-label">Unit</label>
            <select class="form-control" id="unit" name="unit" required>
                <option value="">Select Unit</option>
                <option value="Plate">Plate</option>
                <option value="Bowl">Bowl</option>
                <option value="Piece">Piece</option>
                <option value="Cup">Cup</option>
                <option value="Packet">Packet</option>
                
            </select>
        </div>

        <div class="mb-3">
            <label for="menuImage" class="form-label">Menu Image</label>
            <input type="file" class="form-control" id="menuImage" name="image" accept="image/*" required>
        </div>

        <button type="submit" class="btn btn-primary">Add Menu Item</button>
    </form>
</div>

        <!-- View/Delete Menu Section -->
<div class="tab-pane fade" id="viewMenu">
<h3>View/Delete/Update Menu Items</h3>
    <table class="table table-striped">
        <thead>
            <tr>
                <th>ID</th>
                <th>Item Name</th>
                <th>Category</th>
                <th>Price</th>
                <th>Unit</th> 
                <th>Day of Week</th>
                <th>Quantity</th>
                <th>Image</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($menu->num_rows > 0): ?>
                <?php while ($menu_items = $menu->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($menu_items['id']) ?></td>
                        <td><?= htmlspecialchars($menu_items['name']) ?></td>
                        <td><?= htmlspecialchars($menu_items['category']) ?></td>
                        <td>Rs <?= number_format($menu_items['price'], 2) ?></td>
                        <td><?= htmlspecialchars($menu_items['unit']) ?></td> <!-- Display Unit -->
                        <td><?= htmlspecialchars($menu_items['day_of_week']) ?></td>
                        <td><?= htmlspecialchars($menu_items['Quantity']) ?></td>
                        <td>
                            <img src="<?= htmlspecialchars($menu_items['img_url']) ?>" alt="Menu Image" style="width: 100px; height: auto;">
                        </td>
                        <td>
                            <!-- Update Button -->
                            <button class="btn btn-primary btn-sm" onclick="toggleUpdateSection(<?= htmlspecialchars($menu_items['id']) ?>)">Update</button>

                            <!-- Delete Button -->
                            <form method="post" action="deletemenu.php" style="display: inline;">
                                <input type="hidden" name="id" value="<?= htmlspecialchars($menu_items['id']) ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        </td>
                    </tr>

                    <!-- Update Section -->
                    <tr id="updateRow-<?= htmlspecialchars($menu_items['id']) ?>" style="display: none; background-color: #f9f9f9;">
                        <td colspan="9">
                            <form method="post" action="updatemenu.php" enctype="multipart/form-data">
                                <input type="hidden" name="id" value="<?= htmlspecialchars($menu_items['id']) ?>">
                                <div class="row">
                                    <div class="col-md-2">
                                        <input type="text" name="name" value="<?= htmlspecialchars($menu_items['name']) ?>" class="form-control" oninput="this.value = this.value.replace(/[^A-Za-z ]/g, '')" required>
                                    </div>
                                    <div class="col-md-2">
                                        <select class="form-control" name="category" required>
                                            <option value="Momo" <?= $menu_items['category'] == 'Momo' ? 'selected' : '' ?>>Momo</option>
                                            <option value="Chowmin" <?= $menu_items['category'] == 'Chowmin' ? 'selected' : '' ?>>Chowmin</option>
                                            <option value="Pizza" <?= $menu_items['category'] == 'Pizza' ? 'selected' : '' ?>>Pizza</option>
                                            <option value="Bakery" <?= $menu_items['category'] == 'Bakery' ? 'selected' : '' ?>>Bakery</option>
                                            <option value="Beverages" <?= $menu_items['category'] == 'Beverages' ? 'selected' : '' ?>>Beverages</option>
                                            <option value="Snacks" <?= $menu_items['category'] == 'Snacks' ? 'selected' : '' ?>>Snacks</option>
                                            <option value="Thukpa" <?= $menu_items['category'] == 'Thukpa' ? 'selected' : '' ?>>Thukpa</option>
                                            <option value="Fried Rice" <?= $menu_items['category'] == 'Fried Rice' ? 'selected' : '' ?>>Fried Rice</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <input type="number" step="0.01" name="price" value="<?= htmlspecialchars($menu_items['price']) ?>" class="form-control" min="1" max="5000" required>
                                    </div>
                                    <div class="col-md-2">
                                        <select class="form-control" name="unit" required>
                                            <option value="Plate" <?= $menu_items['unit'] == 'Plate' ? 'selected' : '' ?>>Plate</option>
                                            <option value="Bowl" <?= $menu_items['unit'] == 'Bowl' ? 'selected' : '' ?>>Bowl</option>
                                            <option value="Piece" <?= $menu_items['unit'] == 'Piece' ? 'selected' : '' ?>>Piece</option>
                                            <option value="Cup" <?= $menu_items['unit'] == 'Cup' ? 'selected' : '' ?>>Cup</option>
                                            <option value="Packet" <?= $menu_items['unit'] == 'Packet' ? 'selected' : '' ?>>Packet</option>
                                            <option value="Slice" <?= $menu_items['unit'] == 'Slice' ? 'selected' : '' ?>>Slice</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <input type="number" name="Quantity" value="<?= htmlspecialchars($menu_items['Quantity']) ?>" class="form-control" min="1" required>
                                    </div>
                                    <div class="col-md-2">
                                        <input type="text" name="day_of_week" value="<?= htmlspecialchars($menu_items['day_of_week']) ?>" class="form-control" required>
                                    </div>
                                    <div class="col-md-2">
                                        <input type="file" name="image" class="form-control">
                                    </div>
                                </div>
                                <div class="mt-2">
                                    <button type="submit" name="update" class="btn btn-success">Save</button>
                                    <button type="button" class="btn btn-secondary" onclick="toggleUpdateSection(<?= htmlspecialchars($menu_items['id']) ?>)">Cancel</button>
                                </div>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="9" class="text-center">No menu items found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>


    </main>
   
<script>
    function toggleUpdateSection(id) {
        var row = document.getElementById('updateRow-' + id);
        if (row.style.display === 'none' || row.style.display === '') {
            row.style.display = 'table-row';
        } else {
            row.style.display = 'none';
        }
    }
</script>



    
    <script type="text/javascript">
    function toggleEnlarge(image) {
    image.classList.toggle('enlarged');
}
</script>
    <script>
        function toggleStatusInfo() {
            const statusInfo = document.getElementById('statusInfo');
            statusInfo.style.display = statusInfo.style.display === 'none' || statusInfo.style.display === '' ? 'block' : 'none';
        }
    </script>
     <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="scripts.js"></script>
<script>
function toggleUpdateSection(id) {
    // Select the specific update row by ID
    const updateRow = document.getElementById(`updateRow-${id}`);
    
    // Get all rows starting with "updateRow-" to hide others
    const allUpdateRows = document.querySelectorAll('[id^="updateRow-"]');

    allUpdateRows.forEach(row => {
        if (row.id === `updateRow-${id}`) {
            // Toggle visibility of the selected row
            row.style.display = row.style.display === 'table-row' ? 'none' : 'table-row';
        } else {
            // Ensure all other rows are hidden
            row.style.display = 'none';
        }
    });
}
</script>


</body>
</html>