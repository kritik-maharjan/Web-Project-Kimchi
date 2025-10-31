<?php 
// Database connection
$host = "localhost";
$user = "root";
$password = "";
$dbname = "food ";

$conn = new mysqli($host, $user, $password, $dbname);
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

$mostSoldCategoryQuery = "
    SELECT m.category, COUNT(DISTINCT o.id) AS total_orders
    FROM orders o
    JOIN menu_items m ON o.menu_item LIKE CONCAT('%', m.name, '%')
    WHERE o.status = 'Completed'
    GROUP BY m.category
    ORDER BY total_orders DESC
    LIMIT 5";

$mostSoldCategoryResult = $conn->query($mostSoldCategoryQuery);
$mostSoldCategoryData = [];
while ($row = $mostSoldCategoryResult->fetch_assoc()) {
    $mostSoldCategoryData[] = $row;
}

// 4. Most Sold Items (List)
$mostSoldQuery = "
    SELECT menu_item, COUNT(*) AS total_orders
    FROM orders
    WHERE status = 'Completed'
    GROUP BY menu_item
    ORDER BY total_orders DESC";
$mostSoldResult = $conn->query($mostSoldQuery);
$mostSoldData = [];
while ($row = $mostSoldResult->fetch_assoc()) {
    $mostSoldData[] = $row;
}

// 5. Peak Ordering Hours
$peakHoursQuery = "
    SELECT HOUR(time_of_day) AS order_hour, COUNT(*) AS total_orders
    FROM orders
    WHERE status = 'Completed'
    GROUP BY order_hour
    ORDER BY order_hour ASC";
$peakHoursResult = $conn->query($peakHoursQuery);
$peakHoursData = [];
while ($row = $peakHoursResult->fetch_assoc()) {
    $peakHoursData[] = $row;
}

// 6. Daily Sales Data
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

// 7. Most Used Payment Method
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

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Report</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f6f9;
            margin: 0;
            padding: 0;
        }
        h1 {
            text-align: center;
            background-color: #007bff;
            color: #fff;
            padding: 10px;
            margin: 0;
        }
        .summary {
            display: flex;
            justify-content: space-around;
            margin: 20px;
            background: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        .summary div {
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            padding: 10px;
            border-radius: 5px;
        }
        .summary div:hover {
            background-color: #f0f8ff;
            transform: translateY(-3px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }
        .summary h2 {
            font-size: 18px;
            color: #333;
        }
        .summary p {
            font-size: 20px;
            color: #007bff;
            font-weight: bold;
        }
        .container {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            padding: 20px;
        }
        .chart-container {
            width: 45%;
            background: white;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        canvas {
            width: 100% !important;
            height: 300px !important;
        }
        .clickable {
            cursor: pointer;
        }
    </style>
</head>
<body>

    <div class="summary">
        <div class="clickable" onclick="window.location.href='dashboard.php?tab=orders'">
            <h2>Total Sales</h2>
            <p><?php echo $totalSales; ?></p>
        </div>
        <div class="clickable" onclick="window.location.href='dashboard.php?tab=viewMenu'">
            <h2>Most Sold Category</h2>
            <p><?php echo $mostSoldCategoryData[0]['category'] ?? 'N/A'; ?></p>
        </div>
        <div class="clickable" onclick="window.location.href='dashboard.php?tab=managePayments'">
            <h2>Total Income</h2>
            <p>NPR <?php echo number_format($totalIncome, 2); ?></p>
        </div>
    </div>

    <div class="container">
        <div class="chart-container">
            <h2>Most Sold Category</h2>
            <canvas id="mostSoldCategoryChart"></canvas>
        </div>

        <div class="chart-container">
            <h2>Peak Ordering Hours</h2>
            <canvas id="peakHoursChart"></canvas>
        </div>

        <div class="chart-container">
            <h2>Daily Sales Trend</h2>
            <canvas id="salesChart"></canvas>
        </div>

        <div class="chart-container">
            <h2>Payment Method Usage</h2>
            <canvas id="paymentChart"></canvas>
        </div>
    </div>

    <script>
        // Most Sold Category Chart
        var mostSoldCategoryCtx = document.getElementById('mostSoldCategoryChart').getContext('2d');
        new Chart(mostSoldCategoryCtx, {
            type: 'bar',
            data: {
                labels: [<?php foreach ($mostSoldCategoryData as $category) { echo '"' . $category['category'] . '",'; } ?>],
                datasets: [{
                    label: 'Total Orders',
                    data: [<?php foreach ($mostSoldCategoryData as $category) { echo $category['total_orders'] . ','; } ?>],
                    backgroundColor: 'rgba(54, 162, 235, 0.6)'
                }]
            },
            options: {
                responsive: true,
                scales: {
                    x: {
                        title: {
                            display: true,
                            text: 'Categories',
                            color: 'black',
                            font: {
                                size: 14
                            }
                        }
                    },
                    y: {
                        title: {
                            display: true,
                            text: 'Total Orders',
                            color: 'black',
                            font: {
                                size: 14
                            }
                        }
                    }
                },
                onClick: (event, elements) => {
                    if (elements.length > 0) {
                        window.location.href = 'dashboard.php?tab=viewMenu';
                    }
                }
            }
        });

        // Peak Ordering Hours Chart
        var peakHoursCtx = document.getElementById('peakHoursChart').getContext('2d');
        new Chart(peakHoursCtx, {
            type: 'line',
            data: {
                labels: [<?php foreach ($peakHoursData as $hour) { echo '"' . $hour['order_hour'] . ':00",'; } ?>],
                datasets: [{
                    label: 'Total Orders',
                    data: [<?php foreach ($peakHoursData as $hour) { echo $hour['total_orders'] . ','; } ?>],
                    borderColor: 'rgba(255, 99, 132, 1)',
                    fill: false
                }]
            },
            options: {
                responsive: true,
                scales: {
                    x: {
                        title: {
                            display: true,
                            text: 'Time of Day',
                            color: 'black',
                            font: {
                                size: 14
                            }
                        }
                    },
                    y: {
                        title: {
                            display: true,
                            text: 'Total Orders',
                            color: 'black',
                            font: {
                                size: 14
                            }
                        }
                    }
                },
                onClick: (event, elements) => {
                    if (elements.length > 0) {
                        window.location.href = 'dashboard.php?tab=orders';
                    }
                }
            }
        });

        // Daily Sales Trend Chart
        var salesCtx = document.getElementById('salesChart').getContext('2d');
        new Chart(salesCtx, {
            type: 'line',
            data: {
                labels: [<?php foreach ($salesData as $day) { echo '"' . $day['order_day'] . '",'; } ?>],
                datasets: [{
                    label: 'Sales (NPR)',
                    data: [<?php foreach ($salesData as $day) { echo $day['daily_sales'] . ','; } ?>],
                    borderColor: 'rgba(75, 192, 192, 1)',
                    fill: false
                }]
            },
            options: {
                responsive: true,
                scales: {
                    x: {
                        title: {
                            display: true,
                            text: 'Sales Dates',
                            color: 'black',
                            font: {
                                size: 14
                            }
                        }
                    },
                    y: {
                        title: {
                            display: true,
                            text: 'Total Sales in Rs',
                            color: 'black',
                            font: {
                                size: 14
                            }
                        }
                    }
                },
                onClick: (event, elements) => {
                    if (elements.length > 0) {
                        window.location.href = 'dashboard.php?tab=orders';
                    }
                }
            }
        });

        // Payment Method Usage Chart
        var paymentCtx = document.getElementById('paymentChart').getContext('2d');
        new Chart(paymentCtx, {
            type: 'pie',
            data: {
                labels: [<?php foreach ($paymentData as $payment) { echo '"' . $payment['payment_method'] . '",'; } ?>],
                datasets: [{
                    label: 'Payment Method Usage',
                    data: [<?php foreach ($paymentData as $payment) { echo $payment['count'] . ','; } ?>],
                    backgroundColor: ['#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF']
                }]
            },
            options: {
                onClick: (event, elements) => {
                    if (elements.length > 0) {
                        window.location.href = 'dashboard.php?tab=managePayments';
                    }
                }
            }
        });

        // Make chart containers clickable
        document.querySelectorAll('.chart-container').forEach(container => {
            container.style.cursor = 'pointer';
            container.addEventListener('click', function() {
                const chartTitle = this.querySelector('h2').textContent;
                if (chartTitle.includes('Payment')) {
                    window.location.href = 'dashboard.php?tab=managePayments';
                } else if (chartTitle.includes('Category')) {
                    window.location.href = 'dashboard.php?tab=viewMenu';
                } else {
                    window.location.href = 'dashboard.php?tab=orders';
                }
            });
        });
    </script>
</body>
</html>