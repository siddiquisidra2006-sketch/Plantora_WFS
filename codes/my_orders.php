<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once "includes/db.php";

/* Customer must be logged in */
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Customer') {
    header("Location: login.php");
    exit();
}

/* Get logged-in customer's ID */
$user_id = (int) $_SESSION['user_id'];

$orders = [];

/* Get only this customer's orders */
$stmt = $conn->prepare("
    SELECT
        order_id,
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
    WHERE user_id = ?
    ORDER BY order_id DESC
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $orders[] = $row;
}

$stmt->close();
?>



<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Orders - Plantora</title>

    <link rel="stylesheet" href="CSS/style.css">

    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f7f9f7;
            color: #222;
        }

        .orders-page {
            width: 92%;
            max-width: 1200px;
            margin: 40px auto 60px;
        }

        .orders-title {
            text-align: center;
            margin-bottom: 35px;
        }

        .orders-title h1 {
            margin: 0;
            font-size: 32px;
            color: #126b3c;
        }

        .orders-title p {
            margin-top: 8px;
            color: #777;
            font-size: 15px;
        }

        /* No Orders */

        .no-orders {
            background: #ffffff;
            border-radius: 15px;
            padding: 50px 20px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.06);
        }

        .no-orders .icon {
            font-size: 55px;
            margin-bottom: 15px;
        }

        .no-orders h2 {
            margin: 0 0 10px;
            color: #333;
        }

        .no-orders p {
            color: #777;
            margin-bottom: 25px;
        }

        .shop-btn {
            display: inline-block;
            padding: 12px 25px;
            background: #126b3c;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 14px;
        }

        .shop-btn:hover {
            background: #0e5630;
        }

        /* Order Card */

        .order-card {
            background: #ffffff;
            border-radius: 15px;
            margin-bottom: 25px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.07);
            overflow: hidden;
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 18px 22px;
            background: #f1f7f2;
            border-bottom: 1px solid #e4e9e5;
        }

        .order-number {
            font-size: 17px;
            font-weight: bold;
            color: #222;
        }

        .order-date {
            font-size: 13px;
            color: #777;
            margin-top: 5px;
        }

        /* Status */

        .status {
            padding: 7px 13px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-transform: capitalize;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-confirmed {
            background: #d1ecf1;
            color: #0c5460;
        }

        .status-processing {
            background: #e2d9f3;
            color: #563d7c;
        }

        .status-shipped {
            background: #cce5ff;
            color: #004085;
        }

        .status-delivered {
            background: #d4edda;
            color: #155724;
        }

        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        /* Order Body */

        .order-body {
            padding: 22px;
        }

        .order-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
        }

        .order-section h3 {
            margin: 0 0 12px;
            font-size: 15px;
            color: #126b3c;
        }

        .order-section p {
            margin: 6px 0;
            font-size: 14px;
            color: #555;
            line-height: 1.5;
        }

        .order-section strong {
            color: #333;
        }

        /* Total */

        .order-total {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 22px;
            padding-top: 18px;
            border-top: 1px solid #eeeeee;
        }

        .total-label {
            font-size: 15px;
            font-weight: bold;
            color: #333;
        }

        .total-amount {
            font-size: 20px;
            font-weight: bold;
            color: #126b3c;
        }

        /* Tracking Button */

        .order-actions {
            margin-top: 18px;
            display: flex;
            justify-content: flex-end;
        }

        .tracking-btn {
            display: inline-block;
            padding: 10px 18px;
            background: #126b3c;
            color: #ffffff;
            text-decoration: none;
            border-radius: 7px;
            font-size: 13px;
            font-weight: bold;
        }

        .tracking-btn:hover {
            background: #0e5630;
        }

        /* Mobile */

        @media (max-width: 700px) {

            .orders-page {
                width: 94%;
                margin-top: 25px;
            }

            .orders-title h1 {
                font-size: 27px;
            }

            .order-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
            }

            .order-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            .order-total {
                flex-direction: column;
                align-items: flex-start;
                gap: 7px;
            }

            .order-actions {
                justify-content: flex-start;
            }
        }

        /* =====================================================
   MY ORDERS - CATEGORY DROPDOWN FIX
===================================================== */

        .top-header {
            position: relative !important;
            z-index: 99999 !important;
            overflow: visible !important;
        }

        .main-nav {
            position: relative !important;
            overflow: visible !important;
            z-index: 100000 !important;
        }

        .category-dropdown {
            position: relative !important;
            z-index: 100001 !important;
        }

        .category-dropdown-menu {
            display: none !important;
            position: absolute !important;
            top: calc(100% + 5px) !important;
            left: 0 !important;
            width: 220px !important;
            max-height: 400px !important;
            overflow-y: auto !important;
            overflow-x: hidden !important;
            background: #ffffff !important;
            border: 1px solid #dddddd !important;
            border-radius: 8px !important;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15) !important;
            z-index: 100002 !important;
            padding: 6px 0 !important;
        }

        .category-dropdown:hover .category-dropdown-menu {
            display: block !important;
        }

        .category-dropdown-menu a {
            display: block !important;
            width: 100% !important;
            box-sizing: border-box !important;
            padding: 10px 15px !important;
            color: #333333 !important;
            background: #ffffff !important;
            text-decoration: none !important;
            font-family: Arial, Helvetica, sans-serif !important;
            font-size: 14px !important;
            font-weight: 500 !important;
            line-height: 1.4 !important;
            white-space: nowrap !important;
        }

        .category-dropdown-menu a:hover {
            background: #f1f7f2 !important;
            color: #126b3c !important;
        }
    </style>
</head>

<body>

    <?php include("includes/navbar.php"); ?>
    <div class="orders-page">

        <div class="orders-title">
            <h1>My Orders</h1>
            <p>View and track all your Plantora orders</p>
        </div>


        <?php if (empty($orders)): ?>

            <!-- No Orders -->

            <div class="no-orders">

                <div class="icon">📦</div>

                <h2>No Orders Yet</h2>

                <p>
                    You haven't placed any orders yet.
                </p>

                <a href="products.php" class="shop-btn">
                    Continue Shopping
                </a>

            </div>

        <?php else: ?>


            <?php foreach ($orders as $order): ?>

                <?php

                $status = strtolower(trim($order['order_status']));

                $status_class = 'status-pending';

                if ($status === 'confirmed') {
                    $status_class = 'status-confirmed';
                } elseif ($status === 'processing') {
                    $status_class = 'status-processing';
                } elseif ($status === 'shipped') {
                    $status_class = 'status-shipped';
                } elseif ($status === 'delivered') {
                    $status_class = 'status-delivered';
                } elseif ($status === 'cancelled') {
                    $status_class = 'status-cancelled';
                }

                ?>


                <div class="order-card">

                    <!-- Order Header -->

                    <div class="order-header">

                        <div>

                            <div class="order-number">
                                Order #<?php echo htmlspecialchars($order['order_id']); ?>
                            </div>

                            <div class="order-date">
                                Placed on
                                <?php
                                echo date(
                                    "d M Y, h:i A",
                                    strtotime($order['order_date'])
                                );
                                ?>
                            </div>

                        </div>


                        <div class="status <?php echo $status_class; ?>">

                            <?php
                            echo htmlspecialchars($order['order_status']);
                            ?>

                        </div>

                    </div>


                    <!-- Order Body -->

                    <div class="order-body">

                        <div class="order-grid">


                            <!-- Customer Information -->

                            <div class="order-section">

                                <h3>👤 Customer Details</h3>

                                <p>
                                    <strong>Name:</strong>
                                    <?php
                                    echo htmlspecialchars(
                                        $order['customer_name']
                                    );
                                    ?>
                                </p>

                                <p>
                                    <strong>Email:</strong>
                                    <?php
                                    echo htmlspecialchars(
                                        $order['customer_email']
                                    );
                                    ?>
                                </p>

                                <p>
                                    <strong>Phone:</strong>
                                    <?php
                                    echo htmlspecialchars(
                                        $order['customer_phone']
                                    );
                                    ?>
                                </p>

                            </div>


                            <!-- Delivery Information -->

                            <div class="order-section">

                                <h3>📍 Delivery Address</h3>

                                <p>
                                    <?php
                                    echo htmlspecialchars(
                                        $order['delivery_address']
                                    );
                                    ?>
                                </p>

                                <p>
                                    <?php
                                    echo htmlspecialchars(
                                        $order['city']
                                    );
                                    ?>,

                                    <?php
                                    echo htmlspecialchars(
                                        $order['state']
                                    );
                                    ?>
                                </p>

                                <p>
                                    <strong>Pincode:</strong>
                                    <?php
                                    echo htmlspecialchars(
                                        $order['pincode']
                                    );
                                    ?>
                                </p>

                            </div>

                        </div>


                        <!-- Total -->

                        <div class="order-total">

                            <span class="total-label">
                                Order Total
                            </span>

                            <span class="total-amount">
                                ₹<?php
                                echo number_format(
                                    (float) $order['total_amount'],
                                    2
                                );
                                ?>
                            </span>

                        </div>


                        <!-- Tracking -->

                        <div class="order-actions">

                            <a href="order_tracking.php?order_id=<?php echo urlencode($order['order_id']); ?>"
                                class="tracking-btn">
                                📦 Track Order
                            </a>

                        </div>

                    </div>

                </div>


            <?php endforeach; ?>


        <?php endif; ?>

    </div>


</body>

</html>