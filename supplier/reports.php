<?php
session_start();
require_once "../includes/db.php";

/* =========================================================
   SUPPLIER LOGIN PROTECTION
========================================================= */

if (
    !isset($_SESSION["user_id"]) ||
    $_SESSION["user_role"] !== "Supplier"
) {
    header("Location: ../login.php");
    exit();
}

$supplier_email = $_SESSION["user_email"] ?? "";
$supplier_name  = $_SESSION["user_name"] ?? "Supplier";

$supplier_id = 0;


/* =========================================================
   GET SUPPLIER DETAILS
========================================================= */

$stmt = $conn->prepare("
    SELECT supplier_id, supplier_name
    FROM supplier_mast
    WHERE email = ?
    LIMIT 1
");

$stmt->bind_param("s", $supplier_email);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 1) {

    $supplier = $result->fetch_assoc();

    $supplier_id   = (int)$supplier["supplier_id"];
    $supplier_name = $supplier["supplier_name"];
}

$stmt->close();


/* =========================================================
   INITIAL STATISTICS
========================================================= */

$total_products   = 0;
$total_stock      = 0;
$in_stock         = 0;
$out_of_stock     = 0;

$total_requests   = 0;
$pending_requests = 0;
$approved_requests = 0;
$rejected_requests = 0;


/* =========================================================
   ALL PLANTORA PRODUCT STATISTICS
   These statistics come directly from products table.
========================================================= */

$result = $conn->query("
    SELECT
        COUNT(*) AS total_products,
        COALESCE(SUM(stock), 0) AS total_stock,
        SUM(CASE WHEN stock > 0 THEN 1 ELSE 0 END) AS in_stock,
        SUM(CASE WHEN stock <= 0 THEN 1 ELSE 0 END) AS out_of_stock
    FROM products
    WHERE status = 'Active'
");

if ($result && $result->num_rows === 1) {

    $stats = $result->fetch_assoc();

    $total_products = (int)($stats["total_products"] ?? 0);
    $total_stock    = (int)($stats["total_stock"] ?? 0);
    $in_stock       = (int)($stats["in_stock"] ?? 0);
    $out_of_stock   = (int)($stats["out_of_stock"] ?? 0);
}


/* =========================================================
   SUPPLIER REQUEST STATISTICS
========================================================= */

if ($supplier_id > 0) {

    $stmt = $conn->prepare("
        SELECT
            COUNT(*) AS total_requests,

            SUM(
                CASE
                    WHEN status = 'Pending'
                    THEN 1
                    ELSE 0
                END
            ) AS pending_requests,

            SUM(
                CASE
                    WHEN status = 'Approved'
                    THEN 1
                    ELSE 0
                END
            ) AS approved_requests,

            SUM(
                CASE
                    WHEN status = 'Rejected'
                    THEN 1
                    ELSE 0
                END
            ) AS rejected_requests

        FROM stock_requests
        WHERE supplier_id = ?
    ");

    $stmt->bind_param("i", $supplier_id);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows === 1) {

        $request_stats = $result->fetch_assoc();

        $total_requests =
            (int)($request_stats["total_requests"] ?? 0);

        $pending_requests =
            (int)($request_stats["pending_requests"] ?? 0);

        $approved_requests =
            (int)($request_stats["approved_requests"] ?? 0);

        $rejected_requests =
            (int)($request_stats["rejected_requests"] ?? 0);
    }

    $stmt->close();
}


/* =========================================================
   GET ALL ACTIVE PLANTORA PRODUCTS
========================================================= */

$products = [];

$result = $conn->query("
    SELECT
        product_id,
        product_name,
        category,
        price,
        stock,
        status
    FROM products
    WHERE status = 'Active'
    ORDER BY category ASC, product_name ASC
");

if ($result) {

    while ($row = $result->fetch_assoc()) {

        $products[] = $row;
    }
}


/* =========================================================
   CATEGORY-WISE PRODUCT SUMMARY
========================================================= */

$categories = [];

$result = $conn->query("
    SELECT
        category,
        COUNT(*) AS product_count,
        COALESCE(SUM(stock), 0) AS category_stock
    FROM products
    WHERE status = 'Active'
    GROUP BY category
    ORDER BY category ASC
");

if ($result) {

    while ($row = $result->fetch_assoc()) {

        $categories[] = $row;
    }
}


/* =========================================================
   RECENT STOCK REQUESTS
========================================================= */

$requests = [];

if ($supplier_id > 0) {

    $stmt = $conn->prepare("
        SELECT
            sr.request_id,
            sr.requested_quantity,
            sr.status,
            sr.request_date,
            sr.response_date,
            p.product_name,
            p.category

        FROM stock_requests sr

        LEFT JOIN products p
            ON sr.product_id = p.product_id

        WHERE sr.supplier_id = ?

        ORDER BY sr.request_id DESC

        LIMIT 10
    ");

    $stmt->bind_param("i", $supplier_id);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {

        $requests[] = $row;
    }

    $stmt->close();
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Supplier Reports | Plantora</title>

    <link
        rel="stylesheet"
        href="../CSS/style.css"
    >

    <style>

        body {
            margin: 0;
            background: #f5f8f5;
            font-family: Arial, Helvetica, sans-serif;
        }

        /* =================================================
           PLANTORA HEADER
        ================================================= */

        .plantora-header {
            width: 100%;
            height: 75px;
            background: #ffffff;

            display: flex;
            align-items: center;
            justify-content: center;

            border-bottom: 1px solid #e5e5e5;

            box-shadow:
                0 2px 10px rgba(0, 0, 0, 0.06);
        }

        .plantora-header a {
            color: #126b3c;
            text-decoration: none;

            font-family:
                Georgia,
                "Times New Roman",
                serif;

            font-size: 32px;
            font-weight: bold;
            letter-spacing: 4px;
        }


        /* =================================================
           MAIN PAGE
        ================================================= */

        .reports-page {
            width: 94%;
            max-width: 1250px;
            margin: 35px auto;
        }


        /* =================================================
           PAGE HEADER
        ================================================= */

        .page-header {
            background: #ffffff;

            padding: 25px;

            border-radius: 15px;

            margin-bottom: 25px;

            box-shadow:
                0 4px 15px rgba(0, 0, 0, 0.08);
        }

        .page-header h1 {
            margin: 0 0 8px;

            color: #126b3c;

            font-size: 30px;
        }

        .page-header p {
            margin: 0;

            color: #777;
        }

        .welcome {
            margin-top: 10px;

            color: #555;
        }


        /* =================================================
           STATISTICS
        ================================================= */

        .stats-grid {
            display: grid;

            grid-template-columns:
                repeat(4, 1fr);

            gap: 20px;

            margin-bottom: 25px;
        }

        .stat-card {
            background: #ffffff;

            padding: 22px;

            border-radius: 15px;

            box-shadow:
                0 4px 15px rgba(0, 0, 0, 0.07);
        }

        .stat-icon {
            font-size: 30px;

            margin-bottom: 8px;
        }

        .stat-card h2 {
            margin: 0;

            color: #126b3c;

            font-size: 28px;
        }

        .stat-card p {
            margin: 5px 0 0;

            color: #777;
        }


        /* =================================================
           REPORT SECTION
        ================================================= */

        .report-section {
            background: #ffffff;

            padding: 25px;

            border-radius: 15px;

            margin-bottom: 25px;

            box-shadow:
                0 4px 15px rgba(0, 0, 0, 0.07);
        }

        .report-section h2 {
            margin: 0 0 20px;

            color: #126b3c;

            font-size: 22px;
        }


        /* =================================================
           SUMMARY
        ================================================= */

        .summary-grid {
            display: grid;

            grid-template-columns:
                repeat(2, 1fr);

            gap: 20px;
        }

        .summary-box {
            background: #f7faf7;

            padding: 20px;

            border-radius: 12px;

            border-left: 4px solid #126b3c;
        }

        .summary-box h3 {
            margin: 0 0 8px;

            color: #126b3c;
        }

        .summary-box p {
            margin: 0;

            color: #555;

            line-height: 1.5;
        }


        /* =================================================
           TABLE
        ================================================= */

        .table-wrapper {
            width: 100%;

            overflow-x: auto;
        }

        table {
            width: 100%;

            border-collapse: collapse;

            min-width: 750px;
        }

        th {
            background: #126b3c;

            color: #ffffff;

            padding: 14px;

            text-align: left;

            font-size: 14px;
        }

        td {
            padding: 14px;

            border-bottom: 1px solid #eeeeee;

            color: #444;
        }

        tr:last-child td {
            border-bottom: none;
        }

        .product-name {
            font-weight: 600;

            color: #333;
        }

        .category {
            color: #777;
        }

        .stock {
            font-weight: bold;

            color: #126b3c;
        }

        .stock.zero {
            color: #c62828;
        }


        /* =================================================
           STATUS
        ================================================= */

        .status {
            display: inline-block;

            padding: 6px 12px;

            border-radius: 20px;

            font-size: 12px;

            font-weight: 600;
        }

        .pending {
            background: #fff3cd;

            color: #856404;
        }

        .approved {
            background: #e5f6eb;

            color: #176b38;
        }

        .rejected {
            background: #fde7e7;

            color: #b32626;
        }

        .active {
            background: #e5f6eb;

            color: #176b38;
        }

        .inactive {
            background: #fde7e7;

            color: #b32626;
        }


        /* =================================================
           EMPTY
        ================================================= */

        .empty {
            text-align: center;

            padding: 45px 20px;

            color: #777;
        }

        .empty-icon {
            font-size: 45px;

            margin-bottom: 10px;
        }


        /* =================================================
           RESPONSIVE
        ================================================= */

        @media (max-width: 900px) {

            .stats-grid {
                grid-template-columns:
                    repeat(2, 1fr);
            }

            .summary-grid {
                grid-template-columns: 1fr;
            }
        }


        @media (max-width: 600px) {

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .reports-page {
                width: 95%;
            }

            .page-header h1 {
                font-size: 24px;
            }

            .plantora-header a {
                font-size: 25px;
            }
        }

    </style>

</head>


<body>


<!-- =====================================================
     PLANTORA HEADER
===================================================== -->

<div class="plantora-header">

    <a href="../index.php">
        🌿 PLANTORA
    </a>

</div>


<main class="reports-page">


    <!-- =================================================
         HEADER
    ================================================= -->

    <div class="page-header">

        <h1>
            📊 Supplier Reports
        </h1>

        <p>
            View Plantora's complete product, stock and
            stock request summary.
        </p>

        <div class="welcome">

            Welcome,
            <strong>
                <?php
                echo htmlspecialchars($supplier_name);
                ?>
            </strong>

        </div>

    </div>


    <?php if ($supplier_id <= 0): ?>


        <!-- =================================================
             SUPPLIER NOT FOUND
        ================================================= -->

        <div class="report-section">

            <div class="empty">

                <div class="empty-icon">
                    ⚠️
                </div>

                <h3>
                    Supplier Profile Not Found
                </h3>

                <p>
                    Please make sure your login email matches
                    the email registered in supplier_mast.
                </p>

            </div>

        </div>


    <?php else: ?>


        <!-- =================================================
             STATISTICS
        ================================================= -->

        <div class="stats-grid">


            <div class="stat-card">

                <div class="stat-icon">
                    🌱
                </div>

                <h2>
                    <?php echo $total_products; ?>
                </h2>

                <p>
                    Total Plantora Products
                </p>

            </div>


            <div class="stat-card">

                <div class="stat-icon">
                    📦
                </div>

                <h2>
                    <?php echo $total_stock; ?>
                </h2>

                <p>
                    Total Current Stock
                </p>

            </div>


            <div class="stat-card">

                <div class="stat-icon">
                    📋
                </div>

                <h2>
                    <?php echo $total_requests; ?>
                </h2>

                <p>
                    Total Stock Requests
                </p>

            </div>


            <div class="stat-card">

                <div class="stat-icon">
                    ⏳
                </div>

                <h2>
                    <?php echo $pending_requests; ?>
                </h2>

                <p>
                    Pending Requests
                </p>

            </div>


        </div>


        <!-- =================================================
             STOCK SUMMARY
        ================================================= -->

        <div class="report-section">

            <h2>
                📦 Stock Summary
            </h2>


            <div class="summary-grid">


                <div class="summary-box">

                    <h3>
                        Total Products
                    </h3>

                    <p>

                        Plantora currently has

                        <strong>
                            <?php echo $total_products; ?>
                        </strong>

                        active product(s).

                    </p>

                </div>


                <div class="summary-box">

                    <h3>
                        In Stock
                    </h3>

                    <p>

                        <strong>
                            <?php echo $in_stock; ?>
                        </strong>

                        product(s) currently have stock
                        available.

                    </p>

                </div>


                <div class="summary-box">

                    <h3>
                        Out of Stock
                    </h3>

                    <p>

                        <strong>
                            <?php echo $out_of_stock; ?>
                        </strong>

                        product(s) currently have no stock.

                    </p>

                </div>


                <div class="summary-box">

                    <h3>
                        Approved Requests
                    </h3>

                    <p>

                        <strong>
                            <?php echo $approved_requests; ?>
                        </strong>

                        stock request(s) have been approved.

                    </p>

                </div>


                <div class="summary-box">

                    <h3>
                        Pending Requests
                    </h3>

                    <p>

                        <strong>
                            <?php echo $pending_requests; ?>
                        </strong>

                        stock request(s) are waiting for
                        response.

                    </p>

                </div>


                <div class="summary-box">

                    <h3>
                        Rejected Requests
                    </h3>

                    <p>

                        <strong>
                            <?php echo $rejected_requests; ?>
                        </strong>

                        stock request(s) have been rejected.

                    </p>

                </div>


            </div>

        </div>


        <!-- =================================================
             CATEGORY SUMMARY
        ================================================= -->

        <div class="report-section">

            <h2>
                🌿 Category-wise Product Summary
            </h2>


            <?php if (count($categories) > 0): ?>


                <div class="table-wrapper">

                    <table>

                        <thead>

                            <tr>

                                <th>
                                    Category
                                </th>

                                <th>
                                    Number of Products
                                </th>

                                <th>
                                    Total Stock
                                </th>

                            </tr>

                        </thead>


                        <tbody>


                        <?php foreach ($categories as $category): ?>


                            <tr>

                                <td>

                                    <span class="product-name">

                                        <?php
                                        echo htmlspecialchars(
                                            $category["category"]
                                        );
                                        ?>

                                    </span>

                                </td>


                                <td>

                                    <?php
                                    echo (int)
                                        $category["product_count"];
                                    ?>

                                </td>


                                <td>

                                    <span class="stock">

                                        <?php
                                        echo (int)
                                            $category["category_stock"];
                                        ?>

                                    </span>

                                </td>

                            </tr>


                        <?php endforeach; ?>


                        </tbody>

                    </table>

                </div>


            <?php else: ?>


                <div class="empty">

                    <div class="empty-icon">
                        🌱
                    </div>

                    <h3>
                        No Products Found
                    </h3>

                    <p>
                        No active Plantora products are
                        currently available.
                    </p>

                </div>


            <?php endif; ?>

        </div>


        <!-- =================================================
             ALL PRODUCT STOCK REPORT
        ================================================= -->

        <div class="report-section">

            <h2>
                🌱 Complete Product Stock Report
            </h2>


            <?php if (count($products) > 0): ?>


                <div class="table-wrapper">

                    <table>

                        <thead>

                            <tr>

                                <th>
                                    Product ID
                                </th>

                                <th>
                                    Product
                                </th>

                                <th>
                                    Category
                                </th>

                                <th>
                                    Price
                                </th>

                                <th>
                                    Current Stock
                                </th>

                                <th>
                                    Status
                                </th>

                            </tr>

                        </thead>


                        <tbody>


                        <?php foreach ($products as $product): ?>


                            <tr>


                                <td>

                                    #
                                    <?php
                                    echo (int)
                                        $product["product_id"];
                                    ?>

                                </td>


                                <td>

                                    <span class="product-name">

                                        <?php
                                        echo htmlspecialchars(
                                            $product["product_name"]
                                        );
                                        ?>

                                    </span>

                                </td>


                                <td>

                                    <span class="category">

                                        <?php
                                        echo htmlspecialchars(
                                            $product["category"]
                                        );
                                        ?>

                                    </span>

                                </td>


                                <td>

                                    ₹<?php
                                    echo number_format(
                                        (float)$product["price"],
                                        2
                                    );
                                    ?>

                                </td>


                                <td>

                                    <span class="stock
                                        <?php
                                        echo (
                                            (int)$product["stock"] <= 0
                                        )
                                            ? "zero"
                                            : "";
                                        ?>">

                                        <?php
                                        echo (int)
                                            $product["stock"];
                                        ?>

                                    </span>

                                </td>


                                <td>


                                    <?php
                                    if (
                                        (int)$product["stock"] > 0
                                    ):
                                    ?>

                                        <span class="status active">
                                            In Stock
                                        </span>

                                    <?php else: ?>

                                        <span class="status inactive">
                                            Out of Stock
                                        </span>

                                    <?php endif; ?>


                                </td>


                            </tr>


                        <?php endforeach; ?>


                        </tbody>

                    </table>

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
                        There are currently no active products
                        in Plantora.
                    </p>

                </div>


            <?php endif; ?>

        </div>


        <!-- =================================================
             RECENT STOCK REQUESTS
        ================================================= -->

        <div class="report-section">

            <h2>
                📋 Recent Stock Requests
            </h2>


            <?php if (count($requests) > 0): ?>


                <div class="table-wrapper">

                    <table>

                        <thead>

                            <tr>

                                <th>
                                    Product
                                </th>

                                <th>
                                    Category
                                </th>

                                <th>
                                    Requested Quantity
                                </th>

                                <th>
                                    Status
                                </th>

                                <th>
                                    Request Date
                                </th>

                                <th>
                                    Response Date
                                </th>

                            </tr>

                        </thead>


                        <tbody>


                        <?php foreach ($requests as $request): ?>


                            <tr>


                                <td>

                                    <span class="product-name">

                                        <?php
                                        echo htmlspecialchars(
                                            $request["product_name"]
                                                ?? "Product"
                                        );
                                        ?>

                                    </span>

                                </td>


                                <td>

                                    <span class="category">

                                        <?php
                                        echo htmlspecialchars(
                                            $request["category"]
                                                ?? "-"
                                        );
                                        ?>

                                    </span>

                                </td>


                                <td>

                                    <?php
                                    echo (int)
                                        $request[
                                            "requested_quantity"
                                        ];
                                    ?>

                                </td>


                                <td>

                                    <?php

                                    $status =
                                        $request["status"]
                                        ?? "Pending";

                                    $status_class =
                                        strtolower($status);

                                    ?>

                                    <span class="status
                                        <?php
                                        echo htmlspecialchars(
                                            $status_class
                                        );
                                        ?>">

                                        <?php
                                        echo htmlspecialchars(
                                            $status
                                        );
                                        ?>

                                    </span>

                                </td>


                                <td>

                                    <?php

                                    echo !empty(
                                        $request["request_date"]
                                    )
                                        ? date(
                                            "d M Y, h:i A",
                                            strtotime(
                                                $request[
                                                    "request_date"
                                                ]
                                            )
                                        )
                                        : "-";

                                    ?>

                                </td>


                                <td>

                                    <?php

                                    echo !empty(
                                        $request["response_date"]
                                    )
                                        ? date(
                                            "d M Y, h:i A",
                                            strtotime(
                                                $request[
                                                    "response_date"
                                                ]
                                            )
                                        )
                                        : "-";

                                    ?>

                                </td>


                            </tr>


                        <?php endforeach; ?>


                        </tbody>

                    </table>

                </div>


            <?php else: ?>


                <div class="empty">

                    <div class="empty-icon">
                        📋
                    </div>

                    <h3>
                        No Stock Requests
                    </h3>

                    <p>
                        You don't have any stock requests yet.
                    </p>

                </div>


            <?php endif; ?>


        </div>


    <?php endif; ?>


</main>


</body>

</html>