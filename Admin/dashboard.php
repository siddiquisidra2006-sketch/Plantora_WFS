<?php
session_start();

require_once "../includes/db.php";

/* ---------- ADMIN LOGIN CHECK ---------- */
if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] !== "Admin") {
    header("Location: ../login.php");
    exit();
}

/* ---------- DATABASE COUNTS ---------- */

$customer_count = 0;
$supplier_count = 0;
$product_count = 0;
$order_count = 0;

/* Customers */
$result = $conn->query("SELECT COUNT(*) AS total FROM customer_mast");
if ($result) {
    $row = $result->fetch_assoc();
    $customer_count = $row["total"];
}

/* Suppliers */
$result = $conn->query("SELECT COUNT(*) AS total FROM supplier_mast");
if ($result) {
    $row = $result->fetch_assoc();
    $supplier_count = $row["total"];
}

/* Products */
$result = $conn->query("SELECT COUNT(*) AS total FROM products");
if ($result) {
    $row = $result->fetch_assoc();
    $product_count = $row["total"];
}

/* Orders */
$result = $conn->query("SELECT COUNT(*) AS total FROM orders");
if ($result) {
    $row = $result->fetch_assoc();
    $order_count = $row["total"];
}

/* ---------- RECENT ORDERS ---------- */

$recent_orders = $conn->query("
    SELECT *
    FROM orders
    ORDER BY order_id DESC
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | Plantora</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f4f7f2;
            color: #333;
        }

        /* SIDEBAR */

        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 250px;
            height: 100vh;
            background: #1f5c3b;
            padding: 25px 15px;
        }

        .logo {
            color: white;
            text-align: center;
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 35px;
        }

        .logo span {
            color: #cde8d2;
        }

        .menu a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 14px 18px;
            margin-bottom: 8px;
            border-radius: 8px;
            transition: 0.3s;
        }

        .menu a:hover,
        .menu a.active {
            background: #397a55;
        }

        .logout {
            position: absolute;
            bottom: 25px;
            left: 15px;
            right: 15px;
        }

        .logout a {
            display: block;
            background: #d9534f;
            color: white;
            text-align: center;
            padding: 12px;
            border-radius: 8px;
            text-decoration: none;
        }

        /* MAIN CONTENT */

        .main {
            margin-left: 250px;
            padding: 30px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .topbar h1 {
            color: #1f5c3b;
        }

        .admin-info {
            background: white;
            padding: 12px 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        /* CARDS */

        .cards {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 35px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.08);
        }

        .card h3 {
            color: #777;
            font-size: 15px;
            margin-bottom: 15px;
        }

        .card .number {
            font-size: 32px;
            font-weight: bold;
            color: #1f5c3b;
        }

        .card a {
            display: inline-block;
            margin-top: 15px;
            color: #397a55;
            text-decoration: none;
            font-size: 14px;
        }

        /* QUICK ACTIONS */

        .section-title {
            margin-bottom: 18px;
            color: #1f5c3b;
        }

        .quick-actions {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 35px;
        }

        .action {
            background: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            text-decoration: none;
            color: #333;
            box-shadow: 0 3px 10px rgba(0,0,0,0.07);
            transition: 0.3s;
        }

        .action:hover {
            transform: translateY(-3px);
        }

        .action .icon {
            font-size: 30px;
            margin-bottom: 10px;
        }

        .action strong {
            color: #1f5c3b;
        }

        /* ORDERS */

        .orders-box {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.08);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 13px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            background: #eef5ef;
            color: #1f5c3b;
        }

        .status {
            padding: 6px 10px;
            border-radius: 15px;
            background: #e8f5e9;
            color: #2e7d32;
            font-size: 13px;
        }

        /* RESPONSIVE */

        @media(max-width: 1000px) {

            .cards {
                grid-template-columns: repeat(2, 1fr);
            }

            .quick-actions {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media(max-width: 700px) {

            .sidebar {
                width: 200px;
            }

            .main {
                margin-left: 200px;
                padding: 20px;
            }

            .cards {
                grid-template-columns: 1fr;
            }

            .quick-actions {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<!-- SIDEBAR -->

<div class="sidebar">

    <div class="logo">
        PLAN<span>TORA</span>
    </div>

    <div class="menu">

        <a href="dashboard.php" class="active">
            🏠 Dashboard
        </a>

        <a href="products.php">
            🌱 Products
        </a>

        <a href="categories.php">
            📂 Categories
        </a>

        <a href="customers.php">
            👥 Customers
        </a>

        <a href="suppliers.php">
            🚚 Suppliers
        </a>

        <a href="orders.php">
            🛒 Orders
        </a>

        <a href="payments.php">
            💳 Payments
        </a>

        <a href="invoices.php">
            🧾 Invoices
        </a>

        <a href="reports.php">
            📊 Reports
        </a>

    </div>

    <div class="logout">
        <a href="../logout.php">
            Logout
        </a>
    </div>

</div>


<!-- MAIN -->

<div class="main">

    <div class="topbar">

        <div>
            <h1>Admin Dashboard</h1>
            <p>Welcome to Plantora Administration</p>
        </div>

        <div class="admin-info">
            👤
            <?php echo htmlspecialchars($_SESSION["user_name"]); ?>
        </div>

    </div>


    <!-- STATISTICS -->

    <div class="cards">

        <div class="card">
            <h3>Total Customers</h3>

            <div class="number">
                <?php echo $customer_count; ?>
            </div>

            <a href="customers.php">
                View Customers →
            </a>
        </div>


        <div class="card">
            <h3>Total Suppliers</h3>

            <div class="number">
                <?php echo $supplier_count; ?>
            </div>

            <a href="suppliers.php">
                View Suppliers →
            </a>
        </div>


        <div class="card">
            <h3>Total Products</h3>

            <div class="number">
                <?php echo $product_count; ?>
            </div>

            <a href="products.php">
                View Products →
            </a>
        </div>


        <div class="card">
            <h3>Total Orders</h3>

            <div class="number">
                <?php echo $order_count; ?>
            </div>

            <a href="orders.php">
                View Orders →
            </a>
        </div>

    </div>


    <!-- QUICK ACTIONS -->

    <h2 class="section-title">
        Quick Actions
    </h2>

    <div class="quick-actions">

        <a href="products.php" class="action">
            <div class="icon">🌱</div>
            <strong>Manage Products</strong>
        </a>

        <a href="customers.php" class="action">
            <div class="icon">👥</div>
            <strong>Manage Customers</strong>
        </a>

        <a href="suppliers.php" class="action">
            <div class="icon">🚚</div>
            <strong>Manage Suppliers</strong>
        </a>

        <a href="orders.php" class="action">
            <div class="icon">🛒</div>
            <strong>Manage Orders</strong>
        </a>

    </div>


    <!-- RECENT ORDERS -->

    <h2 class="section-title">
        Recent Orders
    </h2>

    <div class="orders-box">

        <table>

            <thead>

                <tr>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th>Total</th>
                    <th>Status</th>
                </tr>

            </thead>

            <tbody>

            <?php if ($recent_orders && $recent_orders->num_rows > 0): ?>

                <?php while ($order = $recent_orders->fetch_assoc()): ?>

                    <tr>

                        <td>
                            #<?php echo htmlspecialchars($order["order_id"]); ?>
                        </td>

                        <td>
                            <?php
                            echo isset($order["customer_id"])
                                ? htmlspecialchars($order["customer_id"])
                                : "N/A";
                            ?>
                        </td>

                        <td>
                            <?php
                            echo isset($order["order_date"])
                                ? htmlspecialchars($order["order_date"])
                                : "N/A";
                            ?>
                        </td>

                        <td>
                            <?php
                            echo isset($order["total_amount"])
                                ? "₹" . htmlspecialchars($order["total_amount"])
                                : "N/A";
                            ?>
                        </td>

                        <td>
                            <span class="status">
                                <?php
                                echo isset($order["status"])
                                    ? htmlspecialchars($order["status"])
                                    : "Pending";
                                ?>
                            </span>
                        </td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="5" style="text-align:center;">
                        No orders found.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

</body>
</html>