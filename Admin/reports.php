<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once "../includes/db.php";

/* Admin Login Check */
if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] !== "Admin") {
    header("Location: ../login.php");
    exit();
}

/* =====================================================
   DATE FILTER
===================================================== */

$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : '';
$to_date   = isset($_GET['to_date']) ? $_GET['to_date'] : '';

$date_condition = "";
$date_params = [];
$date_types = "";

if (!empty($from_date) && !empty($to_date)) {

    $date_condition = " WHERE DATE(order_date) BETWEEN ? AND ? ";
    $date_params = [$from_date, $to_date];
    $date_types = "ss";

} elseif (!empty($from_date)) {

    $date_condition = " WHERE DATE(order_date) >= ? ";
    $date_params = [$from_date];
    $date_types = "s";

} elseif (!empty($to_date)) {

    $date_condition = " WHERE DATE(order_date) <= ? ";
    $date_params = [$to_date];
    $date_types = "s";
}


/* =====================================================
   SALES / ORDER SUMMARY
===================================================== */

$total_orders = 0;
$total_sales = 0;
$pending_orders = 0;
$delivered_orders = 0;
$cancelled_orders = 0;

$sql = "
    SELECT
        COUNT(*) AS total_orders,
        COALESCE(SUM(total_amount), 0) AS total_sales,
        SUM(CASE WHEN order_status = 'Pending' THEN 1 ELSE 0 END) AS pending_orders,
        SUM(CASE WHEN order_status = 'Delivered' THEN 1 ELSE 0 END) AS delivered_orders,
        SUM(CASE WHEN order_status = 'Cancelled' THEN 1 ELSE 0 END) AS cancelled_orders
    FROM orders
    $date_condition
";

$stmt = $conn->prepare($sql);

if (!empty($date_params)) {
    $stmt->bind_param($date_types, ...$date_params);
}

$stmt->execute();

$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    $total_orders = (int)$row['total_orders'];
    $total_sales = (float)$row['total_sales'];
    $pending_orders = (int)$row['pending_orders'];
    $delivered_orders = (int)$row['delivered_orders'];
    $cancelled_orders = (int)$row['cancelled_orders'];
}

$stmt->close();


/* =====================================================
   ORDER REPORT
===================================================== */

$order_report = [];

$sql = "
    SELECT
        order_id,
        customer_name,
        customer_email,
        total_amount,
        order_status,
        order_date
    FROM orders
    $date_condition
    ORDER BY order_id DESC
";

$stmt = $conn->prepare($sql);

if (!empty($date_params)) {
    $stmt->bind_param($date_types, ...$date_params);
}

$stmt->execute();

$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $order_report[] = $row;
}

$stmt->close();


/* =====================================================
   PRODUCT SALES REPORT
===================================================== */

$product_report = [];

if (!empty($from_date) || !empty($to_date)) {

    $product_date_condition = "";

    if (!empty($from_date) && !empty($to_date)) {
        $product_date_condition = " WHERE DATE(o.order_date) BETWEEN ? AND ? ";
    } elseif (!empty($from_date)) {
        $product_date_condition = " WHERE DATE(o.order_date) >= ? ";
    } elseif (!empty($to_date)) {
        $product_date_condition = " WHERE DATE(o.order_date) <= ? ";
    }

    $sql = "
        SELECT
            od.product_id,
            od.product_name,
            SUM(od.quantity) AS total_quantity,
            SUM(od.subtotal) AS total_sales
        FROM order_details od
        INNER JOIN orders o
            ON od.order_id = o.order_id
        $product_date_condition
        GROUP BY od.product_id, od.product_name
        ORDER BY total_quantity DESC
    ";

    $stmt = $conn->prepare($sql);

    if (!empty($date_params)) {
        $stmt->bind_param($date_types, ...$date_params);
    }

    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $product_report[] = $row;
    }

    $stmt->close();

} else {

    $sql = "
        SELECT
            product_id,
            product_name,
            SUM(quantity) AS total_quantity,
            SUM(subtotal) AS total_sales
        FROM order_details
        GROUP BY product_id, product_name
        ORDER BY total_quantity DESC
    ";

    $result = $conn->query($sql);

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $product_report[] = $row;
        }
    }
}


/* =====================================================
   CUSTOMER REPORT
===================================================== */

$customer_report = [];

$sql = "
    SELECT
        customer_name,
        customer_email,
        COUNT(order_id) AS total_orders,
        COALESCE(SUM(total_amount), 0) AS total_spent
    FROM orders
    $date_condition
    GROUP BY customer_name, customer_email
    ORDER BY total_spent DESC
";

$stmt = $conn->prepare($sql);

if (!empty($date_params)) {
    $stmt->bind_param($date_types, ...$date_params);
}

$stmt->execute();

$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $customer_report[] = $row;
}

$stmt->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Reports | Plantora Admin</title>

    <link rel="stylesheet" href="../CSS/style.css">

    <style>

        body {
            margin: 0;
            background: #f5f7f5;
            font-family: Arial, Helvetica, sans-serif;
            color: #222;
        }

        .reports-page {
            width: 94%;
            max-width: 1400px;
            margin: 35px auto 60px;
        }

        /* Page Header */

        .reports-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            gap: 20px;
        }

        .reports-header h1 {
            margin: 0;
            color: #126b3c;
            font-size: 30px;
        }

        .reports-header p {
            margin: 7px 0 0;
            color: #777;
            font-size: 14px;
        }

        /* Filter */

        .filter-box {
            background: #ffffff;
            padding: 20px;
            border-radius: 12px;
            border: 1px solid #e5e5e5;
            margin-bottom: 25px;
        }

        .filter-box h3 {
            margin: 0 0 15px;
            color: #333;
            font-size: 17px;
        }

        .filter-form {
            display: flex;
            align-items: end;
            gap: 15px;
            flex-wrap: wrap;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .filter-group label {
            font-size: 13px;
            font-weight: 600;
            color: #555;
        }

        .filter-group input {
            width: 170px;
            padding: 10px 12px;
            border: 1px solid #d8d8d8;
            border-radius: 7px;
            font-size: 14px;
            box-sizing: border-box;
        }

        .filter-btn {
            padding: 10px 20px;
            background: #126b3c;
            color: white;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            font-weight: 600;
        }

        .filter-btn:hover {
            background: #0d512d;
        }

        .reset-btn {
            padding: 10px 20px;
            background: #eeeeee;
            color: #333;
            border-radius: 7px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
        }

        /* Statistics */

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 18px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: #ffffff;
            border-radius: 12px;
            padding: 22px;
            border: 1px solid #e8e8e8;
            box-shadow: 0 3px 12px rgba(0,0,0,0.04);
        }

        .stat-card .icon {
            font-size: 28px;
            margin-bottom: 10px;
        }

        .stat-card h3 {
            margin: 0;
            font-size: 13px;
            color: #777;
            font-weight: 600;
        }

        .stat-card .value {
            margin-top: 7px;
            font-size: 25px;
            font-weight: 700;
            color: #126b3c;
        }

        /* Report Section */

        .report-section {
            background: #ffffff;
            border-radius: 12px;
            border: 1px solid #e5e5e5;
            margin-bottom: 30px;
            overflow: hidden;
        }

        .section-header {
            padding: 18px 20px;
            background: #f1f7f2;
            border-bottom: 1px solid #e2e8e3;
        }

        .section-header h2 {
            margin: 0;
            font-size: 19px;
            color: #126b3c;
        }

        .section-header p {
            margin: 5px 0 0;
            color: #777;
            font-size: 13px;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #fafafa;
            color: #444;
            font-size: 13px;
            text-align: left;
            padding: 13px 15px;
            border-bottom: 1px solid #e5e5e5;
            white-space: nowrap;
        }

        td {
            padding: 13px 15px;
            border-bottom: 1px solid #eeeeee;
            font-size: 13px;
            color: #555;
        }

        tr:last-child td {
            border-bottom: none;
        }

        .amount {
            font-weight: 700;
            color: #126b3c;
        }

        /* Status */

        .status {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 11px;
            font-weight: 700;
        }

        .pending {
            background: #fff3cd;
            color: #856404;
        }

        .confirmed {
            background: #d1ecf1;
            color: #0c5460;
        }

        .processing {
            background: #e2d9f3;
            color: #563d7c;
        }

        .shipped {
            background: #cce5ff;
            color: #004085;
        }

        .delivered {
            background: #d4edda;
            color: #155724;
        }

        .cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        /* Empty */

        .empty-report {
            text-align: center;
            padding: 35px 20px;
            color: #777;
        }

        .empty-report .icon {
            font-size: 38px;
            margin-bottom: 10px;
        }

        /* Print */

        .print-btn {
            padding: 10px 18px;
            background: #333;
            color: #fff;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            font-weight: 600;
        }

        .print-btn:hover {
            background: #111;
        }

        /* Responsive */

        @media (max-width: 1100px) {

            .stats-grid {
                grid-template-columns: repeat(3, 1fr);
            }

        }

        @media (max-width: 700px) {

            .reports-page {
                width: 94%;
                margin-top: 25px;
            }

            .reports-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .stats-grid {
                grid-template-columns: 1fr 1fr;
            }

            .filter-form {
                align-items: stretch;
            }

            .filter-group input {
                width: 100%;
            }

        }

        @media (max-width: 450px) {

            .stats-grid {
                grid-template-columns: 1fr;
            }

        }

        /* Print Styling */

        @media print {

            .filter-box,
            .print-btn {
                display: none !important;
            }

            body {
                background: white;
            }

            .reports-page {
                width: 100%;
                max-width: none;
                margin: 0;
            }

            .report-section {
                border: 1px solid #ddd;
                box-shadow: none;
            }

        }
.plantora-header {
    width: 100%;
    height: 75px;
    background: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    border-bottom: 1px solid #e5e5e5;
    box-shadow: 0 2px 10px rgba(0,0,0,0.06);
    margin-bottom: 25px;
    position: relative;
    z-index: 1000;
}

.plantora-logo {
    color: #126b3c;
    text-decoration: none;
    font-family: Georgia, "Times New Roman", serif;
    font-size: 32px;
    font-weight: bold;
    letter-spacing: 4px;
    transition: 0.3s ease;
}

.plantora-logo:hover {
    color: #0b4f2b;
    letter-spacing: 5px;
}
    </style>

</head>

<body>
<div class="plantora-header">
    <a href="../index.php" class="plantora-logo">
        🌿 PLANTORA
    </a>
</div>


<main class="reports-page">

    <!-- PAGE HEADER -->

    <div class="reports-header">

        <div>

            <h1>📊 Reports</h1>

            <p>
                View sales, orders, products and customer reports
            </p>

        </div>

        <button
            type="button"
            class="print-btn"
            onclick="window.print();">

            🖨 Print Report

        </button>

    </div>


    <!-- DATE FILTER -->

    <div class="filter-box">

        <h3>📅 Filter Report by Date</h3>

        <form
            method="GET"
            action="reports.php"
            class="filter-form">

            <div class="filter-group">

                <label>From Date</label>

                <input
                    type="date"
                    name="from_date"
                    value="<?php echo htmlspecialchars($from_date); ?>">

            </div>


            <div class="filter-group">

                <label>To Date</label>

                <input
                    type="date"
                    name="to_date"
                    value="<?php echo htmlspecialchars($to_date); ?>">

            </div>


            <button
                type="submit"
                class="filter-btn">

                Generate Report

            </button>


            <a
                href="reports.php"
                class="reset-btn">

                Reset

            </a>

        </form>

    </div>


    <!-- STATISTICS -->

    <div class="stats-grid">

        <div class="stat-card">

            <div class="icon">📦</div>

            <h3>Total Orders</h3>

            <div class="value">
                <?php echo $total_orders; ?>
            </div>

        </div>


        <div class="stat-card">

            <div class="icon">💰</div>

            <h3>Total Sales</h3>

            <div class="value">
                ₹<?php echo number_format($total_sales, 2); ?>
            </div>

        </div>


        <div class="stat-card">

            <div class="icon">⏳</div>

            <h3>Pending Orders</h3>

            <div class="value">
                <?php echo $pending_orders; ?>
            </div>

        </div>


        <div class="stat-card">

            <div class="icon">🚚</div>

            <h3>Delivered Orders</h3>

            <div class="value">
                <?php echo $delivered_orders; ?>
            </div>

        </div>


        <div class="stat-card">

            <div class="icon">❌</div>

            <h3>Cancelled Orders</h3>

            <div class="value">
                <?php echo $cancelled_orders; ?>
            </div>

        </div>

    </div>


    <!-- ORDER REPORT -->

    <section class="report-section">

        <div class="section-header">

            <h2>📦 Order Report</h2>

            <p>Complete list of customer orders</p>

        </div>


        <?php if (empty($order_report)): ?>

            <div class="empty-report">

                <div class="icon">📭</div>

                No orders found for the selected period.

            </div>

        <?php else: ?>

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>

                            <th>Order ID</th>

                            <th>Customer</th>

                            <th>Email</th>

                            <th>Order Date</th>

                            <th>Amount</th>

                            <th>Status</th>

                        </tr>

                    </thead>

                    <tbody>

                    <?php foreach ($order_report as $order): ?>

                        <?php

                        $status = strtolower(trim($order['order_status']));

                        ?>

                        <tr>

                            <td>
                                #<?php echo htmlspecialchars($order['order_id']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($order['customer_name']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($order['customer_email']); ?>
                            </td>

                            <td>
                                <?php
                                echo date(
                                    "d M Y, h:i A",
                                    strtotime($order['order_date'])
                                );
                                ?>
                            </td>

                            <td class="amount">
                                ₹<?php
                                echo number_format(
                                    (float)$order['total_amount'],
                                    2
                                );
                                ?>
                            </td>

                            <td>

                                <span class="status <?php echo $status; ?>">

                                    <?php
                                    echo htmlspecialchars($order['order_status']);
                                    ?>

                                </span>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </section>


    <!-- PRODUCT REPORT -->

    <section class="report-section">

        <div class="section-header">

            <h2>🌿 Product Sales Report</h2>

            <p>Products ranked by quantity sold</p>

        </div>


        <?php if (empty($product_report)): ?>

            <div class="empty-report">

                <div class="icon">🌱</div>

                No product sales found.

            </div>

        <?php else: ?>

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>

                            <th>Product ID</th>

                            <th>Product Name</th>

                            <th>Quantity Sold</th>

                            <th>Total Sales</th>

                        </tr>

                    </thead>

                    <tbody>

                    <?php foreach ($product_report as $product): ?>

                        <tr>

                            <td>
                                #<?php echo htmlspecialchars($product['product_id']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($product['product_name']); ?>
                            </td>

                            <td>
                                <?php echo (int)$product['total_quantity']; ?>
                            </td>

                            <td class="amount">
                                ₹<?php
                                echo number_format(
                                    (float)$product['total_sales'],
                                    2
                                );
                                ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </section>


    <!-- CUSTOMER REPORT -->

    <section class="report-section">

        <div class="section-header">

            <h2>👥 Customer Report</h2>

            <p>Customer orders and total spending</p>

        </div>


        <?php if (empty($customer_report)): ?>

            <div class="empty-report">

                <div class="icon">👤</div>

                No customer data found.

            </div>

        <?php else: ?>

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>

                            <th>Customer Name</th>

                            <th>Email</th>

                            <th>Total Orders</th>

                            <th>Total Spent</th>

                        </tr>

                    </thead>

                    <tbody>

                    <?php foreach ($customer_report as $customer): ?>

                        <tr>

                            <td>
                                <?php echo htmlspecialchars($customer['customer_name']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($customer['customer_email']); ?>
                            </td>

                            <td>
                                <?php echo (int)$customer['total_orders']; ?>
                            </td>

                            <td class="amount">
                                ₹<?php
                                echo number_format(
                                    (float)$customer['total_spent'],
                                    2
                                );
                                ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </section>

</main>

</body>

</html>