<?php
session_name('admin_session');
session_start();

include 'adminauth.php';

include('dbCon.php');

$total_order = "SELECT COUNT(*) AS total FROM orders";
$total_order_result = $conn->query($total_order);
$total_orders = $total_order_result->fetch_assoc()['total'];

$total_payments = "SELECT COUNT(*) AS total FROM payments";
$total_payments_result = $conn->query($total_payments);
$total_payments = $total_payments_result->fetch_assoc()['total'];

$orders_query = "SELECT orders.*, payments.payment_status AS payment_status 
                FROM orders 
                LEFT JOIN payments ON orders.id = payments.order_id 
                ORDER BY orders.created_at DESC";
$orders_result = $conn->query($orders_query);

$payment_sql = "SELECT payments.*, orders.total_price, orders.status AS order_status 
               FROM payments JOIN orders ON payments.order_id = orders.id 
               ORDER BY payments.created_at DESC";
$payment_result = $conn->query($payment_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Reports</title>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.2.2/css/buttons.dataTables.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .report-container {
            margin: 20px;
            padding: 20px;
            background: #fff;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .report-tabs {
            margin: 20px;
        }
        .report-tabs button {
            padding: 10px 20px;
            margin-right: 10px;
            background: #f0f0f0;
            border: 1px solid #ddd;
            border-radius: 5px;
            cursor: pointer;
        }
        .report-tabs button.active {
            background: #007bff;
            color: white;
            border-color: #007bff;
        }
        .filter-container {
            margin: 20px 0;
        }
        .filter-container input {
            padding: 5px;
            margin-right: 10px;
            border-radius: 5px;
            border: 1px solid #ccc;
        }
        @media print {
            body * { visibility: hidden; }
            .report-container, .report-container * {
                visibility: visible;
                display: block;
            }
            .report-container {
                position: relative;
                width: 100%;
                box-shadow: none;
            }
            table {
                width: 100% !important;
                font-size: 10pt;
            }
            th, td {
                padding: 5px !important;
                white-space: nowrap !important;
            }
            .dataTables_info, .dataTables_length, .dataTables_filter,
            .dt-buttons, .report-tabs, .filter-container {
                display: none;
            }
        }
    </style>
</head>
<body>

    <div class="report-tabs">
        <button id="ordersTab" class="active">Orders Report (<?= $total_orders ?>)</button>
        <button id="paymentsTab">Payments Report (<?= $total_payments ?>)</button>
    </div>

  
    <div class="filter-container">
    <label>From: <input type="date" id="minDate"></label>
    <label>To: <input type="date" id="maxDate"></label>
    <button id="resetFilter" style="padding:5px 10px; margin-left:10px; border:none; background:#dc3545; color:white; border-radius:5px; cursor:pointer;">
        Reset
    </button>
</div>


    <div class="report-container" id="ordersReport">
        <h3>Orders Report</h3>
        <table id="reportTable" class="display nowrap" style="width:100%">
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>User ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Total Price</th>
                    <th>Payment Method</th>
                    <th>Order Status</th>
                    <th>Created At</th>
                    <th>Menu Items</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($orders_result->num_rows > 0): ?>
                    <?php while ($order = $orders_result->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($order['id']) ?></td>
                            <td><?= htmlspecialchars($order['user_id']) ?></td>
                            <td><?= htmlspecialchars($order['name']) ?></td>
                            <td><?= htmlspecialchars($order['email']) ?></td>
                            <td>Rs <?= number_format($order['total_price'], 2) ?></td>
                            <td><?= htmlspecialchars($order['payment_method']) ?></td>
                            <td><?= htmlspecialchars($order['status']) ?></td>
                            <td><?= htmlspecialchars($order['created_at']) ?></td>
                            <td><?= htmlspecialchars($order['menu_item']) ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" class="text-center">No orders found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="report-container" id="paymentsReport" style="display:none;">
        <h3>Payments Report</h3>
        <table id="paymentTable" class="display nowrap" style="width:100%">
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
                </tr>
            </thead>
            <tbody>
                <?php if ($payment_result->num_rows > 0): ?>
                    <?php while ($payment = $payment_result->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($payment['id']) ?></td>
                            <td><?= htmlspecialchars($payment['order_id']) ?></td>
                            <td>Rs <?= number_format($payment['total_price'], 2) ?></td>
                            <td><?= htmlspecialchars($payment['payment_method']) ?></td>
                            <td><?= htmlspecialchars($payment['payment_status']) ?></td>
                            <td><?= htmlspecialchars($payment['transaction_id']) ?></td>
                            <td><?= htmlspecialchars($payment['order_status']) ?></td>
                            <td><?= htmlspecialchars($payment['phone']) ?></td>
                            <td><?= htmlspecialchars($payment['created_at']) ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" class="text-center">No payments found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.2.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.print.min.js"></script>

<script>
$(document).ready(function() {
    var ordersTable = $('#reportTable').DataTable({
        dom: 'Bfrtip',
        buttons: [
            { extend: 'copy', title: 'Orders Report' },
            { extend: 'excel', title: 'Orders Report' },
            { extend: 'pdf', title: 'Orders Report' }
        ],
        scrollX: true,
        pageLength: 50
    });

    var paymentsTable = $('#paymentTable').DataTable({
        dom: 'Bfrtip',
        buttons: [
            { extend: 'copy', title: 'Payments Report' },
            { extend: 'excel', title: 'Payments Report' },
            { extend: 'pdf', title: 'Payments Report' }
        ],
        scrollX: true,
        pageLength: 50
    });

    // Custom filtering function
 
    $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
    var min = $('#minDate').val();
    var max = $('#maxDate').val();
    var createdAt = data[7] || data[8]; // Column index

    // 🚀 If both dates are empty, DON'T filter anything
    if (!min && !max) {
        return true;
    }

    if (min) min = new Date(min);
    if (max) max = new Date(max);
    var date = new Date(createdAt);

    if ((isNaN(min) && isNaN(max)) ||
        (isNaN(min) && date <= max) ||
        (min <= date && isNaN(max)) ||
        (min <= date && date <= max)) {
        return true;
    }
    return false;
});


    // Event listener for date inputs
    $('#minDate, #maxDate').change(function() {
        ordersTable.draw();
        paymentsTable.draw();
    });

    // Tab switching
    $('#ordersTab').click(function() {
        $(this).addClass('active');
        $('#paymentsTab').removeClass('active');
        $('#ordersReport').show();
        $('#paymentsReport').hide();
    });

    $('#paymentsTab').click(function() {
        $(this).addClass('active');
        $('#ordersTab').removeClass('active');
        $('#paymentsReport').show();
        $('#ordersReport').hide();
    });

// Reset button functionality
$('#resetFilter').click(function() {
    $('#minDate').val('');
    $('#maxDate').val('');
    ordersTable.search('').columns().search('').draw();
    paymentsTable.search('').columns().search('').draw();
});});

</script>

</body>
</html>
