<?php

session_name('admin_session');
session_start();

include 'adminauth.php';
redirectIfNotAuthenticated();
include 'dbCon.php';
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Add this right before your menu query
if (!$conn->select_db("food")) {
    die("Database selection failed: " . $conn->error);
}
if (isset($_SESSION['admin_email'])) {
    $admin = $_SESSION['admin_email'];
} else {
    $admin = '';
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
// Add this query to fetch categories
$category_sql = "SELECT id,name FROM categories";
$category = $conn->query($category_sql);
$sql = "SELECT id,name FROM categories";
$result = $conn->query($sql);
$menu_sql = "SELECT * FROM menu_items";
$menu = $conn->query($menu_sql);
$pages_sql = "SELECT * FROM pages";
$pages_result = $conn->query($pages_sql);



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
$activeTab = $_GET['tab'] ?? 'dashboard';


// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_page'])) {
    $id = intval($_POST['id']);
    $name = $_POST['name'];
    $address = $_POST['address'];

    $image = '';
    if (!empty($_FILES['image']['name'])) {
        $image = basename($_FILES['image']['name']);
        move_uploaded_file($_FILES['image']['tmp_name'], "photos/$image");

        $stmt = $conn->prepare("UPDATE pages SET name = ?, address = ?, image = ? WHERE id = ?");
        $stmt->bind_param("sssi", $name, $address, $image, $id);
    } else {
        $stmt = $conn->prepare("UPDATE pages SET name = ?, address = ? WHERE id = ?");
        $stmt->bind_param("ssi", $name, $address, $id);
    }

    if ($stmt->execute()) {
        $success = "Page updated successfully!";
    } else {
        $error = "Failed to update page.";
    }
}
?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="min.css">
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css">
      <link rel="stylesheet" href=" https://cdn.datatables.net/2.2.2/css/dataTables.dataTables.css">
   <link rel="stylesheet" href="https://cdn.datatables.net/buttons/3.2.2/css/buttons.dataTables.css">
    <!-- datatable  -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
  <!-- Tempusdominus Bootstrap 4 -->
  <link rel="stylesheet" href="plugins/tempusdominus-bootstrap-4/css/tempusdominus-bootstrap-4.min.css">
  <!-- iCheck -->
  <link rel="stylesheet" href="plugins/icheck-bootstrap/icheck-bootstrap.min.css">
  <!-- JQVMap -->
  <link rel="stylesheet" href="plugins/jqvmap/jqvmap.min.css">
  <!-- Theme style -->
  <link rel="stylesheet" href="dist/css/adminlte.min.css">
  <!-- DataTables -->
<link rel="stylesheet" href="plugins/datatables-bs4/css/dataTables.bootstrap4.min.css">
<link rel="stylesheet" href="plugins/datatables-responsive/css/responsive.bootstrap4.min.css">
<link rel="stylesheet" href="plugins/datatables-buttons/css/buttons.bootstrap4.min.css">
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="min.js"></script>
     <script type="text/javascript">
        function preventback(){
            window.history.forward()};
            setTimeout("preventback()",0);
            window.onunload=function(){null;}
        
    </script>
    <style type="text/css">
#sidebar {
    max-width: 210px; /* Reduced from 264px */
    min-width: 210px; /* Reduced from 264px */
    background: var(--bs-light);
    transition: all 0.35s ease-in-out;
    color: black;
}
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
            color: black;
            margin-bottom: 10px;
            transition: color 0.3s;
        }
        .nav-link:hover {
            color: #00b4d8;
        }
        .tab-content {
            padding: 20px;
        }
.sidebar-logo a{
    color: #333;
}

    .tab-pane {
        padding: 10px; /* Adjust padding for smaller screens */
        width: 100%;   /* Ensure it takes full width on small screens */
        height: auto;  /* Make the height adapt for smaller screens */
    }


    body {
      font-family: Arial, sans-serif;
      padding: 20px;
    }
    .filters {
      margin-bottom: 20px;
    }
    .filters input, .filters select {
      margin-right: 10px;
      padding: 5px;
    }
    table {
      margin-top: 20px;
    }
    footer {
    background-color: #333;
    color: white;
    text-align: center;
    padding: 20px;
    margin-top: 20px;
}

#lowStockNotification {
    animation: fadeIn 0.5s ease-in-out;
}


@media screen and (max-width: 768px) {
    #ordersTable {
        font-size: 14px; /* Slightly smaller text for small devices */
    }
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

#lowStockNotification:hover {
    background-color: #ff5252 !important;
    transform: scale(1.02);
    box-shadow: 0 4px 15px rgba(0,0,0,0.3);
}
/* Add this to your style section */
#ordersTable th, #ordersTable td {
    padding: 4px 8px; /* Reduce padding to save space */
    font-size: 0.85rem; /* Slightly smaller font */
    white-space: nowrap; /* Prevent text wrapping */
}

#ordersTable {
    width: 100% !important; /* Ensure table uses all available space */
    table-layout: auto; /* Allow columns to adjust */
}

/* Make the orders tab container slightly wider */
#orders {
    width: 170%; /* Adjusted from 190% */
}
@media (max-width: 768px) {
    #sidebar {
        max-width: 160px;
        min-width: 160px;
    }
    
    #ordersTable th, #ordersTable td {
        font-size: 0.75rem;
        padding: 3px 5px;
    }
    
    #orders {
        width: 180%; /* Give more space on small screens */
    }
}

    </style>
    
</head>
<body>
    <div class="wrapper">
      
        <!-- Sidebar -->
        <aside id="sidebar" class="js-sidebar col-3">
            <div class="h-100">
                <div class="sidebar-logo"><a href="#">Canteen</a></div>
                <nav class="nav flex-column">
                    <a href="#dashboard" class="nav-link active" data-bs-toggle="tab">Dashboard</a>
                    <a href="#orders" class="nav-link" data-bs-toggle="tab">Manage Orders</a>
                    <a href="#manageuser" class="nav-link" data-bs-toggle="tab">Manage Users</a>
                    <a href="#addMenu" class="nav-link" data-bs-toggle="tab">Add Menu</a>
                    <a href="#viewMenu" class="nav-link" data-bs-toggle="tab">View/Delete Menu</a>
                    <a href="#category" class="nav-link" data-bs-toggle="tab">Manage Category</a>
                    <a href="#managePayments" class="nav-link" data-bs-toggle="tab">Manage Payments</a>
                    <a href="#setting" class="nav-link" data-bs-toggle="tab">Settings</a>
                </nav>
            </div>
        </aside>

       

    <!-- Bootstrap JS  -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
</body>


        <!-- Main Content -->
        <div class="main">
            <nav class="navbar navbar-expand px-3 border-bottom">
                <button class="btn" id="sidebar-toggle" type="button"><span class="navbar-toggler-icon"></span></button>
                <div class="navbar-collapse">
                    <ul class="navbar-nav ms-auto">
                        <li class="nav-item dropdown">  
                                <a href="logout.php" class="dropdown-item">Logout</a>
                          
                        </li>
                        
                    </ul>
                </div>
            </nav>

            <main class="col-9 tab-content">
    <!-- Dashboard Tab -->
    <div class="tab-pane fade <?= ($activeTab === 'dashboard') ? 'show active' : '' ?>" id="dashboard" style="position: relative; width: 140%; height: 100vh; overflow: hidden;">
    <h3>Dashboard</h3>
   
    <iframe id="dashboardIframe" src="verify_payment.php" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: none;"></iframe>
</div>


                    <!-- Display success/error messages -->
                    <?php if (!empty($_SESSION['message'])) : ?>
                        <div class="alert alert-success"><?= htmlspecialchars($_SESSION['message']) ?></div>
                        <?php unset($_SESSION['message']); ?>
                    <?php endif; ?>

                    
                     <main class="col-9 tab-content">
                    
   


<!-- Manage Orders Section -->
<div class="tab-pane fade <?= ($activeTab === 'orders') ? 'show active' : '' ?>" id="orders" style="overflow-x: auto; width: 190%;">
    <h3>Manage Orders</h3>
    <?php
    $order_sql = "SELECT * FROM orders";
    $order_result = $conn->query($order_sql);
    ?>

    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-info">
            <?= $_SESSION['message']; ?>
            <?php unset($_SESSION['message']); ?>
        </div>
    <?php endif; ?>
    
     <table class="table table-striped" id="ordersTable">
        <thead>
            <tr>
                <th>ID</th>
                <th>User ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Total Price</th>
                <th>Status</th>
                <th>Actions</th>
                <th>Address</th> 
                <th>Created At</th>
                <th>Quantity</th>
                <th>Menu Item</th>
                <th>Payment Method</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($order_result->num_rows > 0): ?>
                <?php while ($order = $order_result->fetch_assoc()): ?>
                    <?php $is_completed = $order['status'] === 'Completed'; ?>
                    <tr>
                        <td><?= htmlspecialchars($order['id']) ?></td>
                        <td><?= htmlspecialchars($order['user_id']) ?></td>
                        <td><?= htmlspecialchars($order['name']) ?></td>
                        <td><?= htmlspecialchars($order['email']) ?></td>
                        <td>Rs <?= number_format($order['total_price'], 2) ?></td>
                        <td><?= htmlspecialchars($order['status']) ?></td>
                        <td>
                            <?php if (!$is_completed): ?>
                                <form method="post" action="updateorderstatus.php" style="display: inline;">
                                    <input type="hidden" name="id" value="<?= htmlspecialchars($order['id']) ?>">
                                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                    <select name="action" class="form-select form-select-sm" data-id="<?= htmlspecialchars($order['id']) ?>" onchange="updateOrderStatus(this)">
                                        <option value="Pending" <?= $order['status'] === 'Pending' ? 'selected' : '' ?>>Pending</option>
                                        <option value="Accepted" <?= $order['status'] === 'Accepted' ? 'selected' : '' ?>>Accepted</option>
                                        <option value="Preparing" <?= $order['status'] === 'Preparing' ? 'selected' : '' ?>>Preparing</option>
                                        <option value="Completed" <?= $order['status'] === 'Completed' ? 'selected' : '' ?>>Completed</option>
                                        <option value="Cancelled" <?= $order['status'] === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                    </select>
                                </form>
                            <?php else: ?>
                                <span class="text-muted">Completed</span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($order['address']) ?></td> 
                        <td><?= htmlspecialchars($order['created_at']) ?></td>
                        <td><?= htmlspecialchars($order['quantity']) ?></td>
                        <td><?= htmlspecialchars($order['menu_item']) ?></td>
                        <td><?= htmlspecialchars($order['payment_method']) ?></td>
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

<script>
function updateOrderStatus(select) {
    const id = select.getAttribute('data-id');
    const status = select.value;
    const csrf_token = '<?= $_SESSION['csrf_token'] ?>';

    fetch('updateorderstatus.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${id}&action=${encodeURIComponent(status)}&csrf_token=${csrf_token}`
    })
    .then(res => res.json())
    .then(data => {
        const messageDiv = document.getElementById('orderStatusMessage');
        let alertClass = 'alert-info';
        if (data.status === 'success') alertClass = 'alert-success';
        else if (data.status === 'error') alertClass = 'alert-danger';

        messageDiv.innerHTML = `<div class="alert ${alertClass}">${data.message}</div>`;
    })
    .catch(() => {
        const messageDiv = document.getElementById('orderStatusMessage');
        messageDiv.innerHTML = `<div class="alert alert-danger">Failed to update order status.</div>`;
    });
}
</script>

<script>
document.addEventListener("DOMContentLoaded", () => {
    const urlParams = new URLSearchParams(window.location.search);
    const activeTab = urlParams.get('tab');
    if (activeTab) {
        document.querySelectorAll('.tab-pane').forEach(tab => tab.classList.remove('show', 'active'));
        document.getElementById(activeTab).classList.add('show', 'active');
    }

   $(document).ready(function() {
    $('#ordersTable').DataTable({
        paging: true,
        pageLength: 10,
        lengthMenu: [5, 10, 25, 50, 100],
        order: [[8, 'desc']],
        scrollX: true, // Enable horizontal scrolling
        autoWidth: true, // Auto-adjust column widths
        responsive: true // Enable responsive features
    });
});});
</script>


<div class="tab-pane fade" id="manageuser">
    <h3>Manage Users</h3>
    <?php
    // Fetch all users from the database
    $admin_sql="SELECT * FROM admin";
    $admin_result = $conn->query($admin_sql);
    $user_sql = "SELECT * FROM users";
    $user_result = $conn->query($user_sql);
    ?>

    <?php if (isset($_SESSION['user_message'])): ?>
        <div class="alert alert-info">
            <?= $_SESSION['user_message']; ?>
            <?php unset($_SESSION['user_message']); ?>
        </div>
    <?php endif; ?>

    <table class="table table-striped" id="usersTable">
        <thead>
            <tr>
                <th>ID</th>
                <th>Username</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Address</th>
                <!-- <th>Actions</th> -->
            </tr>
        </thead>
        <tbody>
            <?php if ($user_result->num_rows > 0): ?>
                <?php while ($user = $user_result->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($user['id']) ?></td>
                        <td><?= htmlspecialchars($user['name']) ?></td>
                        <td><?= htmlspecialchars($user['email']) ?></td>
                       
                        <td><?= htmlspecialchars($user['phone'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($user['address']) ?></td>
                        <!-- <td>
                             Delete Button -->
                            <!-- <form method="post" action="deleteuser.php" onsubmit="return confirm('Are you sure you want to delete this user?');" style="display: inline;">
                                <input type="hidden" name="id" value="<?= htmlspecialchars($user['id']) ?>">
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                            </form> -->
                        </td> 
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" class="text-center">No users found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
    <script>
  $(document).ready(function () {
    $('#usersTable').DataTable({
      "paging": true,         // Enable pagination
      "pageLength": 5,       // Rows per page
      "lengthChange": true,   // Allow user to change page length
    });
  });
</script>

</div>
<!-- Add Menu -->
<div class="tab-pane fade" id="category">
    <h3>Add Category</h3>
    <form id="categoryForm" enctype="multipart/form-data">
        <div id="categoryInputsContainer">
            <div class="category-group row g-2 align-items-end mb-2">
                <div class="col-md">
                    <label class="form-label">Category Name</label>
                    <input type="text" pattern="[A-Z a-z]*" class="form-control" name="name[]" 
                        oninput="this.value = this.value.replace(/[^A-Z a-z]/g, '')" maxlength="20" required>
                </div>
                <div class="col-auto">
                    <button type="button" class="btn btn-success toggle-btn" onclick="addCategoryField(this)">+</button>
                </div>
            </div>
        </div>
        <button type="submit" class="btn btn-primary mt-2">Add Category</button>
        <div id="addCategoryMessage" class="mt-2"></div>
    </form>
    <br><br>

    <h3>Category</h3>
    <table class="table table-striped" id="categorytable" style="position: relative; width: 120%; height: 100%; overflow: auto;">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($category && $category->num_rows > 0): ?>
                <?php while ($categories = $category->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($categories['id']) ?></td>
                        <td><?= htmlspecialchars($categories['name']) ?></td>
                        <td>
                            <button type="button" class="btn btn-danger btn-sm" onclick="confirmDeleteCategory(<?= $categories['id'] ?>, this)">Delete</button>
                            <button type="button" class="btn btn-warning btn-sm" onclick="editCategory(<?= $categories['id'] ?>, this)">Edit</button>
                            
                        </td>

                    </tr>
                    

                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="3" class="text-center">No categories found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
        <script>
  $(document).ready(function () {
    $('#categorytable').DataTable({
      "paging": true,         // Enable pagination
      "pageLength": 5,       // Rows per page
      "lengthChange": true,   // Allow user to change page length
    });
  });
</script>

    </table>
    <div id="editDeleteCategoryMessage" class="mt-3"></div>

    <div id="categoryMessage" class="mt-3"></div>

    <script>
document.addEventListener('DOMContentLoaded', function () {
    const hash = window.location.hash;
    if (hash) {
        const tabTriggerEl = document.querySelector(`a[href="${hash}"]`);
        if (tabTriggerEl) new bootstrap.Tab(tabTriggerEl).show();
    }
});

function addCategoryField(button) {
    const container = document.getElementById('categoryInputsContainer');
    const newGroup = document.createElement('div');
    newGroup.className = 'category-group row g-2 align-items-end mb-2';
    newGroup.innerHTML = `
        <div class="col-md">
            <input type="text" pattern="[A-Z a-z]*" class="form-control" name="name[]" 
                oninput="this.value = this.value.replace(/[^A-Z a-z]/g, '')" maxlength="20" required>
        </div>
        <div class="col-auto">
            <button type="button" class="btn btn-danger toggle-btn" onclick="removeCategoryField(this)">–</button>
        </div>`;
    container.appendChild(newGroup);
}

function removeCategoryField(button) {
    button.closest('.category-group').remove();
}

document.getElementById('categoryForm').addEventListener('submit', function (e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);
    const submitBtn = form.querySelector('button[type="submit"]');
    const messageBox = document.getElementById('addCategoryMessage');
    messageBox.innerHTML = '';
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...';

    fetch('addcategory.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            messageBox.innerHTML = '<div class="alert alert-success">Category added successfully</div>';
            setTimeout(() => location.reload(), 1000);
        } else {
            messageBox.innerHTML = `<div class="alert alert-danger">${data.error || 'Error adding category'}</div>`;
        }
    })
    .catch(error => {
        messageBox.innerHTML = '<div class="alert alert-danger">Error submitting category</div>';
        console.error(error);
    })
    .finally(() => {
        submitBtn.innerHTML = 'Add Category';
    });
});

function confirmDeleteCategory(id, btn) {
    const row = btn.closest('tr');
    const messageBox = document.getElementById('editDeleteCategoryMessage');
    messageBox.innerHTML = '';
    const formData = new FormData();
    formData.append('id', id);
    formData.append('csrf_token', '<?= $_SESSION['csrf_token'] ?>');

    fetch('deletecategory.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            row.remove();
            messageBox.innerHTML = '<div class="alert alert-success">Category deleted successfully</div>';
        } else {
            messageBox.innerHTML = '<div class="alert alert-danger">Failed to delete category</div>';
        }
    })
    .catch(err => {
        messageBox.innerHTML = '<div class="alert alert-danger">Error deleting category</div>';
        console.error(err);
    });
}

function editCategory(id, button) {
    const row = button.closest('tr');
    const nameCell = row.querySelector('td:nth-child(2)');
    const messageBox = document.getElementById('editDeleteCategoryMessage');
    messageBox.innerHTML = '';
    const originalName = nameCell.textContent.trim();

    nameCell.innerHTML = `<input type="text" class="form-control form-control-sm" value="${originalName}" id="editInput-${id}" maxlength="20">`;
    button.textContent = "Save";
    button.classList.remove('btn-warning');
    button.classList.add('btn-primary');

    button.onclick = function () {
        const updatedName = document.getElementById(`editInput-${id}`).value.trim();
        const formData = new FormData();
        formData.append('id', id);
        formData.append('name', updatedName);
        formData.append('csrf_token', '<?= $_SESSION['csrf_token'] ?>');

        fetch('editcategory.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                nameCell.textContent = updatedName;
                button.textContent = "Edit";
                button.classList.remove('btn-primary');
                button.classList.add('btn-warning');
                button.onclick = () => editCategory(id, button);
                messageBox.innerHTML = '<div class="alert alert-success">Category updated successfully</div>';
            } else {
                messageBox.innerHTML = '<div class="alert alert-danger">Error updating category</div>';
            }
        })
        .catch(err => {
            messageBox.innerHTML = '<div class="alert alert-danger">Error while editing</div>';
            console.error(err);
        });
    };
}
document.addEventListener("DOMContentLoaded", function () {
    // Listen for tab change to Add Category
    const addCategoryTab = document.querySelector('a[href="#category"]');
    if (addCategoryTab) {
        addCategoryTab.addEventListener("shown.bs.tab", function () {
            resetAddCategoryForm();
        });
    }
});

function resetAddCategoryForm() {
    const container = document.getElementById('categoryInputsContainer');
    const groups = container.querySelectorAll('.category-group');

    // Keep the first group only
    groups.forEach((group, index) => {
        if (index > 0) group.remove();
    });

    // Reset the first group's input
    const firstGroup = container.querySelector('.category-group');
    if (firstGroup) {
        const input = firstGroup.querySelector('input');
        if (input) input.value = "";
    }
}

</script></div>


<!-- Add Menu Section -->
<div class="tab-pane fade" id="addMenu" style="position: relative; width: 170%; height: 100%; overflow: auto;">
    <h3>Add Menu</h3>
    <form id="menuForm" enctype="multipart/form-data">
        <div id="menuInputsContainer">
            <!-- Initial Menu Group -->
            <div class="menu-group row g-2 align-items-end mb-2">
                <div class="col-md">
                    <label for="Name" class="form-label">Name</label>
                    <input type="text" pattern="[A-Z a-z]*" class="form-control" id="Name" name="name[]" 
                        oninput="this.value = this.value.replace(/[^A-Z a-z]/g, '')" maxlength="20" required>
                </div>
                <div class="col-md">
                    <label for="price" class="form-label">Price</label>
                    <input type="number" step="0.01" class="form-control" id="price" name="price[]" min="1" max="5000" required>
                </div>
                <div class="col-md">
                    <label for="category" class="form-label">Category</label>
                    <select class="form-control" id="category" name="category[]" required>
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
                <div class="col-md">
                    <label for="unit" class="form-label">Unit</label>
                    <select class="form-control" id="unit" name="unit[]" required>
                          <option value="">Select Unit</option>
                         <option value="Pack of 5">Pack of 5</option>
    <option value="Pack of 10">Pack of 10</option>
    <option value="Box">Box</option>
    <option value="Bottle">Bottle</option>
    <option value="Can">Can</option>
    <option value="Cup">Cup</option>
    <option value="Jar">Jar</option>
    <option value="Piece">Piece</option>
    <option value="Packet">Packet</option>
                    </select>
                </div>
                <div class="col-md">
                    <label for="menuImage" class="form-label">Menu Image</label>
                    <input type="file" class="form-control" id="menuImage" name="image[]" accept="image/*" required>
                </div>
                <div class="col-auto">
                    <button type="button" class="btn btn-success toggle-btn" onclick="addMenuField(this)">+</button>
                </div>
            </div>
        </div>
        <button type="submit" class="btn btn-primary mt-2">Add Menu</button>
        <div id="menuMessage" class="mt-3"></div>
    </form>
</div>
<script>
document.addEventListener("DOMContentLoaded", function () {
    // Listen for tab changes
    const addMenuTab = document.querySelector('a[href="#addMenu"]');
    if (addMenuTab) {
        addMenuTab.addEventListener("shown.bs.tab", function () {
            resetAddMenuForm();
        });
    }
});

function resetAddMenuForm() {
    const container = document.getElementById('menuInputsContainer');
    const groups = container.querySelectorAll('.menu-group');

    // Keep the first group only
    groups.forEach((group, index) => {
        if (index > 0) group.remove();
    });

    // Reset all input fields in the first group
    const firstGroup = container.querySelector('.menu-group');
    if (firstGroup) {
        firstGroup.querySelectorAll('input, select').forEach(input => {
            input.value = "";
        });
    }

    // Update button states
    updateToggleButtons();
}
</script>
<script>
function updateToggleButtons() {
    const groups = document.querySelectorAll('#menuInputsContainer .menu-group');
    groups.forEach((group, index) => {
        const button = group.querySelector('.toggle-btn');
        if (index === 0) {
            button.innerText = "+";
            button.classList.remove("btn-danger");
            button.classList.add("btn-success");
            button.setAttribute("onclick", "addMenuField(this)");
        } else {
            button.innerText = "–";
            button.classList.remove("btn-success");
            button.classList.add("btn-danger");
            button.setAttribute("onclick", "removeMenuField(this)");
        }
    });
}

function addMenuField(button) {
    const container = document.getElementById('menuInputsContainer');
    const currentGroup = button.closest('.menu-group');
    const newGroup = currentGroup.cloneNode(true);

    // Clear inputs and remove labels
    newGroup.querySelectorAll('input, select').forEach(input => {
        input.value = "";
        if (input.type === 'file') {
            input.required = true;
        }
    });
    newGroup.querySelectorAll('label').forEach(label => label.remove());

    container.appendChild(newGroup);
    updateToggleButtons();
}

function removeMenuField(button) {
    const group = button.closest('.menu-group');
    group.remove();
    updateToggleButtons();
}

document.getElementById('menuForm').addEventListener('submit', function (e) {
    e.preventDefault();
    const form = e.target;
    const formData = new FormData(form);
    
    // 🔐 Append CSRF token here
    formData.append('csrf_token', '<?= $_SESSION['csrf_token'] ?>');

    const submitBtn = form.querySelector('button[type="submit"]');
    const messageBox = document.getElementById('menuMessage');

    messageBox.innerHTML = '';
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...';
    submitBtn.disabled = true;

    fetch('addmenu.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            messageBox.innerHTML = '<div class="alert alert-success">' + data.message + '</div>';
            setTimeout(() => location.reload(), 1000);
        } else {
            messageBox.innerHTML = `<div class="alert alert-danger">${data.error || data.message || 'Error adding menu'}</div>`;
        }
    })
    .catch(error => {
        messageBox.innerHTML = '<div class="alert alert-danger">Error submitting menu. Please try again.</div>';
        console.error('Error:', error);
    })
    .finally(() => {
        submitBtn.innerHTML = 'Add Menu';
        submitBtn.disabled = false;
    });
});


// Initialize toggle buttons on page load
updateToggleButtons();
</script>

<!-- View/Delete Menu Section -->
<div class="tab-pane fade" id="viewMenu" style="position: relative; width: 180%; height: 100%; overflow: auto;">
    <h3>View/Delete/Update Menu Items</h3>
    <div id="actionMessage" class="alert" style="display: none;"></div>
    
    <table class="table table-striped" id="viewMenuTable">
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
                <th style="width: 20%;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($menu->num_rows > 0): ?>
                <?php while ($menu_items = $menu->fetch_assoc()): ?>
                    <tr data-id="<?= htmlspecialchars($menu_items['id']) ?>">
                        <td><?= htmlspecialchars($menu_items['id']) ?></td>
                        <td><?= htmlspecialchars($menu_items['name']) ?></td>
                        <td><?= htmlspecialchars($menu_items['category']) ?></td>
                        <td>Rs <?= number_format($menu_items['price'], 2) ?></td>
                        <td><?= htmlspecialchars($menu_items['unit']) ?></td>
                        <td><?= htmlspecialchars($menu_items['day_of_week']) ?></td>
                        <td><?= htmlspecialchars($menu_items['Quantity']) ?></td>
                        <td>
                            <img src="<?= htmlspecialchars($menu_items['img_url']) ?>" alt="Menu Image" style="width: 100px; height: auto;">
                        </td>
                        <td>
                            <button class="btn btn-primary btn-sm me-2 update-btn" data-id="<?= htmlspecialchars($menu_items['id']) ?>">Update</button>
                             <button class="btn btn-danger btn-sm delete-btn" data-id="<?= htmlspecialchars($menu_items['id']) ?>">Delete</button>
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
    
    <!-- Update Modal -->
    <!-- Update Modal -->
<div class="modal fade" id="updateModal" tabindex="-1" role="dialog" aria-labelledby="updateModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="updateForm" enctype="multipart/form-data">
                <div class="modal-header">
                    <h5 class="modal-title" id="updateModalLabel">Update Menu Item</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" id="updateId">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <div class="form-group">
                        <label>Item Name</label>
                        <input type="text" name="name" id="updateName" class="form-control" oninput="this.value = this.value.replace(/[^A-Z a-z]/g, '')" maxlength="20" required>
                    </div>
                    <div class="form-group">
                        <label>Category</label>
                        <select class="form-control" name="category" id="updateCategory" required>
                            <?php
                            $categories = $conn->query("SELECT name FROM categories");
                            while ($cat = $categories->fetch_assoc()) {
                                echo "<option value='".htmlspecialchars($cat['name'])."'>".htmlspecialchars($cat['name'])."</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Price</label>
                        <input type="number" step="0.01" name="price" id="updatePrice" class="form-control" min="1" max="5000" required>
                    </div>
                    <div class="form-group">
                        <label>Unit</label>
                        <select class="form-control" name="unit" id="updateUnit" required>
                            <option value="">Select Unit</option>
    <option value="Pack of 5">Pack of 5</option>
    <option value="Pack of 10">Pack of 10</option>
    <option value="Box">Box</option>
    <option value="Bottle">Bottle</option>
    <option value="Can">Can</option>
    <option value="Cup">Cup</option>
    <option value="Jar">Jar</option>
    <option value="Piece">Piece</option>
    <option value="Packet">Packet</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Day of Week</label>
                        <input type="text" name="day_of_week" id="updateDay" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Quantity</label>
                        <input type="number" name="Quantity" id="updateQuantity" class="form-control" min="1" max="150" required>
                    </div>
                    <div class="form-group">
                        <label>Image</label>
                        <input type="file" name="image" id="updateImage" class="form-control">
                        <small class="form-text text-muted">Leave blank to keep current image</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="updateSubmitBtn">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function () {
    // Initialize DataTable
    var table = $('#viewMenuTable').DataTable({
        paging: true,
        pageLength: 10,
        lengthChange: true
    });
    
    // Function to show message
    function showMessage(message, type) {
        var messageDiv = $('#actionMessage');
        messageDiv.removeClass('alert-success alert-danger alert-warning');
        messageDiv.addClass('alert-' + type);
        messageDiv.html('<div>'+message+'</div>').fadeIn();
        
        setTimeout(function() {
            messageDiv.fadeOut();
        }, 5000);
    }
    
    // Update button click handler
    $(document).on('click', '.update-btn', function() {
        var id = $(this).data('id');
        var row = $('tr[data-id="' + id + '"]');
        
        // Populate modal with current values
        $('#updateId').val(id);
        $('#updateName').val(row.find('td:eq(1)').text());
        $('#updateCategory').val(row.find('td:eq(2)').text());
        $('#updatePrice').val(row.find('td:eq(3)').text().replace('Rs ', ''));
        $('#updateUnit').val(row.find('td:eq(4)').text());
        $('#updateDay').val(row.find('td:eq(5)').text());
        $('#updateQuantity').val(row.find('td:eq(6)').text());
        
        $('#updateModal').modal('show');
    });
    
    // Delete button click handler
    $(document).on('click', '.delete-btn', function() {
        var id = $(this).data('id');
        var row = $(this).closest('tr');
        var $button = $(this);
        
        $button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
        
        $.ajax({
            url: 'deletemenu.php',
            method: 'POST',
            data: { 
                id: id,
                csrf_token: '<?= $_SESSION['csrf_token'] ?>' 
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    table.row(row).remove().draw();
                    showMessage(response.message, 'success');
                } else {
                    showMessage(response.error, 'danger');
                    $button.prop('disabled', false).html('<i class="fas fa-trash-alt"></i>');
                }
            },
            error: function(xhr, status, error) {
                showMessage('Error: ' + error, 'danger');
                $button.prop('disabled', false).html('<i class="fas fa-trash-alt"></i>');
            }
        });
    });
    
    // Update form submission handler
    $('#updateForm').on('submit', function(e) {
        e.preventDefault();
        var form = $(this);
        var formData = new FormData(form[0]);
        var submitBtn = $('#updateSubmitBtn');
        
        submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');
        
        $.ajax({
            url: 'updatemenu.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    $('#updateModal').modal('hide');
                    showMessage(response.message, 'success');
                    setTimeout(function() {
                        location.reload();
                    }, 1000);
                } else {
                    showMessage(response.error || 'Update failed', 'danger');
                }
            },
            error: function(xhr, status, error) {
                showMessage('Error: ' + (xhr.responseJSON?.error || error), 'danger');
            },
            complete: function() {
                submitBtn.prop('disabled', false).text('Save Changes');
            }
        });
    });
});
</script>
</div>
<!-- manage payment -->


<div class="tab-pane fade" id="managePayments" style="position: relative; width: 190%; height: 100%; overflow: auto;">
    <h3>Manage Payments</h3>
    <!-- Message container below the heading -->
    <div id="paymentMessage" class="mb-3" style="min-height: 24px;"></div>

    <table class="table table-striped" id="paymentTable">
        <thead>
            <tr>
                <th>ID</th>
                <th>Order ID</th>
                <th>Total Price</th>
                <th>Payment Method</th>
                <th>Payment Status</th>
                <th>Transaction ID</th>
                <th>Order Status</th>
                <th>Phone</th>
                <th>Created At</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $payment_sql = "SELECT payments.*, orders.total_price, orders.status AS order_status 
                           FROM payments JOIN orders ON payments.order_id = orders.id 
                           ORDER BY payments.created_at DESC";
            $payment_result = $conn->query($payment_sql);
            
            if ($payment_result->num_rows > 0): 
                while ($payment = $payment_result->fetch_assoc()): ?>
                    <tr data-id="<?= htmlspecialchars($payment['id']) ?>">
                        <td><?= htmlspecialchars($payment['id']) ?></td>
                        <td><?= htmlspecialchars($payment['order_id']) ?></td>
                        <td>Rs <?= number_format($payment['total_price'], 2) ?></td>
                        <td><?= htmlspecialchars($payment['payment_method']) ?></td>
                        <td>
                            <select class="form-select form-select-sm payment-status" 
                                    data-id="<?= htmlspecialchars($payment['id']) ?>"
                                    data-current="<?= htmlspecialchars($payment['payment_status']) ?>"
                                    <?= $payment['payment_status'] === 'Success' ? 'disabled' : '' ?>>
                                <option value="Pending" <?= $payment['payment_status'] === 'Pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="Success" <?= $payment['payment_status'] === 'Success' ? 'selected' : '' ?>>Success</option>
                                <option value="Failed" <?= $payment['payment_status'] === 'Failed' ? 'selected' : '' ?>>Failed</option>
                            </select>
                        </td>
                        <td><?= htmlspecialchars($payment['transaction_id']) ?></td>
                        <td><?= htmlspecialchars($payment['order_status']) ?></td>
                        <td><?= htmlspecialchars($payment['phone']) ?></td>
                        <td><?= htmlspecialchars($payment['created_at']) ?></td>
                        <td>
                            <button class="btn btn-danger btn-sm delete-payment" 
                                    data-id="<?= htmlspecialchars($payment['id']) ?>">Delete
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </td>
                    </tr>
                <?php endwhile; 
            else: ?>
                <tr>
                    <td colspan="10" class="text-center">No payments found.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<script>
$(document).ready(function () {
    // Initialize DataTable
    var paymentTable = $('#paymentTable').DataTable({
        paging: true,
        pageLength: 10,
        lengthChange: true,
        order: [[8, 'desc']]
        
    });

    // Show message function
    function showMessage(message, type = 'success') {
        const messageDiv = $('#paymentMessage');
        messageDiv.html(`<div class="alert alert-${type} alert-dismissible fade show" role="alert">
                            ${message}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                         </div>`);
        
        // Auto-dismiss after 5 seconds
        setTimeout(() => {
            messageDiv.find('.alert').alert('close');
        }, 5000);
    }

    // Payment status change handler
    $(document).on('change', '.payment-status', function() {
        const select = $(this);
        const id = select.data('id');
        const status = select.val();
        const currentStatus = select.data('current');
        
        // Show loading state
        select.prop('disabled', true).addClass('opacity-50');
        
        $.ajax({
            url: 'update_payment_status.php',
            method: 'POST',
            data: {
                id: id,
                payment_status: status,
                csrf_token: '<?= $_SESSION['csrf_token'] ?>'
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    showMessage(response.message, 'success');
                    if (status === 'Success') {
                        select.prop('disabled', true);
                        // Update order status in the table
                        paymentTable.cell(select.closest('tr').find('td:eq(6)')).data('status', 'Completed').html('Completed');
                    }
                } else {
                    showMessage(response.error || 'Error updating payment status', 'danger');
                    select.val(currentStatus); // Revert to previous value
                }
            },
            error: function() {
                showMessage('Error processing request', 'danger');
                select.val(currentStatus); // Revert to previous value
            },
            complete: function() {
                if (status !== 'Success') {
                    select.prop('disabled', false).removeClass('opacity-50');
                }
            }
        });
    });

    // Delete payment handler
    $(document).on('click', '.delete-payment', function() {
        const button = $(this);
        const id = button.data('id');
        const row = button.closest('tr');
        
        // Show loading state
        button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
        
        $.ajax({
            url: 'delete_payment.php',
            method: 'POST',
            data: {
                id: id,
                csrf_token: '<?= $_SESSION['csrf_token'] ?>'
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    showMessage(response.message, 'success');
                    paymentTable.row(row).remove().draw();
                } else {
                    showMessage(response.error || 'Error deleting payment', 'danger');
                }
            },
            error: function() {
                showMessage('Error processing request', 'danger');
            },
            complete: function() {
                button.prop('disabled', false).html('<i class="fas fa-trash-alt"></i>');
            }
        });
    });
});
</script>

<div class="tab-pane fade" id="setting">
    <h3>Settings</h3>
    <?php
    $page_sql = "SELECT * FROM pages";
    $page_result = $conn->query($page_sql);
    ?>

    <form id="categoryForm" enctype="multipart/form-data">
        <table class="table table-striped" id="pagetable" style="position: relative; width: 120%; height: 100%; overflow: auto;">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Address</th>
                    <th>Image</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($page_result && $page_result->num_rows > 0): ?>
                    <?php while ($page = $page_result->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($page['id']) ?></td>
                            <td><?= htmlspecialchars($page['name']) ?></td>
                            <td><?= htmlspecialchars($page['address']) ?></td>
                            <td>
                                <?php if (!empty($page['image'])): ?>
                                    <img src="photos/<?= htmlspecialchars($page['image']) ?>" style="max-width: 140px; height: auto;">

                                <?php else: ?>
                                    No Image
                                <?php endif; ?>
                            </td>
                            <td>
                            
                                <button type="button" class="btn btn-warning btn-sm" onclick="editPage(<?= $page['id'] ?>, this)">Edit</button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="text-center">No data found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </form>
    <!-- Edit Modal (inside the same page) -->
<div class="modal fade" id="editPageModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" enctype="multipart/form-data" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Edit Page</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="id" id="editPageId">
        <div class="mb-3">
          <label for="editPageName">Name</label>
          <input type="text" class="form-control" name="name" id="editPageName" oninput="this.value = this.value.replace(/[^A-Z a-z]/g, '')" maxlength="20" required>
        </div>
        <div class="mb-3">
          <label for="editPageAddress">Address</label>
          <input type="text" class="form-control" name="address" id="editPageAddress" required>
        </div>
        <div class="mb-3">
          <label for="editPageImage">Image</label>
          <input type="file" class="form-control" name="image" id="editPageImage" accept="image/*">
        </div>
        <input type="hidden" name="update_page" value="1">
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Update Page</button>
      </div>
    </form>
    <?php if (!empty($success)): ?>
  <div class="alert alert-success"><?= $success ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
  <div class="alert alert-danger"><?= $error ?></div>
<?php endif; ?>

  </div>
</div>

<br><h3>Report</h3>


<div class="iframe-container" style="height: 600px; width: 199%; overflow: hidden;">
  <iframe 
    src="get_notifications.php" 
    frameborder="0" 
    style="width: 100%; height: 100%; border: none;"
    onload="resizeIframe(this)"></iframe>
</div>

<script>
function editPage(id, btn) {
    const row = btn.closest("tr");
    const name = row.children[1].innerText;
    const address = row.children[2].innerText;

    document.getElementById("editPageId").value = id;
    document.getElementById("editPageName").value = name;
    document.getElementById("editPageAddress").value = address;

    // Reset file input
    document.getElementById("editPageImage").value = "";

    new bootstrap.Modal(document.getElementById("editPageModal")).show();
}
</script>




<div class="tab-pane fade" id="dashboard">
    <h3>Dashboard</h3>
    <?php
    // Fetch all users from the database
    $user_sql = "SELECT * FROM users";
    $user_result = $conn->query($user_sql);
    ?>
</div>
    </main>
<!-- Add these scripts at the bottom of your PHP file, before closing </body> -->
<script>
// Function to check for low stock items and show notification
function checkLowStock() {
    fetch('esewa.php')
        .then(response => response.json())
        .then(data => {
            if (data.low_stock_count > 0) {
                // Create notification element if it doesn't exist
                if (!document.getElementById('lowStockNotification')) {
                    const notification = document.createElement('div');
                    notification.id = 'lowStockNotification';
                    notification.style.position = 'fixed';
                    notification.style.bottom = '20px';
                    notification.style.right = '20px';
                    notification.style.padding = '15px';
                    notification.style.backgroundColor = '#ff6b6b';
                    notification.style.color = 'white';
                    notification.style.borderRadius = '5px';
                    notification.style.boxShadow = '0 2px 10px rgba(0,0,0,0.2)';
                    notification.style.zIndex = '1000';
                    notification.style.display = 'none';
                    notification.style.cursor = 'pointer';
                    notification.style.transition = 'background-color 0.3s';
                    
                    // Add click handler to switch to viewMenu tab
                    notification.addEventListener('click', function() {
                        // Hide notification immediately when clicked
                        notification.style.display = 'none';
                        
                        // Switch to viewMenu tab
                        const viewMenuTab = document.querySelector('a[href="#viewMenu"]');
                        if (viewMenuTab) {
                            // Using Bootstrap's Tab API to show the tab
                            const tab = new bootstrap.Tab(viewMenuTab);
                            tab.show();
                            
                            // Scroll to the top of the tab content
                            document.getElementById('viewMenu').scrollIntoView({ behavior: 'smooth' });
                        }
                    });
                    
                    document.body.appendChild(notification);
                }

                const notification = document.getElementById('lowStockNotification');
                notification.innerHTML = `⚠️ Low Stock Alert! ${data.low_stock_count} menu item(s) have less than 5 in stock. <small>(Click to view)</small>`;
                notification.style.display = 'block';

                // Auto-hide after 10 seconds
                setTimeout(() => {
                    notification.style.display = 'none';
                }, 10000);
            }
        })
        .catch(error => console.error('Error checking stock:', error));
}

// Check for low stock when page loads
document.addEventListener('DOMContentLoaded', checkLowStock);

// Check every 5 minutes (300000 milliseconds)
setInterval(checkLowStock, 300000);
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
<script>
document.addEventListener("DOMContentLoaded", () => {
    const urlParams = new URLSearchParams(window.location.search);
    const activeTab = urlParams.get('tab');
    if (activeTab) {
        document.querySelectorAll('.tab-pane').forEach(tab => tab.classList.remove('show', 'active'));
        document.getElementById(activeTab).classList.add('show', 'active');
    }
});
</script>
</script>
<script>
$(document).ready(function() {
    // Notification system
    function showNotification(message, type) {
        const notification = $('#notification');
        notification.removeClass('success error').addClass(type).text(message).fadeIn();
        
        setTimeout(() => {
            notification.fadeOut();
        }, 3000);
    };

    // Tab persistence
    $(document).on('click', '.nav-link[data-bs-toggle="tab"]', function() {
        const tabId = $(this).attr('href').substring(1);
        history.pushState(null, null, '?tab=' + tabId);
    });

    // Initialize active tab from URL
    const urlParams = new URLSearchParams(window.location.search);
    const activeTab = urlParams.get('tab');
    if (activeTab) {
        $('.nav-link[href="#' + activeTab + '"]').tab('show');
    }

    // Toggle update section
    window.toggleUpdateSection = function(id) {
        const updateRow = $('#updateRow-' + id);
        const isVisible = updateRow.is(':visible');
        
        // Hide all other update rows
        $('[id^="updateRow-"]').not('#updateRow-' + id).hide();
        
        // Toggle current row
        updateRow.toggle(!isVisible);
    };
});</script>

<script>
    async function generatePDF(tableId, filename) {
        const { jsPDF } = window.jspdf;

        const element = document.getElementById(tableId);
        const clone = element.cloneNode(true);
        clone.style.width = "fit-content";
        clone.style.maxWidth = "100%";

        // Temporarily add cloned element to the body to render
        document.body.appendChild(clone);

        const canvas = await html2canvas(clone, { scale: 2 });
        const imgData = canvas.toDataURL('image/png');
        const pdf = new jsPDF('l', 'mm', 'a4');

        const imgProps = pdf.getImageProperties(imgData);
        const pdfWidth = pdf.internal.pageSize.getWidth();
        const pdfHeight = (imgProps.height * pdfWidth) / imgProps.width;

        pdf.addImage(imgData, 'PNG', 0, 10, pdfWidth, pdfHeight);
        pdf.save(filename + ".pdf");

        // Clean up
        document.body.removeChild(clone);
    }
</script>

<!-- DataTables CSS -->


<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<!-- DataTables JS -->
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.js"></script>
<script src="https://cdn.datatables.net/2.2.2/js/dataTables.js"></script>
<script src="https://cdn.datatables.net/buttons/3.2.2/js/dataTables.buttons.js"></script>
<script src="https://cdn.datatables.net/buttons/3.2.2/js/buttons.dataTables.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
<script src="https://cdn.datatables.net/buttons/3.2.2/js/buttons.print.min.js"></script>


</body>
</html>