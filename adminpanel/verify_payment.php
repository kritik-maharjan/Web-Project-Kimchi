<?php 
// Database connection
include 'dbCon.php';
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// 1. Total Sales
$totalSalesQuery = "SELECT COUNT(*) AS total_sales FROM orders WHERE status = 'Completed'";
$totalSalesResult = $conn->query($totalSalesQuery);
$totalSales = $totalSalesResult->fetch_assoc()['total_sales'];

// 2. Total Income
$totalIncomeQuery = "SELECT SUM(total_price) AS total_income FROM orders WHERE status = 'Completed'";
$totalIncomeResult = $conn->query($totalIncomeQuery);
$totalIncome = $totalIncomeResult->fetch_assoc()['total_income'];

// 3. Most Sold Category
$mostSoldCategoryQuery = "
   SELECT m.category, COUNT(*) AS total_orders
FROM menu_items m
JOIN orders o ON o.menu_item LIKE CONCAT('%', m.name, '%')
WHERE o.status = 'Completed'
GROUP BY m.category
ORDER BY total_orders DESC
LIMIT 5
";
$mostSoldCategoryResult = $conn->query($mostSoldCategoryQuery);
$mostSoldCategoryData = [];
while ($row = $mostSoldCategoryResult->fetch_assoc()) {
    $mostSoldCategoryData[] = $row;
}

// 4. Peak Ordering Hours


// 5. Daily Sales Data
$salesQuery = "
    SELECT DATE(created_at) AS order_day, SUM(total_price) AS daily_sales
    FROM orders
    WHERE status = 'Completed'
    GROUP BY order_day
    ORDER BY order_day ASC";
$salesResult = $conn->query($salesQuery);
$salesData = [];
while ($row = $salesResult->fetch_assoc()) {
    $salesData[] = $row;
}

// 6. Most Used Payment Method
$paymentQuery = "
    SELECT payment_method, COUNT(*) AS count
    FROM orders
    WHERE status = 'Completed'
    GROUP BY payment_method
    ORDER BY count DESC";
$paymentResult = $conn->query($paymentQuery);
$paymentData = [];
while ($row = $paymentResult->fetch_assoc()) {
    $paymentData[] = $row;
}

// 4. Total Users
$totalUsersQuery = "SELECT COUNT(*) AS total_users FROM users";
$totalUsersResult = $conn->query($totalUsersQuery);
$totalUsers = $totalUsersResult->fetch_assoc()['total_users'];
// 7. Total Menu Items
$totalMenuItemsQuery = "SELECT COUNT(*) AS total_menu_items FROM menu_items";
$totalMenuItemsResult = $conn->query($totalMenuItemsQuery);
$totalMenuItems = $totalMenuItemsResult->fetch_assoc()['total_menu_items'];


// 5. Most Sold Item
$mostSoldItemQuery = "
    SELECT menu_item, SUM(quantity) AS total_quantity
    FROM orders 
    WHERE status = 'Completed' 
    GROUP BY menu_item 
    ORDER BY total_quantity DESC 
    LIMIT 1";
$mostSoldItemResult = $conn->query($mostSoldItemQuery);
$mostSoldItemRow = $mostSoldItemResult->fetch_assoc();
$mostSoldItem = $mostSoldItemRow ? explode(' x ', $mostSoldItemRow['menu_item'])[0] : 'N/A'; // Remove *quantity*
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link rel="stylesheet" href="http://localhost/online-food/admin/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="http://localhost/online-food/admin/plugins/icheck-bootstrap/icheck-bootstrap.min.css">
    <link rel="stylesheet" href="http://localhost/online-food/admin/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="http://localhost/online-food/admin/plugins/fontawesome-free/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .content-wrapper {
            margin: 0;
            padding: 20px;
            width: 100%;
        }
        .small-box {
            text-align: center;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .small-box:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .small-box .inner {
            padding: 10px;
        }
        .small-box h3 {
            font-size: 2.2rem;
            font-weight: bold;
            margin: 0 0 10px 0;
        }
        .small-box p {
            font-size: 1rem;
            margin: 0;
        }
    </style>
</head>
<body class="hold-transition layout-top-nav">

<div class="wrapper">
    <div class="content-wrapper">
        <section class="content">
            <div class="container-fluid">
                <h2 class="text-center mb-4">Dashboard</h2>

                <!-- Summary Boxes -->
                <div class="row">
                    <!-- Total Orders Box -->
                    <div class="col-lg-4 col-6">
                        <div class="small-box bg-info" onclick="switchToTab('orders')">
                            <div class="inner">
                                <h3><?php echo $totalSales; ?></h3>
                                <p>Total Orders</p>
                            </div>
                        </div>
                    </div>

                    <!-- Total Users Box -->
                    <div class="col-lg-4 col-6">
                        <div class="small-box bg-primary" onclick="switchToTab('manageuser')">
                            <div class="inner">
                                <h3><?php echo $totalUsers; ?></h3>
                                <p>Total Users</p>
                            </div>
                        </div>
                    </div>

                    <!-- Total Income Box -->
                    <div class="col-lg-4 col-6">
                        <div class="small-box bg-success" onclick="switchToTab('managePayments')">
                            <div class="inner">
                                <h3>NPR <?php echo number_format($totalIncome, 2); ?></h3>
                                <p>Total Income</p>
                            </div>
                        </div>
                    </div>

                    <!-- Most Sold Item Box -->
                    <div class="col-lg-4 col-6">
                        <div class="small-box bg-danger" onclick="switchToTab('orders')">
                            <div class="inner">
                                <h3><?php echo $mostSoldItem; ?></h3>
                                <p>Most Sold Item</p>
                            </div>
                        </div>
                    </div>

                    <!-- Most Sold Category Box -->
                    <div class="col-lg-4 col-6">
                        <div class="small-box bg-warning" onclick="switchToTab('orders')">
                            <div class="inner">
                                <h3><?php echo $mostSoldCategoryData[0]['category'] ?? 'N/A'; ?></h3>
                                <p>Most Sold Category</p>
                            </div>
                        </div>
                    </div>

                    <!-- Total Menu Items Box -->
                    <div class="col-lg-4 col-6">
                        <div class="small-box bg-secondary" onclick="switchToTab('viewMenu')">
                            <div class="inner">
                                <h3><?php echo $totalMenuItems; ?></h3>
                                <p>Total Menu Items</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Charts and Sections -->
                <div class="row">
                    <!-- Most Sold Categories Chart -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Most Sold Categories</h3>
                            </div>
                            <div class="card-body">
                                <canvas id="mostSoldCategoryChart"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Peak Ordering Hours Chart -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Peak Ordering Hours</h3>
                            </div>
                            <div class="card-body">
                                <canvas id="peakHoursChart"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Daily Sales Trend Chart -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Daily Sales Trend</h3>
                            </div>
                            <div class="card-body">
                                <canvas id="salesChart"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Payment Methods Usage Chart -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Payment Methods Usage</h3>
                            </div>
                            <div class="card-body">
                                <canvas id="paymentChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>

<script>
// Function to switch tabs in the parent window
function switchToTab(tabName) {
    if (window.parent && window.parent.document) {
        // Find the tab link in the parent document and click it
        const tabLinks = window.parent.document.querySelectorAll('.nav-link');
        tabLinks.forEach(link => {
            if (link.getAttribute('href') === '#' + tabName) {
                link.click();
                
                // Scroll to the top of the tab content
                const tabContent = window.parent.document.getElementById(tabName);
                if (tabContent) {
                    tabContent.scrollIntoView();
                }
            }
        });
    }
}
</script>

<script>
// Most Sold Categories Chart
new Chart(document.getElementById('mostSoldCategoryChart'), {
    type: 'bar',
    data: {
        labels: [<?php foreach ($mostSoldCategoryData as $category) { echo '"' . $category['category'] . '",'; } ?>],
        datasets: [{ 
            label: 'Total Orders', 
            data: [<?php foreach ($mostSoldCategoryData as $category) { echo $category['total_orders'] . ','; } ?>], 
            backgroundColor: 'rgba(54, 162, 235, 0.7)',
            borderColor: 'rgba(54, 162, 235, 1)',
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});

// Peak Ordering Hours Chart
new Chart(document.getElementById('peakHoursChart'), {
    type: 'line',
    data: {
        labels: [<?php foreach ($peakHoursData as $hour) { echo '"' . $hour['order_hour'] . ':00",'; } ?>],
        datasets: [{ 
            label: 'Total Orders', 
            data: [<?php foreach ($peakHoursData as $hour) { echo $hour['total_orders'] . ','; } ?>], 
            borderColor: 'rgba(255, 99, 132, 1)',
            backgroundColor: 'rgba(255, 99, 132, 0.2)',
            borderWidth: 2,
            fill: true
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});

// Daily Sales Trend Chart
new Chart(document.getElementById('salesChart'), {
    type: 'line',
    data: {
        labels: [<?php foreach ($salesData as $day) { echo '"' . $day['order_day'] . '",'; } ?>],
        datasets: [{ 
            label: 'Sales (NPR)', 
            data: [<?php foreach ($salesData as $day) { echo $day['daily_sales'] . ','; } ?>], 
            borderColor: 'rgba(75, 192, 192, 1)',
            backgroundColor: 'rgba(75, 192, 192, 0.2)',
            borderWidth: 2,
            fill: true 
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});

// Payment Methods Usage Chart
new Chart(document.getElementById('paymentChart'), {
    type: 'pie',
    data: {
        labels: [<?php foreach ($paymentData as $method) { echo '"' . $method['payment_method'] . '",'; } ?>],
        datasets: [{
            label: 'Payments',
            data: [<?php foreach ($paymentData as $method) { echo $method['count'] . ','; } ?>],
            backgroundColor: [
                'rgba(255, 99, 132, 0.7)',
                'rgba(54, 162, 235, 0.7)',
                'rgba(255, 206, 86, 0.7)',
                'rgba(75, 192, 192, 0.7)',
                'rgba(153, 102, 255, 0.7)',
                'rgba(255, 159, 64, 0.7)'
            ],
            borderColor: [
                'rgba(255, 99, 132, 1)',
                'rgba(54, 162, 235, 1)',
                'rgba(255, 206, 86, 1)',
                'rgba(75, 192, 192, 1)',
                'rgba(153, 102, 255, 1)',
                'rgba(255, 159, 64, 1)'
            ],
            borderWidth: 1
        }]
    },
    options: {
        responsive: true
    }
});
</script>

</body>
</html>