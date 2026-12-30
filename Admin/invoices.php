<?php

session_start();

require_once "../includes/db.php";


/* =========================================================
   ADMIN LOGIN CHECK
========================================================= */

if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["user_role"]) ||
    $_SESSION["user_role"] !== "Admin"
) {
    header("Location: ../login.php");
    exit();
}


/* =========================================================
   CREATE INVOICES TABLE IF IT DOES NOT EXIST
========================================================= */

$conn->query("
    CREATE TABLE IF NOT EXISTS invoices (
        invoice_id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL UNIQUE,
        invoice_number VARCHAR(50) NOT NULL UNIQUE,
        invoice_status VARCHAR(30) NOT NULL DEFAULT 'Generated',
        invoice_date TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ON UPDATE CURRENT_TIMESTAMP
    )
");


/* =========================================================
   GENERATE INVOICES FOR ORDERS THAT DO NOT HAVE ONE
========================================================= */

$orderResult = $conn->query("
    SELECT order_id
    FROM orders
    ORDER BY order_id ASC
");

if ($orderResult) {

    while ($order = $orderResult->fetch_assoc()) {

        $orderId = intval($order["order_id"]);

        $check = $conn->prepare("
            SELECT invoice_id
            FROM invoices
            WHERE order_id = ?
            LIMIT 1
        ");

        $check->bind_param("i", $orderId);
        $check->execute();

        $result = $check->get_result();

        if ($result->num_rows === 0) {

            $invoiceNumber = "INV-" . date("Y") . "-" .
                str_pad($orderId, 6, "0", STR_PAD_LEFT);

            $insert = $conn->prepare("
                INSERT IGNORE INTO invoices
                (
                    order_id,
                    invoice_number,
                    invoice_status
                )
                VALUES (?, ?, 'Generated')
            ");

            $insert->bind_param(
                "is",
                $orderId,
                $invoiceNumber
            );

            $insert->execute();
            $insert->close();
        }

        $check->close();
    }
}


/* =========================================================
   VARIABLES
========================================================= */

$message = "";
$error = "";


/* =========================================================
   DELETE INVOICE
   NOTE:
   This deletes ONLY the invoice record.
   The customer's order remains safe.
========================================================= */

if (isset($_POST["delete_invoice"])) {

    $invoiceId = intval($_POST["invoice_id"]);

    if ($invoiceId > 0) {

        $stmt = $conn->prepare("
            DELETE FROM invoices
            WHERE invoice_id = ?
        ");

        $stmt->bind_param("i", $invoiceId);

        if ($stmt->execute()) {

            $message = "Invoice deleted successfully.";

        } else {

            $error = "Unable to delete invoice.";
        }

        $stmt->close();
    }
}


/* =========================================================
   UPDATE INVOICE
========================================================= */

if (isset($_POST["update_invoice"])) {

    $invoiceId = intval($_POST["invoice_id"]);

    $invoiceNumber = trim($_POST["invoice_number"]);
    $invoiceStatus = trim($_POST["invoice_status"]);

    if (
        $invoiceId > 0 &&
        $invoiceNumber !== "" &&
        $invoiceStatus !== ""
    ) {

        $stmt = $conn->prepare("
            UPDATE invoices
            SET
                invoice_number = ?,
                invoice_status = ?
            WHERE invoice_id = ?
        ");

        $stmt->bind_param(
            "ssi",
            $invoiceNumber,
            $invoiceStatus,
            $invoiceId
        );

        if ($stmt->execute()) {

            $message = "Invoice updated successfully.";

        } else {

            if ($conn->errno == 1062) {

                $error = "Invoice number already exists.";

            } else {

                $error = "Unable to update invoice.";
            }
        }

        $stmt->close();
    }
}


/* =========================================================
   EDIT ORDER / CUSTOMER DETAILS
========================================================= */

if (isset($_POST["save_invoice_details"])) {

    $orderId = intval($_POST["order_id"]);

    $customerName = trim($_POST["customer_name"]);
    $customerEmail = trim($_POST["customer_email"]);
    $customerPhone = trim($_POST["customer_phone"]);

    $deliveryAddress = trim($_POST["delivery_address"]);
    $city = trim($_POST["city"]);
    $state = trim($_POST["state"]);
    $pincode = trim($_POST["pincode"]);

    $totalAmount = floatval($_POST["total_amount"]);
    $orderStatus = trim($_POST["order_status"]);

    $paymentMethod = trim($_POST["payment_method"]);
    $paymentAmount = floatval($_POST["payment_amount"]);
    $paymentStatus = trim($_POST["payment_status"]);
    $transactionId = trim($_POST["transaction_id"]);


    if ($orderId > 0) {

        $conn->begin_transaction();

        try {

            /* =========================================
               UPDATE ORDER
            ========================================= */

            $stmt = $conn->prepare("
                UPDATE orders
                SET
                    customer_name = ?,
                    customer_email = ?,
                    customer_phone = ?,
                    delivery_address = ?,
                    city = ?,
                    state = ?,
                    pincode = ?,
                    total_amount = ?,
                    order_status = ?
                WHERE order_id = ?
            ");

            $stmt->bind_param(
                "sssssssdsi",
                $customerName,
                $customerEmail,
                $customerPhone,
                $deliveryAddress,
                $city,
                $state,
                $pincode,
                $totalAmount,
                $orderStatus,
                $orderId
            );

            if (!$stmt->execute()) {
                throw new Exception("Order update failed.");
            }

            $stmt->close();


            /* =========================================
               CHECK PAYMENT
            ========================================= */

            $stmt = $conn->prepare("
                SELECT payment_id
                FROM payment
                WHERE order_id = ?
                LIMIT 1
            ");

            $stmt->bind_param("i", $orderId);
            $stmt->execute();

            $paymentResult = $stmt->get_result();
            $paymentRow = $paymentResult->fetch_assoc();

            $stmt->close();


            /* =========================================
               UPDATE EXISTING PAYMENT
            ========================================= */

            if ($paymentRow) {

                $paymentId = intval($paymentRow["payment_id"]);

                $stmt = $conn->prepare("
                    UPDATE payment
                    SET
                        payment_method = ?,
                        payment_amount = ?,
                        payment_status = ?,
                        transaction_id = ?
                    WHERE payment_id = ?
                ");

                $stmt->bind_param(
                    "sdssi",
                    $paymentMethod,
                    $paymentAmount,
                    $paymentStatus,
                    $transactionId,
                    $paymentId
                );

                if (!$stmt->execute()) {
                    throw new Exception("Payment update failed.");
                }

                $stmt->close();

            }

            /* =========================================
               CREATE PAYMENT IF IT DOES NOT EXIST
            ========================================= */

            else {

                $stmt = $conn->prepare("
                    INSERT INTO payment
                    (
                        order_id,
                        payment_method,
                        payment_amount,
                        payment_status,
                        transaction_id
                    )
                    VALUES (?, ?, ?, ?, ?)
                ");

                $stmt->bind_param(
                    "isdss",
                    $orderId,
                    $paymentMethod,
                    $paymentAmount,
                    $paymentStatus,
                    $transactionId
                );

                if (!$stmt->execute()) {
                    throw new Exception("Payment creation failed.");
                }

                $stmt->close();
            }


            $conn->commit();

            $message = "Invoice details updated successfully.";

        } catch (Exception $e) {

            $conn->rollback();

            $error = "Unable to update invoice details.";
        }
    }
}


/* =========================================================
   SEARCH
========================================================= */

$search = isset($_GET["search"])
    ? trim($_GET["search"])
    : "";


/* =========================================================
   GET INVOICE LIST
========================================================= */

if ($search !== "") {

    $searchValue = "%" . $search . "%";

    $stmt = $conn->prepare("
        SELECT
            i.invoice_id,
            i.order_id,
            i.invoice_number,
            i.invoice_status,
            i.invoice_date,
            i.updated_at,

            o.customer_name,
            o.customer_email,
            o.customer_phone,
            o.delivery_address,
            o.city,
            o.state,
            o.pincode,
            o.total_amount,
            o.order_status,
            o.order_date,

            p.payment_method,
            p.payment_amount,
            p.payment_status,
            p.transaction_id,
            p.payment_date

        FROM invoices i

        INNER JOIN orders o
            ON i.order_id = o.order_id

        LEFT JOIN payment p
            ON i.order_id = p.order_id

        WHERE
            i.invoice_number LIKE ?
            OR o.customer_name LIKE ?
            OR o.customer_email LIKE ?

        ORDER BY i.invoice_id DESC
    ");

    $stmt->bind_param(
        "sss",
        $searchValue,
        $searchValue,
        $searchValue
    );

    $stmt->execute();

    $invoices = $stmt->get_result();

} else {

    $invoices = $conn->query("
        SELECT
            i.invoice_id,
            i.order_id,
            i.invoice_number,
            i.invoice_status,
            i.invoice_date,
            i.updated_at,

            o.customer_name,
            o.customer_email,
            o.customer_phone,
            o.delivery_address,
            o.city,
            o.state,
            o.pincode,
            o.total_amount,
            o.order_status,
            o.order_date,

            p.payment_method,
            p.payment_amount,
            p.payment_status,
            p.transaction_id,
            p.payment_date

        FROM invoices i

        INNER JOIN orders o
            ON i.order_id = o.order_id

        LEFT JOIN payment p
            ON i.order_id = p.order_id

        ORDER BY i.invoice_id DESC
    ");
}


/* =========================================================
   STATISTICS
========================================================= */

$totalInvoices = 0;
$generatedInvoices = 0;
$paidInvoices = 0;
$pendingInvoices = 0;

$statsResult = $conn->query("
    SELECT
        COUNT(*) AS total_invoices,

        SUM(
            CASE
                WHEN invoice_status = 'Generated'
                THEN 1 ELSE 0
            END
        ) AS generated_invoices

    FROM invoices
");

if ($statsResult) {

    $stats = $statsResult->fetch_assoc();

    $totalInvoices =
        intval($stats["total_invoices"] ?? 0);

    $generatedInvoices =
        intval($stats["generated_invoices"] ?? 0);
}


$paymentStats = $conn->query("
    SELECT

        SUM(
            CASE
                WHEN p.payment_status = 'Paid'
                THEN 1 ELSE 0
            END
        ) AS paid_invoices,

        SUM(
            CASE
                WHEN p.payment_status = 'Pending'
                OR p.payment_status IS NULL
                THEN 1 ELSE 0
            END
        ) AS pending_invoices

    FROM invoices i

    LEFT JOIN payment p
        ON i.order_id = p.order_id
");

if ($paymentStats) {

    $paymentData = $paymentStats->fetch_assoc();

    $paidInvoices =
        intval($paymentData["paid_invoices"] ?? 0);

    $pendingInvoices =
        intval($paymentData["pending_invoices"] ?? 0);
}

?>
<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Invoices | Plantora Admin</title>


<style>

/* =========================================================
   RESET
========================================================= */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}


body {

    font-family:
        Arial,
        Helvetica,
        sans-serif;

    background: #f3f7f5;

    color: #263c31;

}


/* =========================================================
   SIDEBAR
========================================================= */

.sidebar {

    position: fixed;

    left: 0;
    top: 0;

    width: 250px;
    height: 100vh;

    background: linear-gradient(
        180deg,
        #145b3b,
        #1d7049
    );

    color: white;

    padding: 28px 16px;

    overflow-y: auto;

}


.logo {

    text-align: center;

    margin-bottom: 35px;

}


.logo h1 {

    font-size: 29px;

    letter-spacing: 1px;

}


.logo p {

    font-size: 11px;

    opacity: .75;

    margin-top: 5px;

}


.menu-title {

    font-size: 11px;

    text-transform: uppercase;

    opacity: .6;

    margin: 20px 12px 8px;

    letter-spacing: 1px;

}


.sidebar a {

    display: flex;

    align-items: center;

    gap: 13px;

    color: white;

    text-decoration: none;

    padding: 14px 15px;

    margin: 5px 0;

    border-radius: 10px;

    font-size: 15px;

    transition: .2s;

}


.sidebar a:hover {

    background: rgba(255,255,255,.12);

}


.sidebar a.active {

    background: white;

    color: #17643f;

    font-weight: bold;

}


.sidebar-icon {

    width: 25px;

    text-align: center;

    font-size: 18px;

}


.logout {

    margin-top: 25px;

    background: rgba(255,255,255,.10);

}


/* =========================================================
   MAIN
========================================================= */

.main {

    margin-left: 250px;

    padding: 35px;

}


/* =========================================================
   HEADER
========================================================= */

.page-header {

    display: flex;

    justify-content: space-between;

    align-items: center;

    margin-bottom: 28px;

}


.page-title h1 {

    font-size: 34px;

    color: #155e3d;

}


.page-title p {

    margin-top: 8px;

    color: #718078;

    font-size: 16px;

}


.admin-name {

    background: white;

    padding: 12px 18px;

    border-radius: 10px;

    box-shadow:
        0 5px 20px rgba(0,0,0,.05);

}


/* =========================================================
   ALERT
========================================================= */

.alert {

    padding: 14px 18px;

    border-radius: 10px;

    margin-bottom: 20px;

    font-weight: bold;

}


.alert.success {

    background: #e5f6eb;

    color: #17643f;

}


.alert.error {

    background: #ffe8e8;

    color: #c53636;

}


/* =========================================================
   STATISTICS
========================================================= */

.stats {

    display: grid;

    grid-template-columns:
        repeat(4, 1fr);

    gap: 20px;

    margin-bottom: 25px;

}


.stat-card {

    background: white;

    border-radius: 16px;

    padding: 22px;

    display: flex;

    align-items: center;

    gap: 18px;

    box-shadow:
        0 8px 25px rgba(22,76,51,.06);

}


.stat-icon {

    width: 55px;
    height: 55px;

    display: flex;

    align-items: center;

    justify-content: center;

    background: #eaf5ee;

    border-radius: 13px;

    font-size: 25px;

}


.stat-content small {

    display: block;

    color: #718078;

    margin-bottom: 6px;

}


.stat-content strong {

    font-size: 27px;

    color: #155e3d;

}


/* =========================================================
   SEARCH
========================================================= */

.toolbar {

    background: white;

    padding: 22px;

    border-radius: 16px;

    margin-bottom: 25px;

}


.search-form {

    display: flex;

    gap: 12px;

}


.search-input {

    flex: 1;

    padding: 14px 17px;

    border: 1px solid #d7e1db;

    border-radius: 10px;

    font-size: 15px;

    outline: none;

}


.search-input:focus {

    border-color: #1d7049;

}


.search-btn {

    border: none;

    background: #1d7049;

    color: white;

    padding: 0 25px;

    border-radius: 10px;

    font-weight: bold;

    cursor: pointer;

}


.clear-btn {

    display: flex;

    align-items: center;

    padding: 0 18px;

    background: #eef3f0;

    color: #40574d;

    text-decoration: none;

    border-radius: 10px;

}


/* =========================================================
   TABLE CARD
========================================================= */

.content-card {

    background: white;

    border-radius: 17px;

    overflow: hidden;

    box-shadow:
        0 8px 25px rgba(22,76,51,.06);

}


.card-header {

    padding: 24px 28px;

    display: flex;

    justify-content: space-between;

    align-items: center;

    border-bottom: 1px solid #e9efeb;

}


.card-header h2 {

    color: #155e3d;

    font-size: 23px;

}


.invoice-count {

    color: #718078;

}


.table-wrapper {

    width: 100%;

    overflow-x: auto;

}


table {

    width: 100%;

    border-collapse: collapse;

    min-width: 1200px;

}


th {

    background: #eef6f1;

    color: #286241;

    padding: 17px 15px;

    text-align: left;

    font-size: 13px;

    text-transform: uppercase;

    letter-spacing: .4px;

}


td {

    padding: 17px 15px;

    border-bottom: 1px solid #edf1ee;

    vertical-align: middle;

}


tbody tr:hover {

    background: #fafcfb;

}


/* =========================================================
   INVOICE NUMBER
========================================================= */

.invoice-number {

    color: #17643f;

    font-weight: bold;

}


.order-number {

    font-size: 12px;

    color: #89958f;

    margin-top: 4px;

}


/* =========================================================
   CUSTOMER
========================================================= */

.customer-name {

    font-weight: bold;

}


.customer-email {

    color: #7a8781;

    font-size: 12px;

    margin-top: 4px;

}


/* =========================================================
   AMOUNT
========================================================= */

.amount {

    font-weight: bold;

    color: #155e3d;

}


/* =========================================================
   STATUS
========================================================= */

.badge {

    display: inline-block;

    padding: 7px 11px;

    border-radius: 20px;

    font-size: 12px;

    font-weight: bold;

}


.badge-generated {

    background: #e6f5eb;

    color: #17643f;

}


.badge-cancelled {

    background: #ffe8e8;

    color: #c53636;

}


.badge-paid {

    background: #e4f6eb;

    color: #167044;

}


.badge-pending {

    background: #fff4d8;

    color: #9a6800;

}


.badge-failed {

    background: #ffe8e8;

    color: #c53636;

}


/* =========================================================
   ACTION BUTTONS
========================================================= */

.actions {

    display: flex;

    gap: 7px;

    flex-wrap: wrap;

}


.action-btn {

    border: none;

    padding: 8px 11px;

    border-radius: 7px;

    font-size: 12px;

    font-weight: bold;

    cursor: pointer;

}


.view-btn {

    background: #e8f2ed;

    color: #17643f;

}


.edit-btn {

    background: #fff3d6;

    color: #986800;

}


.update-btn {

    background: #e8efff;

    color: #315ca8;

}


.delete-btn {

    background: #ffe8e8;

    color: #c53636;

}


.action-btn:hover {

    opacity: .8;

}


/* =========================================================
   EXPANDED DETAILS
========================================================= */

.details-row {

    display: none;

}


.details-row.show {

    display: table-row;

}


.details-box {

    background: #f7faf8;

    padding: 25px;

}


.details-grid {

    display: grid;

    grid-template-columns:
        repeat(3, 1fr);

    gap: 20px;

}


.detail-section {

    background: white;

    border-radius: 12px;

    padding: 18px;

    border: 1px solid #e4ebe7;

}


.detail-section h3 {

    color: #17643f;

    font-size: 15px;

    margin-bottom: 14px;

}


.detail-item {

    margin-bottom: 9px;

    font-size: 14px;

}


.detail-label {

    color: #7a8781;

    display: block;

    font-size: 12px;

    margin-bottom: 3px;

}


/* =========================================================
   MODAL
========================================================= */

.modal {

    display: none;

    position: fixed;

    z-index: 5000;

    left: 0;

    top: 0;

    width: 100%;

    height: 100%;

    background: rgba(0,0,0,.55);

    overflow-y: auto;

    padding: 35px 20px;

}


.modal.show {

    display: block;

}


.modal-box {

    width: 850px;

    max-width: 100%;

    margin: auto;

    background: white;

    border-radius: 18px;

    overflow: hidden;

    box-shadow:
        0 20px 60px rgba(0,0,0,.25);

}


.modal-header {

    background: #17643f;

    color: white;

    padding: 20px 25px;

    display: flex;

    justify-content: space-between;

    align-items: center;

}


.modal-header h2 {

    font-size: 21px;

}


.close-btn {

    border: none;

    background: rgba(255,255,255,.15);

    color: white;

    width: 35px;

    height: 35px;

    border-radius: 50%;

    font-size: 23px;

    cursor: pointer;

}


.modal-body {

    padding: 25px;

}


.form-grid {

    display: grid;

    grid-template-columns:
        1fr 1fr;

    gap: 17px;

}


.form-group {

    margin-bottom: 17px;

}


.form-group.full {

    grid-column: 1 / -1;

}


.form-group label {

    display: block;

    margin-bottom: 7px;

    color: #40574d;

    font-size: 13px;

    font-weight: bold;

}


.form-group input,
.form-group select,
.form-group textarea {

    width: 100%;

    padding: 12px;

    border: 1px solid #d5dfda;

    border-radius: 9px;

    outline: none;

    font-size: 14px;

}


.form-group textarea {

    min-height: 85px;

    resize: vertical;

}


.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {

    border-color: #17643f;

}


.modal-actions {

    display: flex;

    justify-content: flex-end;

    gap: 10px;

    padding-top: 20px;

    border-top: 1px solid #e5ebe7;

    margin-top: 10px;

}


.cancel-btn {

    border: none;

    background: #edf1ef;

    color: #40574d;

    padding: 12px 20px;

    border-radius: 9px;

    font-weight: bold;

    cursor: pointer;

}


.save-btn {

    border: none;

    background: #17643f;

    color: white;

    padding: 12px 22px;

    border-radius: 9px;

    font-weight: bold;

    cursor: pointer;

}


/* =========================================================
   NO DATA
========================================================= */

.no-data {

    text-align: center;

    padding: 55px 20px;

    color: #7b8882;

}


.no-data-icon {

    font-size: 45px;

    margin-bottom: 12px;

}


/* =========================================================
   RESPONSIVE
========================================================= */

@media(max-width: 1100px) {

    .stats {

        grid-template-columns:
            repeat(2, 1fr);

    }

    .details-grid {

        grid-template-columns: 1fr;

    }

}


@media(max-width: 800px) {

    .sidebar {

        width: 70px;

        padding: 20px 10px;

    }

    .logo h1 {

        font-size: 0;

    }

    .logo h1:after {

        content: "P";

        font-size: 25px;

    }

    .logo p,
    .menu-title {

        display: none;

    }

    .sidebar a {

        justify-content: center;

    }

    .sidebar a span:not(.sidebar-icon) {

        display: none;

    }

    .main {

        margin-left: 70px;

        padding: 22px;

    }

}


@media(max-width: 600px) {

    .stats {

        grid-template-columns: 1fr;

    }

    .page-header {

        flex-direction: column;

        align-items: flex-start;

        gap: 15px;

    }

    .search-form {

        flex-direction: column;

    }

    .search-btn,
    .clear-btn {

        padding: 12px;

        justify-content: center;

    }

    .form-grid {

        grid-template-columns: 1fr;

    }

    .form-group.full {

        grid-column: auto;

    }

}

</style>

</head>


<body>


<!-- =========================================================
     SIDEBAR
========================================================= -->

<div class="sidebar">

    <div class="logo">

        <h1>PLANTORA</h1>

        <p>ADMIN PANEL</p>

    </div>


    <div class="menu-title">
        Main
    </div>


    <a href="dashboard.php">

        <span class="sidebar-icon">🏠</span>

        <span>Dashboard</span>

    </a>


    <a href="products.php">

        <span class="sidebar-icon">🌱</span>

        <span>Products</span>

    </a>


    <a href="categories.php">

        <span class="sidebar-icon">📂</span>

        <span>Categories</span>

    </a>


    <div class="menu-title">
        Management
    </div>


    <a href="customers.php">

        <span class="sidebar-icon">👥</span>

        <span>Customers</span>

    </a>


    <a href="suppliers.php">

        <span class="sidebar-icon">🚚</span>

        <span>Suppliers</span>

    </a>


    <a href="orders.php">

        <span class="sidebar-icon">🛒</span>

        <span>Orders</span>

    </a>


    <a href="invoices.php" class="active">

        <span class="sidebar-icon">🧾</span>

        <span>Invoices</span>

    </a>


    <div class="menu-title">
        Reports
    </div>


    <a href="reports.php">

        <span class="sidebar-icon">📊</span>

        <span>Reports</span>

    </a>


    <a href="stock_request.php">

        <span class="sidebar-icon">📦</span>

        <span>Stock Requests</span>

    </a>


    <a href="../logout.php" class="logout">

        <span class="sidebar-icon">↪</span>

        <span>Logout</span>

    </a>

</div>



<!-- =========================================================
     MAIN
========================================================= -->

<div class="main">


    <div class="page-header">

        <div class="page-title">

            <h1>Invoices</h1>

            <p>
                Manage your Plantora invoices
            </p>

        </div>


        <div class="admin-name">

            👤 Admin

        </div>

    </div>



    <!-- =====================================================
         ALERTS
    ====================================================== -->

    <?php if ($message !== ""): ?>

        <div class="alert success">

            ✓
            <?= htmlspecialchars($message) ?>

        </div>

    <?php endif; ?>


    <?php if ($error !== ""): ?>

        <div class="alert error">

            ✕
            <?= htmlspecialchars($error) ?>

        </div>

    <?php endif; ?>



    <!-- =====================================================
         STATISTICS
    ====================================================== -->

    <div class="stats">


        <div class="stat-card">

            <div class="stat-icon">
                🧾
            </div>

            <div class="stat-content">

                <small>
                    Total Invoices
                </small>

                <strong>
                    <?= $totalInvoices ?>
                </strong>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon">
                ✓
            </div>

            <div class="stat-content">

                <small>
                    Generated
                </small>

                <strong>
                    <?= $generatedInvoices ?>
                </strong>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon">
                💰
            </div>

            <div class="stat-content">

                <small>
                    Paid
                </small>

                <strong>
                    <?= $paidInvoices ?>
                </strong>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon">
                ⏳
            </div>

            <div class="stat-content">

                <small>
                    Pending
                </small>

                <strong>
                    <?= $pendingInvoices ?>
                </strong>

            </div>

        </div>


    </div>



    <!-- =====================================================
         SEARCH
    ====================================================== -->

    <div class="toolbar">

        <form
            method="GET"
            class="search-form"
        >

            <input
                type="text"
                name="search"
                class="search-input"
                placeholder="Search invoice number, customer name or email..."
                value="<?= htmlspecialchars($search) ?>"
            >


            <button
                type="submit"
                class="search-btn"
            >
                🔍 Search
            </button>


            <?php if ($search !== ""): ?>

                <a
                    href="invoices.php"
                    class="clear-btn"
                >
                    Clear
                </a>

            <?php endif; ?>

        </form>

    </div>



    <!-- =====================================================
         INVOICE TABLE
    ====================================================== -->

    <div class="content-card">


        <div class="card-header">

            <h2>
                Invoice List
            </h2>

            <span class="invoice-count">

                <?= $invoices ? $invoices->num_rows : 0 ?>

                invoice(s)

            </span>

        </div>



        <div class="table-wrapper">


            <?php if ($invoices && $invoices->num_rows > 0): ?>


                <table>


                    <thead>

                        <tr>

                            <th>
                                Invoice
                            </th>

                            <th>
                                Customer
                            </th>

                            <th>
                                Date
                            </th>

                            <th>
                                Amount
                            </th>

                            <th>
                                Order Status
                            </th>

                            <th>
                                Payment
                            </th>

                            <th>
                                Invoice Status
                            </th>

                            <th>
                                Actions
                            </th>

                        </tr>

                    </thead>


                    <tbody>


                    <?php while ($invoice = $invoices->fetch_assoc()): ?>


                        <?php

                        $invoiceId =
                            intval($invoice["invoice_id"]);

                        $orderId =
                            intval($invoice["order_id"]);

                        $paymentStatus =
                            $invoice["payment_status"]
                            ?? "Pending";


                        $invoiceStatus =
                            $invoice["invoice_status"]
                            ?? "Generated";


                        ?>


                        <!-- MAIN ROW -->

                        <tr>


                            <td>

                                <div class="invoice-number">

                                    <?= htmlspecialchars(
                                        $invoice["invoice_number"]
                                    ) ?>

                                </div>


                                <div class="order-number">

                                    Order #<?= $orderId ?>

                                </div>

                            </td>


                            <td>

                                <div class="customer-name">

                                    <?= htmlspecialchars(
                                        $invoice["customer_name"]
                                    ) ?>

                                </div>


                                <div class="customer-email">

                                    <?= htmlspecialchars(
                                        $invoice["customer_email"]
                                    ) ?>

                                </div>

                            </td>


                            <td>

                                <?= date(
                                    "d M Y",
                                    strtotime(
                                        $invoice["invoice_date"]
                                    )
                                ) ?>

                            </td>


                            <td>

                                <span class="amount">

                                    ₹<?= number_format(
                                        (float)$invoice["total_amount"],
                                        2
                                    ) ?>

                                </span>

                            </td>


                            <td>

                                <?= htmlspecialchars(
                                    $invoice["order_status"]
                                ) ?>

                            </td>


                            <td>


                                <?php

                                $paymentClass =
                                    strtolower(
                                        $paymentStatus
                                    );

                                ?>


                                <?php if (
                                    strtolower(
                                        $paymentStatus
                                    ) === "paid"
                                ): ?>

                                    <span class="badge badge-paid">

                                        ✓ Paid

                                    </span>


                                <?php elseif (
                                    strtolower(
                                        $paymentStatus
                                    ) === "failed"
                                ): ?>

                                    <span class="badge badge-failed">

                                        ✕ Failed

                                    </span>


                                <?php else: ?>

                                    <span class="badge badge-pending">

                                        ⏳
                                        <?= htmlspecialchars(
                                            $paymentStatus
                                        ) ?>

                                    </span>

                                <?php endif; ?>


                            </td>


                            <td>


                                <?php if (
                                    strtolower(
                                        $invoiceStatus
                                    ) === "cancelled"
                                ): ?>

                                    <span class="badge badge-cancelled">

                                        ✕ Cancelled

                                    </span>

                                <?php else: ?>

                                    <span class="badge badge-generated">

                                        ✓
                                        <?= htmlspecialchars(
                                            $invoiceStatus
                                        ) ?>

                                    </span>

                                <?php endif; ?>


                            </td>


                            <td>

                                <div class="actions">


                                    <!-- VIEW -->

                                    <button
                                        type="button"
                                        class="action-btn view-btn"
                                        onclick="toggleDetails(
                                            <?= $invoiceId ?>
                                        )"
                                    >

                                        👁 View

                                    </button>


                                    <!-- EDIT -->

                                    <button
                                        type="button"
                                        class="action-btn edit-btn"
                                        onclick="openEditModal(
                                            <?= $invoiceId ?>
                                        )"
                                    >

                                        ✏️ Edit

                                    </button>


                                    <!-- UPDATE -->

                                    <button
                                        type="button"
                                        class="action-btn update-btn"
                                        onclick="openUpdateModal(
                                            <?= $invoiceId ?>
                                        )"
                                    >

                                        🔄 Update

                                    </button>


                                    <!-- DELETE -->

                                    <form
                                        method="POST"
                                        style="display:inline;"
                                        onsubmit="
                                            return confirmDelete();
                                        "
                                    >

                                        <input
                                            type="hidden"
                                            name="invoice_id"
                                            value="<?= $invoiceId ?>"
                                        >


                                        <button
                                            type="submit"
                                            name="delete_invoice"
                                            class="action-btn delete-btn"
                                        >

                                            🗑 Delete

                                        </button>

                                    </form>


                                </div>

                            </td>


                        </tr>



                        <!-- DETAILS ROW -->

                        <tr
                            id="details-<?= $invoiceId ?>"
                            class="details-row"
                        >

                            <td colspan="8">


                                <div class="details-box">


                                    <div class="details-grid">


                                        <!-- CUSTOMER -->

                                        <div class="detail-section">

                                            <h3>
                                                👤 Customer Details
                                            </h3>


                                            <div class="detail-item">

                                                <span class="detail-label">
                                                    Name
                                                </span>

                                                <?= htmlspecialchars(
                                                    $invoice["customer_name"]
                                                ) ?>

                                            </div>


                                            <div class="detail-item">

                                                <span class="detail-label">
                                                    Email
                                                </span>

                                                <?= htmlspecialchars(
                                                    $invoice["customer_email"]
                                                ) ?>

                                            </div>


                                            <div class="detail-item">

                                                <span class="detail-label">
                                                    Phone
                                                </span>

                                                <?= htmlspecialchars(
                                                    $invoice["customer_phone"]
                                                ) ?>

                                            </div>


                                            <div class="detail-item">

                                                <span class="detail-label">
                                                    Address
                                                </span>

                                                <?= htmlspecialchars(
                                                    $invoice["delivery_address"]
                                                ) ?>

                                            </div>


                                            <div class="detail-item">

                                                <span class="detail-label">
                                                    Location
                                                </span>

                                                <?= htmlspecialchars(
                                                    $invoice["city"]
                                                ) ?>,
                                                <?= htmlspecialchars(
                                                    $invoice["state"]
                                                ) ?>
                                                -
                                                <?= htmlspecialchars(
                                                    $invoice["pincode"]
                                                ) ?>

                                            </div>

                                        </div>



                                        <!-- ORDER -->

                                        <div class="detail-section">

                                            <h3>
                                                🛒 Order Details
                                            </h3>


                                            <div class="detail-item">

                                                <span class="detail-label">
                                                    Order ID
                                                </span>

                                                #<?= $orderId ?>

                                            </div>


                                            <div class="detail-item">

                                                <span class="detail-label">
                                                    Order Date
                                                </span>

                                                <?= date(
                                                    "d M Y h:i A",
                                                    strtotime(
                                                        $invoice["order_date"]
                                                    )
                                                ) ?>

                                            </div>


                                            <div class="detail-item">

                                                <span class="detail-label">
                                                    Order Status
                                                </span>

                                                <?= htmlspecialchars(
                                                    $invoice["order_status"]
                                                ) ?>

                                            </div>


                                            <div class="detail-item">

                                                <span class="detail-label">
                                                    Total Amount
                                                </span>

                                                <strong>

                                                    ₹<?= number_format(
                                                        (float)$invoice["total_amount"],
                                                        2
                                                    ) ?>

                                                </strong>

                                            </div>

                                        </div>



                                        <!-- PAYMENT -->

                                        <div class="detail-section">

                                            <h3>
                                                💳 Payment Details
                                            </h3>


                                            <div class="detail-item">

                                                <span class="detail-label">
                                                    Method
                                                </span>

                                                <?= htmlspecialchars(
                                                    $invoice["payment_method"]
                                                    ?? "Not recorded"
                                                ) ?>

                                            </div>


                                            <div class="detail-item">

                                                <span class="detail-label">
                                                    Amount
                                                </span>

                                                ₹<?= number_format(
                                                    (float)(
                                                        $invoice["payment_amount"]
                                                        ?? 0
                                                    ),
                                                    2
                                                ) ?>

                                            </div>


                                            <div class="detail-item">

                                                <span class="detail-label">
                                                    Status
                                                </span>

                                                <?= htmlspecialchars(
                                                    $paymentStatus
                                                ) ?>

                                            </div>


                                            <div class="detail-item">

                                                <span class="detail-label">
                                                    Transaction ID
                                                </span>

                                                <?= htmlspecialchars(
                                                    $invoice["transaction_id"]
                                                    ?? "N/A"
                                                ) ?>

                                            </div>

                                        </div>


                                    </div>

                                </div>


                            </td>

                        </tr>


                    <?php endwhile; ?>


                    </tbody>


                </table>


            <?php else: ?>


                <div class="no-data">

                    <div class="no-data-icon">
                        🧾
                    </div>

                    <h3>
                        No invoices found
                    </h3>

                    <p>
                        Invoices will appear here when orders are available.
                    </p>

                </div>


            <?php endif; ?>


        </div>


    </div>


</div>



<!-- =========================================================
     EDIT INVOICE MODAL
========================================================= -->

<div
    id="editModal"
    class="modal"
>


    <div class="modal-box">


        <div class="modal-header">

            <h2>
                ✏️ Edit Invoice
            </h2>


            <button
                type="button"
                class="close-btn"
                onclick="closeModal('editModal')"
            >
                ×
            </button>

        </div>


        <div class="modal-body">


            <form method="POST">


                <input
                    type="hidden"
                    name="invoice_id"
                    id="edit_invoice_id"
                >


                <input
                    type="hidden"
                    name="order_id"
                    id="edit_order_id"
                >


                <div class="form-grid">


                    <div class="form-group">

                        <label>
                            Invoice Number
                        </label>

                        <input
                            type="text"
                            name="invoice_number"
                            id="edit_invoice_number"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label>
                            Invoice Status
                        </label>

                        <select
                            name="invoice_status"
                            id="edit_invoice_status"
                            required
                        >

                            <option value="Generated">
                                Generated
                            </option>

                            <option value="Paid">
                                Paid
                            </option>

                            <option value="Cancelled">
                                Cancelled
                            </option>

                        </select>

                    </div>


                </div>


                <div class="modal-actions">


                    <button
                        type="button"
                        class="cancel-btn"
                        onclick="closeModal('editModal')"
                    >
                        Cancel
                    </button>


                    <button
                        type="submit"
                        name="update_invoice"
                        class="save-btn"
                    >
                        💾 Save Invoice
                    </button>


                </div>


            </form>


        </div>


    </div>


</div>



<!-- =========================================================
     UPDATE ORDER / PAYMENT MODAL
========================================================= -->

<div
    id="updateModal"
    class="modal"
>


    <div class="modal-box">


        <div class="modal-header">

            <h2>
                🔄 Update Invoice Details
            </h2>


            <button
                type="button"
                class="close-btn"
                onclick="closeModal('updateModal')"
            >
                ×
            </button>

        </div>


        <div class="modal-body">


            <form method="POST">


                <input
                    type="hidden"
                    name="order_id"
                    id="update_order_id"
                >


                <h3 style="
                    color:#17643f;
                    margin-bottom:15px;
                ">
                    Customer Information
                </h3>


                <div class="form-grid">


                    <div class="form-group">

                        <label>
                            Customer Name
                        </label>

                        <input
                            type="text"
                            name="customer_name"
                            id="update_customer_name"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label>
                            Customer Email
                        </label>

                        <input
                            type="email"
                            name="customer_email"
                            id="update_customer_email"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label>
                            Customer Phone
                        </label>

                        <input
                            type="text"
                            name="customer_phone"
                            id="update_customer_phone"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label>
                            Pincode
                        </label>

                        <input
                            type="text"
                            name="pincode"
                            id="update_pincode"
                            required
                        >

                    </div>


                    <div class="form-group full">

                        <label>
                            Delivery Address
                        </label>

                        <textarea
                            name="delivery_address"
                            id="update_delivery_address"
                            required
                        ></textarea>

                    </div>


                    <div class="form-group">

                        <label>
                            City
                        </label>

                        <input
                            type="text"
                            name="city"
                            id="update_city"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label>
                            State
                        </label>

                        <input
                            type="text"
                            name="state"
                            id="update_state"
                            required
                        >

                    </div>


                </div>


                <h3 style="
                    color:#17643f;
                    margin:10px 0 15px;
                ">
                    Order Information
                </h3>


                <div class="form-grid">


                    <div class="form-group">

                        <label>
                            Total Amount
                        </label>

                        <input
                            type="number"
                            step="0.01"
                            name="total_amount"
                            id="update_total_amount"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label>
                            Order Status
                        </label>

                        <select
                            name="order_status"
                            id="update_order_status"
                            required
                        >

                            <option value="Pending">
                                Pending
                            </option>

                            <option value="Confirmed">
                                Confirmed
                            </option>

                            <option value="Processing">
                                Processing
                            </option>

                            <option value="Shipped">
                                Shipped
                            </option>

                            <option value="Delivered">
                                Delivered
                            </option>

                            <option value="Cancelled">
                                Cancelled
                            </option>

                        </select>

                    </div>


                </div>


                <h3 style="
                    color:#17643f;
                    margin:10px 0 15px;
                ">
                    Payment Information
                </h3>


                <div class="form-grid">


                    <div class="form-group">

                        <label>
                            Payment Method
                        </label>

                        <select
                            name="payment_method"
                            id="update_payment_method"
                        >

                            <option value="">
                                Select Method
                            </option>

                            <option value="Cash on Delivery">
                                Cash on Delivery
                            </option>

                            <option value="UPI">
                                UPI
                            </option>

                            <option value="Card">
                                Card
                            </option>

                            <option value="Net Banking">
                                Net Banking
                            </option>

                        </select>

                    </div>


                    <div class="form-group">

                        <label>
                            Payment Amount
                        </label>

                        <input
                            type="number"
                            step="0.01"
                            name="payment_amount"
                            id="update_payment_amount"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label>
                            Payment Status
                        </label>

                        <select
                            name="payment_status"
                            id="update_payment_status"
                            required
                        >

                            <option value="Pending">
                                Pending
                            </option>

                            <option value="Paid">
                                Paid
                            </option>

                            <option value="Failed">
                                Failed
                            </option>

                            <option value="Refunded">
                                Refunded
                            </option>

                        </select>

                    </div>


                    <div class="form-group">

                        <label>
                            Transaction ID
                        </label>

                        <input
                            type="text"
                            name="transaction_id"
                            id="update_transaction_id"
                        >

                    </div>


                </div>


                <div class="modal-actions">


                    <button
                        type="button"
                        class="cancel-btn"
                        onclick="closeModal('updateModal')"
                    >
                        Cancel
                    </button>


                    <button
                        type="submit"
                        name="save_invoice_details"
                        class="save-btn"
                    >
                        💾 Update Details
                    </button>


                </div>


            </form>


        </div>


    </div>


</div>



<script>

/* =========================================================
   INVOICE DATA FOR EDIT / UPDATE
========================================================= */

const invoiceData = {


<?php

/*
   Re-query invoices so JavaScript has all records.
*/

$jsResult = $conn->query("
    SELECT
        i.invoice_id,
        i.order_id,
        i.invoice_number,
        i.invoice_status,

        o.customer_name,
        o.customer_email,
        o.customer_phone,
        o.delivery_address,
        o.city,
        o.state,
        o.pincode,
        o.total_amount,
        o.order_status,

        p.payment_method,
        p.payment_amount,
        p.payment_status,
        p.transaction_id

    FROM invoices i

    INNER JOIN orders o
        ON i.order_id = o.order_id

    LEFT JOIN payment p
        ON i.order_id = p.order_id
");


if ($jsResult) {

    while ($row = $jsResult->fetch_assoc()) {

        $id = intval($row["invoice_id"]);

        echo $id . ": " .
            json_encode($row, JSON_HEX_TAG |
                JSON_HEX_APOS |
                JSON_HEX_QUOT |
                JSON_HEX_AMP
            ) . "," . PHP_EOL;
    }
}

?>


};


/* =========================================================
   VIEW DETAILS
========================================================= */

function toggleDetails(invoiceId)
{

    const row =
        document.getElementById(
            "details-" + invoiceId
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


/* =========================================================
   OPEN EDIT MODAL
========================================================= */

function openEditModal(invoiceId)
{

    const data = invoiceData[invoiceId];


    if (!data) {

        alert(
            "Invoice information could not be loaded."
        );

        return;
    }


    document.getElementById(
        "edit_invoice_id"
    ).value = data.invoice_id;


    document.getElementById(
        "edit_order_id"
    ).value = data.order_id;


    document.getElementById(
        "edit_invoice_number"
    ).value = data.invoice_number;


    document.getElementById(
        "edit_invoice_status"
    ).value = data.invoice_status;


    document.getElementById(
        "editModal"
    ).classList.add("show");

}


/* =========================================================
   OPEN UPDATE MODAL
========================================================= */

function openUpdateModal(invoiceId)
{

    const data = invoiceData[invoiceId];


    if (!data) {

        alert(
            "Invoice information could not be loaded."
        );

        return;
    }


    document.getElementById(
        "update_order_id"
    ).value = data.order_id;


    document.getElementById(
        "update_customer_name"
    ).value =
        data.customer_name || "";


    document.getElementById(
        "update_customer_email"
    ).value =
        data.customer_email || "";


    document.getElementById(
        "update_customer_phone"
    ).value =
        data.customer_phone || "";


    document.getElementById(
        "update_delivery_address"
    ).value =
        data.delivery_address || "";


    document.getElementById(
        "update_city"
    ).value =
        data.city || "";


    document.getElementById(
        "update_state"
    ).value =
        data.state || "";


    document.getElementById(
        "update_pincode"
    ).value =
        data.pincode || "";


    document.getElementById(
        "update_total_amount"
    ).value =
        data.total_amount || 0;


    document.getElementById(
        "update_order_status"
    ).value =
        data.order_status || "Pending";


    document.getElementById(
        "update_payment_method"
    ).value =
        data.payment_method || "";


    document.getElementById(
        "update_payment_amount"
    ).value =
        data.payment_amount ||
        data.total_amount ||
        0;


    document.getElementById(
        "update_payment_status"
    ).value =
        data.payment_status || "Pending";


    document.getElementById(
        "update_transaction_id"
    ).value =
        data.transaction_id || "";


    document.getElementById(
        "updateModal"
    ).classList.add("show");

}


/* =========================================================
   CLOSE MODAL
========================================================= */

function closeModal(modalId)
{

    const modal =
        document.getElementById(modalId);


    if (modal) {

        modal.classList.remove("show");

    }

}


/* =========================================================
   DELETE CONFIRMATION
========================================================= */

function confirmDelete()
{

    return confirm(
        "Are you sure you want to delete this invoice?\n\n" +
        "Only the invoice record will be deleted. " +
        "The customer's order and payment information will remain safe."
    );

}


/* =========================================================
   CLOSE WHEN CLICKING OUTSIDE
========================================================= */

window.addEventListener(
    "click",
    function(event)
    {

        const editModal =
            document.getElementById("editModal");


        const updateModal =
            document.getElementById("updateModal");


        if (event.target === editModal) {

            closeModal("editModal");

        }


        if (event.target === updateModal) {

            closeModal("updateModal");

        }

    }
);

</script>


</body>

</html>