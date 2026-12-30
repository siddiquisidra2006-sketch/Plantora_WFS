<?php
session_start();

require_once "../includes/db.php";

/* =========================
   ADMIN LOGIN CHECK
========================= */
if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] !== "Admin") {
    header("Location: ../login.php");
    exit();
}

/* =========================
   UPDATE ORDER STATUS
========================= */
if (isset($_POST["update_status"])) {

    $order_id = intval($_POST["order_id"]);
    $order_status = trim($_POST["order_status"]);

    $allowed_statuses = [
        "Pending",
        "Confirmed",
        "Processing",
        "Shipped",
        "Delivered",
        "Cancelled"
    ];

    if (
        $order_id > 0 &&
        in_array($order_status, $allowed_statuses, true)
    ) {

        $stmt = $conn->prepare("
            UPDATE orders
            SET order_status = ?
            WHERE order_id = ?
        ");

        $stmt->bind_param(
            "si",
            $order_status,
            $order_id
        );

        $stmt->execute();
        $stmt->close();

        header("Location: orders.php?updated=1");
        exit();
    }
}

/* =========================
   SEARCH
========================= */
$search = isset($_GET["search"]) ? trim($_GET["search"]) : "";

/* =========================
   ORDER LIST
========================= */

if ($search !== "") {

    $stmt = $conn->prepare("
        SELECT
            order_id,
            user_id,
            customer_name,
            customer_email,
            customer_phone,
            delivery_address,
            city,
            state,
            pincode,
            total_amount,
            order_status,
            order_date
        FROM orders
        WHERE
            CAST(order_id AS CHAR) LIKE ?
            OR customer_name LIKE ?
            OR customer_email LIKE ?
            OR customer_phone LIKE ?
            OR city LIKE ?
            OR order_status LIKE ?
        ORDER BY order_id DESC
    ");

    $searchTerm = "%" . $search . "%";

    $stmt->bind_param(
        "ssssss",
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm
    );

    $stmt->execute();

    $orders = $stmt->get_result();

} else {

    $orders = $conn->query("
        SELECT
            order_id,
            user_id,
            customer_name,
            customer_email,
            customer_phone,
            delivery_address,
            city,
            state,
            pincode,
            total_amount,
            order_status,
            order_date
        FROM orders
        ORDER BY order_id DESC
    ");
}

/* =========================
   STATISTICS
========================= */

$totalOrders = 0;
$pendingOrders = 0;
$deliveredOrders = 0;
$totalSales = 0;

$result = $conn->query("
    SELECT
        COUNT(*) AS total_orders,
        COALESCE(SUM(total_amount), 0) AS total_sales
    FROM orders
");

if ($result) {

    $row = $result->fetch_assoc();

    $totalOrders = intval($row["total_orders"]);
    $totalSales = floatval($row["total_sales"]);
}


$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM orders
    WHERE order_status = 'Pending'
");

if ($result) {

    $row = $result->fetch_assoc();

    $pendingOrders = intval($row["total"]);
}


$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM orders
    WHERE order_status = 'Delivered'
");

if ($result) {

    $row = $result->fetch_assoc();

    $deliveredOrders = intval($row["total"]);
}


$displayedOrders = $orders ? $orders->num_rows : 0;


/* =========================
   STATUS CLASS
========================= */

function getStatusClass($status)
{
    $status = strtolower(trim($status));

    switch ($status) {

        case "delivered":
            return "status-delivered";

        case "shipped":
            return "status-shipped";

        case "confirmed":
            return "status-confirmed";

        case "processing":
            return "status-processing";

        case "cancelled":
            return "status-cancelled";

        case "pending":
        default:
            return "status-pending";
    }
}

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Orders | Plantora Admin</title>

    <style>

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #f4f8f6;
            color: #183b2b;
        }

        /* =========================
           SIDEBAR
        ========================= */

        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 358px;
            height: 100vh;
            background: linear-gradient(180deg, #14532d, #176b43);
            color: white;
            padding: 45px 24px;
            overflow-y: auto;
        }

        .logo {
            font-size: 40px;
            font-weight: bold;
            text-align: center;
            letter-spacing: 1px;
            margin-bottom: 65px;
        }

        .menu {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .menu a {
            display: flex;
            align-items: center;
            gap: 20px;
            color: white;
            text-decoration: none;
            padding: 17px 25px;
            border-radius: 13px;
            font-size: 21px;
            transition: 0.2s;
        }

        .menu a:hover {
            background: rgba(255,255,255,0.12);
        }

        .menu a.active {
            background: white;
            color: #17643f;
            font-weight: bold;
        }

        .menu-icon {
            width: 28px;
            text-align: center;
            font-size: 22px;
        }

        .logout {
            margin-top: 15px;
            background: rgba(255,255,255,0.12);
        }

        /* =========================
           MAIN
        ========================= */

        .main {
            margin-left: 358px;
            padding: 55px;
            min-height: 100vh;
        }

        .top-section {
            margin-bottom: 35px;
        }

        .page-title {
            font-size: 43px;
            font-weight: 700;
            color: #145c3b;
        }

        .subtitle {
            margin-top: 10px;
            font-size: 20px;
            color: #708078;
        }

        /* =========================
           STATISTICS
        ========================= */

        .stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 22px;
            margin-bottom: 35px;
        }

        .stat-card {
            background: white;
            border-radius: 18px;
            padding: 25px;
            display: flex;
            align-items: center;
            gap: 17px;
            box-shadow: 0 5px 18px rgba(0,0,0,0.05);
        }

        .stat-icon {
            width: 62px;
            height: 62px;
            border-radius: 15px;
            background: #edf7f1;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            flex-shrink: 0;
        }

        .stat-label {
            color: #777;
            font-size: 15px;
            margin-bottom: 5px;
        }

        .stat-number {
            font-size: 29px;
            font-weight: bold;
            color: #155d3d;
        }

        /* =========================
           SEARCH
        ========================= */

        .search-box {
            background: white;
            padding: 25px;
            border-radius: 18px;
            margin-bottom: 35px;
            box-shadow: 0 5px 18px rgba(0,0,0,0.04);
        }

        .search-form {
            display: flex;
            gap: 15px;
        }

        .search-input {
            flex: 1;
            padding: 17px 20px;
            border: 1px solid #d8dedb;
            border-radius: 12px;
            font-size: 18px;
            outline: none;
        }

        .search-input:focus {
            border-color: #19704a;
        }

        .search-btn {
            border: none;
            background: #176b43;
            color: white;
            padding: 0 30px;
            border-radius: 12px;
            font-size: 17px;
            font-weight: bold;
            cursor: pointer;
        }

        .search-btn:hover {
            background: #145c3b;
        }

        .clear-btn {
            display: flex;
            align-items: center;
            padding: 0 20px;
            background: #edf1ef;
            color: #315344;
            text-decoration: none;
            border-radius: 12px;
            font-weight: bold;
        }

        /* =========================
           ALERT
        ========================= */

        .alert {
            padding: 15px 20px;
            background: #e8f7ee;
            color: #17643f;
            border-radius: 12px;
            margin-bottom: 25px;
            font-weight: bold;
        }

        /* =========================
           ORDERS TABLE
        ========================= */

        .table-card {
            background: white;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 5px 18px rgba(0,0,0,0.05);
        }

        .table-header {
            padding: 28px 32px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .table-title {
            font-size: 26px;
            font-weight: bold;
            color: #145c3b;
        }

        .count {
            color: #718078;
            font-size: 17px;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1200px;
        }

        th {
            background: #edf6f1;
            color: #296548;
            padding: 19px 18px;
            text-align: left;
            font-size: 14px;
            text-transform: uppercase;
            white-space: nowrap;
        }

        td {
            padding: 18px;
            border-bottom: 1px solid #edf0ee;
            color: #35463e;
            font-size: 15px;
            vertical-align: middle;
        }

        tr:hover td {
            background: #fafcfb;
        }

        .order-id {
            font-weight: bold;
            color: #176b43;
        }

        .customer-name {
            font-weight: bold;
            color: #183d2d;
            margin-bottom: 4px;
        }

        .customer-email {
            color: #718078;
            font-size: 13px;
        }

        .phone {
            white-space: nowrap;
        }

        .address {
            max-width: 240px;
            line-height: 1.4;
        }

        .amount {
            font-weight: bold;
            color: #155d3d;
            white-space: nowrap;
        }

        .order-date {
            white-space: nowrap;
            color: #56675f;
        }

        /* =========================
           STATUS
        ========================= */

        .status-badge {
            display: inline-block;
            padding: 8px 13px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
            white-space: nowrap;
        }

        .status-pending {
            background: #fff4d8;
            color: #a16b00;
        }

        .status-confirmed {
            background: #e5f1ff;
            color: #1764a0;
        }

        .status-processing {
            background: #eee8ff;
            color: #6345a3;
        }

        .status-shipped {
            background: #e4f7f5;
            color: #17776f;
        }

        .status-delivered {
            background: #e4f7eb;
            color: #18723f;
        }

        .status-cancelled {
            background: #ffe8e8;
            color: #c53636;
        }

        /* =========================
           STATUS FORM
        ========================= */

        .status-form {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .status-select {
            padding: 9px 10px;
            border: 1px solid #d5ded9;
            border-radius: 8px;
            background: white;
            font-size: 13px;
            color: #355247;
            outline: none;
        }

        .update-btn {
            border: none;
            background: #176b43;
            color: white;
            padding: 9px 12px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 12px;
            font-weight: bold;
        }

        .update-btn:hover {
            background: #145c3b;
        }

        /* =========================
           VIEW BUTTON
        ========================= */

        .view-btn {
            border: none;
            background: #edf6f1;
            color: #176b43;
            padding: 9px 13px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            font-size: 13px;
        }

        .view-btn:hover {
            background: #dcefe5;
        }

        /* =========================
           ORDER DETAILS
        ========================= */

        .details-row {
            display: none;
        }

        .details-row.show {
            display: table-row;
        }

        .details-box {
            background: #f7faf8;
            padding: 22px 30px;
        }

        .details-title {
            font-size: 18px;
            font-weight: bold;
            color: #17643f;
            margin-bottom: 15px;
        }

        .details-table {
            width: 100%;
            min-width: 600px;
            background: white;
            border-radius: 10px;
            overflow: hidden;
        }

        .details-table th {
            font-size: 12px;
            padding: 12px;
        }

        .details-table td {
            padding: 12px;
            font-size: 14px;
        }

        .details-total {
            text-align: right;
            margin-top: 12px;
            font-size: 16px;
            font-weight: bold;
            color: #155d3d;
        }

        /* =========================
           EMPTY
        ========================= */

        .empty {
            text-align: center;
            padding: 70px 20px;
            color: #777;
        }

        .empty-icon {
            font-size: 55px;
            margin-bottom: 15px;
        }

        .empty h3 {
            font-size: 23px;
            color: #315344;
            margin-bottom: 8px;
        }

        /* =========================
           RESPONSIVE
        ========================= */

        @media (max-width: 1200px) {

            .stats {
                grid-template-columns: repeat(2, 1fr);
            }

        }

        @media (max-width: 1000px) {

            .sidebar {
                width: 230px;
            }

            .main {
                margin-left: 230px;
                padding: 30px;
            }

            .logo {
                font-size: 28px;
            }

            .menu a {
                font-size: 17px;
                padding: 14px;
            }

        }

        @media (max-width: 650px) {

            .stats {
                grid-template-columns: 1fr;
            }

            .search-form {
                flex-direction: column;
            }

            .search-btn {
                padding: 14px;
            }

        }

    </style>

</head>

<body>


<!-- =========================
     SIDEBAR
========================= -->

<div class="sidebar">

    <div class="logo">
        PLANTORA
    </div>

    <div class="menu">

        <a href="dashboard.php">
            <span class="menu-icon">🏠</span>
            <span>Dashboard</span>
        </a>

        <a href="products.php">
            <span class="menu-icon">🌱</span>
            <span>Products</span>
        </a>

        <a href="categories.php">
            <span class="menu-icon">📁</span>
            <span>Categories</span>
        </a>

        <a href="customers.php">
            <span class="menu-icon">👥</span>
            <span>Customers</span>
        </a>

        <a href="suppliers.php">
            <span class="menu-icon">🚚</span>
            <span>Suppliers</span>
        </a>

        <a href="orders.php" class="active">
            <span class="menu-icon">🛒</span>
            <span>Orders</span>
        </a>

        <a href="invoices.php">
            <span class="menu-icon">🧾</span>
            <span>Invoices</span>
        </a>

        <a href="reports.php">
            <span class="menu-icon">📊</span>
            <span>Reports</span>
        </a>

        <a href="stock_requests.php">
            <span class="menu-icon">📦</span>
            <span>Stock Requests</span>
        </a>

        <a href="../logout.php" class="logout">
            <span class="menu-icon">↪</span>
            <span>Logout</span>
        </a>

    </div>

</div>


<!-- =========================
     MAIN
========================= -->

<div class="main">


    <div class="top-section">

        <div class="page-title">
            Orders
        </div>

        <div class="subtitle">
            Manage and track Plantora customer orders
        </div>

    </div>


    <!-- =========================
         SUCCESS MESSAGE
    ========================= -->

    <?php if (isset($_GET["updated"])): ?>

        <div class="alert">
            ✓ Order status updated successfully.
        </div>

    <?php endif; ?>


    <!-- =========================
         STATISTICS
    ========================= -->

    <div class="stats">


        <div class="stat-card">

            <div class="stat-icon">
                🛒
            </div>

            <div>

                <div class="stat-label">
                    Total Orders
                </div>

                <div class="stat-number">
                    <?= $totalOrders ?>
                </div>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon">
                ⏳
            </div>

            <div>

                <div class="stat-label">
                    Pending Orders
                </div>

                <div class="stat-number">
                    <?= $pendingOrders ?>
                </div>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon">
                ✅
            </div>

            <div>

                <div class="stat-label">
                    Delivered Orders
                </div>

                <div class="stat-number">
                    <?= $deliveredOrders ?>
                </div>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon">
                💰
            </div>

            <div>

                <div class="stat-label">
                    Total Sales
                </div>

                <div class="stat-number">
                    ₹<?= number_format($totalSales, 2) ?>
                </div>

            </div>

        </div>


    </div>


    <!-- =========================
         SEARCH
    ========================= -->

    <div class="search-box">

        <form method="GET" class="search-form">

            <input
                type="text"
                name="search"
                class="search-input"
                placeholder="Search order ID, customer, email, mobile, city or status..."
                value="<?= htmlspecialchars($search) ?>"
            >

            <button type="submit" class="search-btn">
                🔍 Search
            </button>


            <?php if ($search !== ""): ?>

                <a href="orders.php" class="clear-btn">
                    Clear
                </a>

            <?php endif; ?>

        </form>

    </div>


    <!-- =========================
         ORDER TABLE
    ========================= -->

    <div class="table-card">


        <div class="table-header">

            <div class="table-title">
                Order List
            </div>

            <div class="count">
                <?= $displayedOrders ?> order(s) displayed
            </div>

        </div>


        <div class="table-wrapper">


            <?php if ($orders && $orders->num_rows > 0): ?>


                <table>

                    <thead>

                        <tr>

                            <th>Order ID</th>

                            <th>Customer</th>

                            <th>Phone</th>

                            <th>Delivery Address</th>

                            <th>Total</th>

                            <th>Status</th>

                            <th>Order Date</th>

                            <th>Products</th>

                            <th>Update</th>

                        </tr>

                    </thead>


                    <tbody>


                    <?php while ($order = $orders->fetch_assoc()): ?>


                        <tr>

                            <!-- ORDER ID -->

                            <td>

                                <span class="order-id">

                                    #<?= htmlspecialchars($order["order_id"]) ?>

                                </span>

                            </td>


                            <!-- CUSTOMER -->

                            <td>

                                <div class="customer-name">

                                    <?= htmlspecialchars($order["customer_name"]) ?>

                                </div>

                                <div class="customer-email">

                                    <?= htmlspecialchars($order["customer_email"]) ?>

                                </div>

                            </td>


                            <!-- PHONE -->

                            <td>

                                <span class="phone">

                                    <?= htmlspecialchars($order["customer_phone"]) ?>

                                </span>

                            </td>


                            <!-- ADDRESS -->

                            <td>

                                <div class="address">

                                    <?= htmlspecialchars($order["delivery_address"]) ?>

                                    <br>

                                    <?= htmlspecialchars($order["city"]) ?>,

                                    <?= htmlspecialchars($order["state"]) ?>

                                    -

                                    <?= htmlspecialchars($order["pincode"]) ?>

                                </div>

                            </td>


                            <!-- TOTAL -->

                            <td>

                                <span class="amount">

                                    ₹<?= number_format(
                                        floatval($order["total_amount"]),
                                        2
                                    ) ?>

                                </span>

                            </td>


                            <!-- STATUS -->

                            <td>

                                <span class="status-badge <?= getStatusClass($order["order_status"]) ?>">

                                    <?= htmlspecialchars($order["order_status"]) ?>

                                </span>

                            </td>


                            <!-- DATE -->

                            <td>

                                <span class="order-date">

                                    <?= date(
                                        "d M Y",
                                        strtotime($order["order_date"])
                                    ) ?>

                                    <br>

                                    <small>

                                        <?= date(
                                            "h:i A",
                                            strtotime($order["order_date"])
                                        ) ?>

                                    </small>

                                </span>

                            </td>


                            <!-- PRODUCTS -->

                            <td>

                                <button
                                    type="button"
                                    class="view-btn"
                                    onclick="toggleDetails(<?= intval($order["order_id"]) ?>)"
                                >

                                    👁 View

                                </button>

                            </td>


                            <!-- UPDATE STATUS -->

                            <td>

                                <form
                                    method="POST"
                                    class="status-form"
                                >

                                    <input
                                        type="hidden"
                                        name="order_id"
                                        value="<?= intval($order["order_id"]) ?>"
                                    >

                                    <select
                                        name="order_status"
                                        class="status-select"
                                    >

                                        <?php

                                        $statuses = [
                                            "Pending",
                                            "Confirmed",
                                            "Processing",
                                            "Shipped",
                                            "Delivered",
                                            "Cancelled"
                                        ];

                                        foreach ($statuses as $status):

                                        ?>

                                            <option
                                                value="<?= htmlspecialchars($status) ?>"
                                                <?= strtolower($status) === strtolower($order["order_status"]) ? "selected" : "" ?>
                                            >

                                                <?= htmlspecialchars($status) ?>

                                            </option>

                                        <?php endforeach; ?>

                                    </select>


                                    <button
                                        type="submit"
                                        name="update_status"
                                        class="update-btn"
                                    >

                                        Update

                                    </button>

                                </form>

                            </td>

                        </tr>


                        <!-- =========================
                             ORDER DETAILS ROW
                        ========================= -->

                        <tr
                            id="details-<?= intval($order["order_id"]) ?>"
                            class="details-row"
                        >

                            <td colspan="9">


                                <div class="details-box">


                                    <div class="details-title">

                                        🛒 Products in Order #<?= intval($order["order_id"]) ?>

                                    </div>


                                    <?php

                                    $detailOrderId = intval($order["order_id"]);

                                    $detailStmt = $conn->prepare("
                                        SELECT
                                            order_detail_id,
                                            product_id,
                                            product_name,
                                            quantity,
                                            price,
                                            subtotal
                                        FROM order_details
                                        WHERE order_id = ?
                                        ORDER BY order_detail_id ASC
                                    ");

                                    $detailStmt->bind_param(
                                        "i",
                                        $detailOrderId
                                    );

                                    $detailStmt->execute();

                                    $details = $detailStmt->get_result();

                                    ?>


                                    <?php if ($details && $details->num_rows > 0): ?>


                                        <table class="details-table">

                                            <thead>

                                                <tr>

                                                    <th>Product ID</th>

                                                    <th>Product Name</th>

                                                    <th>Quantity</th>

                                                    <th>Price</th>

                                                    <th>Subtotal</th>

                                                </tr>

                                            </thead>


                                            <tbody>


                                            <?php

                                            $calculatedTotal = 0;

                                            while ($detail = $details->fetch_assoc()):

                                                $calculatedTotal += floatval(
                                                    $detail["subtotal"]
                                                );

                                            ?>


                                                <tr>

                                                    <td>

                                                        #<?= htmlspecialchars(
                                                            $detail["product_id"]
                                                        ) ?>

                                                    </td>

                                                    <td>

                                                        <?= htmlspecialchars(
                                                            $detail["product_name"]
                                                        ) ?>

                                                    </td>

                                                    <td>

                                                        <?= htmlspecialchars(
                                                            $detail["quantity"]
                                                        ) ?>

                                                    </td>

                                                    <td>

                                                        ₹<?= number_format(
                                                            floatval($detail["price"]),
                                                            2
                                                        ) ?>

                                                    </td>

                                                    <td>

                                                        ₹<?= number_format(
                                                            floatval($detail["subtotal"]),
                                                            2
                                                        ) ?>

                                                    </td>

                                                </tr>


                                            <?php endwhile; ?>


                                            </tbody>

                                        </table>


                                        <div class="details-total">

                                            Order Total:

                                            ₹<?= number_format(
                                                floatval($order["total_amount"]),
                                                2
                                            ) ?>

                                        </div>


                                    <?php else: ?>


                                        <div class="empty">

                                            <div class="empty-icon">
                                                📦
                                            </div>

                                            <h3>
                                                No Products Found
                                            </h3>

                                            <p>
                                                No order details are available for this order.
                                            </p>

                                        </div>


                                    <?php endif; ?>


                                    <?php $detailStmt->close(); ?>


                                </div>


                            </td>

                        </tr>


                    <?php endwhile; ?>


                    </tbody>

                </table>


            <?php else: ?>


                <div class="empty">

                    <div class="empty-icon">
                        🛒
                    </div>

                    <h3>
                        No Orders Found
                    </h3>

                    <p>

                        <?php if ($search !== ""): ?>

                            No order matches your search.

                        <?php else: ?>

                            There are currently no orders.

                        <?php endif; ?>

                    </p>

                </div>


            <?php endif; ?>


        </div>

    </div>


</div>


<!-- =========================
     JAVASCRIPT
========================= -->

<script>

function toggleDetails(orderId) {

    const row = document.getElementById(
        "details-" + orderId
    );

    if (!row) {
        return;
    }

    if (row.classList.contains("show")) {

        row.classList.remove("show");

    } else {

        row.classList.add("show");

    }

}

</script>


</body>

</html>