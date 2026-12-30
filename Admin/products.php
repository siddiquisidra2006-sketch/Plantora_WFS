<?php
session_start();

require_once "../includes/db.php";

/* =========================================================
   ADMIN LOGIN CHECK
========================================================= */

if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] !== "Admin") {
    header("Location: ../login.php");
    exit();
}

$message = "";
$error = "";
if (isset($_GET["updated"]) && $_GET["updated"] == "1") {
    $message = "Product updated successfully.";
}

/* =========================================================
   DELETE PRODUCT
========================================================= */

if (isset($_GET["delete"])) {

    $product_id = intval($_GET["delete"]);

    $stmt = $conn->prepare(
        "DELETE FROM products WHERE product_id = ?"
    );

    $stmt->bind_param("i", $product_id);

    if ($stmt->execute()) {
        $message = "Product deleted successfully.";
    } else {
        $error = "Unable to delete product.";
    }

    $stmt->close();
}


/* =========================================================
   ADD PRODUCT
========================================================= */

if (isset($_POST["add_product"])) {

    $product_name = trim($_POST["product_name"]);
    $category = trim($_POST["category"]);
    $description = trim($_POST["description"]);
    $price = floatval($_POST["price"]);
    $quantity = intval($_POST["quantity"]);
    $stock = intval($_POST["stock"]);
    $status = intval($_POST["status"]);

    $image_name = "";


    /* IMAGE UPLOAD */

    if (
        isset($_FILES["image"]) &&
        $_FILES["image"]["error"] === 0
    ) {

        $original_name = basename($_FILES["image"]["name"]);

        $extension = strtolower(
            pathinfo($original_name, PATHINFO_EXTENSION)
        );

        $allowed_extensions = [
            "jpg",
            "jpeg",
            "png",
            "webp"
        ];

        if (in_array($extension, $allowed_extensions)) {

            $image_name =
                time() . "_" .
                preg_replace(
                    "/[^A-Za-z0-9._-]/",
                    "_",
                    $original_name
                );

            $upload_folder = "../images/";

            if (!is_dir($upload_folder)) {
                mkdir($upload_folder, 0777, true);
            }

            move_uploaded_file(
                $_FILES["image"]["tmp_name"],
                $upload_folder . $image_name
            );
        }
    }


    $stmt = $conn->prepare("
        INSERT INTO products
        (
            product_name,
            category,
            description,
            price,
            quantity,
            stock,
            image,
            status
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "sssdiisi",
        $product_name,
        $category,
        $description,
        $price,
        $quantity,
        $stock,
        $image_name,
        $status
    );


    if ($stmt->execute()) {

        $message = "Product added successfully.";

    } else {

        $error =
            "Error adding product: " .
            $stmt->error;
    }

    $stmt->close();
}


/* =========================================================
   UPDATE PRODUCT
========================================================= */

if (isset($_POST["update_product"])) {

    $product_id = intval($_POST["product_id"]);

    $product_name = trim($_POST["product_name"]);
    $category = trim($_POST["category"]);
    $description = trim($_POST["description"]);
    $price = floatval($_POST["price"]);
    $quantity = intval($_POST["quantity"]);
    $stock = intval($_POST["stock"]);
    $status = intval($_POST["status"]);


    /* CHECK NEW IMAGE */

    if (
        isset($_FILES["image"]) &&
        $_FILES["image"]["error"] === 0
    ) {

        $original_name =
            basename($_FILES["image"]["name"]);

        $extension =
            strtolower(
                pathinfo(
                    $original_name,
                    PATHINFO_EXTENSION
                )
            );

        $allowed_extensions = [
            "jpg",
            "jpeg",
            "png",
            "webp"
        ];

        if (in_array($extension, $allowed_extensions)) {

            $image_name =
                time() . "_" .
                preg_replace(
                    "/[^A-Za-z0-9._-]/",
                    "_",
                    $original_name
                );

            $upload_folder = "../images/";

            if (!is_dir($upload_folder)) {
                mkdir(
                    $upload_folder,
                    0777,
                    true
                );
            }

            move_uploaded_file(
                $_FILES["image"]["tmp_name"],
                $upload_folder . $image_name
            );


            $stmt = $conn->prepare("
                UPDATE products

                SET
                    product_name = ?,
                    category = ?,
                    description = ?,
                    price = ?,
                    quantity = ?,
                    stock = ?,
                    image = ?,
                    status = ?

                WHERE product_id = ?
            ");

            $stmt->bind_param(
                "sssdiisii",
                $product_name,
                $category,
                $description,
                $price,
                $quantity,
                $stock,
                $image_name,
                $status,
                $product_id
            );

        } else {

            $error =
                "Invalid image format. Please use JPG, JPEG, PNG or WEBP.";
        }

    } else {

        $stmt = $conn->prepare("
            UPDATE products

            SET
                product_name = ?,
                category = ?,
                description = ?,
                price = ?,
                quantity = ?,
                stock = ?,
                status = ?

            WHERE product_id = ?
        ");

        $stmt->bind_param(
            "sssdiisi",
            $product_name,
            $category,
            $description,
            $price,
            $quantity,
            $stock,
            $status,
            $product_id
        );
    }


    if ($error === "") {

        if ($stmt->execute()) {

    header("Location: products.php?updated=1");
    exit();

} else {

    $error =
        "Error updating product: " .
        $stmt->error;
}

        $stmt->close();
    }
}


/* =========================================================
   SEARCH + CATEGORY FILTER
========================================================= */

$search = isset($_GET["search"])
    ? trim($_GET["search"])
    : "";

$filter_category =
    isset($_GET["category"])
        ? trim($_GET["category"])
        : "";


$sql = "
    SELECT *
    FROM products
    WHERE 1=1
";

$params = [];
$types = "";


/* SEARCH */

if ($search !== "") {

    $sql .= "
        AND (
            product_name LIKE ?
            OR category LIKE ?
        )
    ";

    $search_value =
        "%" . $search . "%";

    $params[] = $search_value;
    $params[] = $search_value;

    $types .= "ss";
}


/* CATEGORY */

if ($filter_category !== "") {

    $sql .= "
        AND category = ?
    ";

    $params[] =
        $filter_category;

    $types .= "s";
}


$sql .= "
    ORDER BY product_id DESC
";


$stmt = $conn->prepare($sql);

if (!empty($params)) {

    $stmt->bind_param(
        $types,
        ...$params
    );
}

$stmt->execute();

$products = $stmt->get_result();

$stmt->close();


/* =========================================================
   PRODUCT COUNTS
========================================================= */

$total_products = 0;
$active_products = 0;
$inactive_products = 0;
$total_stock = 0;


$count_result = $conn->query("
    SELECT
        COUNT(*) AS total_products,
        SUM(status = 1) AS active_products,
        SUM(status = 0) AS inactive_products,
        COALESCE(SUM(stock), 0) AS total_stock

    FROM products
");


if ($count_result) {

    $counts =
        $count_result->fetch_assoc();

    $total_products =
        intval($counts["total_products"]);

    $active_products =
        intval($counts["active_products"]);

    $inactive_products =
        intval($counts["inactive_products"]);

    $total_stock =
        intval($counts["total_stock"]);
}


/* =========================================================
   EDIT PRODUCT
========================================================= */

$edit_product = null;

if (isset($_GET["edit"])) {

    $edit_id =
        intval($_GET["edit"]);

    $stmt = $conn->prepare("
        SELECT *
        FROM products
        WHERE product_id = ?
    ");

    $stmt->bind_param(
        "i",
        $edit_id
    );

    $stmt->execute();

    $result =
        $stmt->get_result();

    if ($result->num_rows > 0) {

        $edit_product =
            $result->fetch_assoc();
    }

    $stmt->close();
}


/* =========================================================
   CATEGORIES
========================================================= */
/* =========================================================
   CATEGORIES FROM DATABASE
========================================================= */

$categories = [];

$category_result = $conn->query("
    SELECT category_name
    FROM categories
    WHERE status = 1
    ORDER BY category_name ASC
");

if ($category_result) {

    while ($cat = $category_result->fetch_assoc()) {

        $categories[] = $cat["category_name"];

    }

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

<title>Products | Plantora Admin</title>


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
        "Segoe UI",
        Arial,
        sans-serif;

    background: #f5f7f5;

    color: #26352c;
}


/* =========================================================
   SIDEBAR
========================================================= */

.sidebar {

    position: fixed;

    left: 0;
    top: 0;

    width: 245px;
    height: 100vh;

    background:
        linear-gradient(
            180deg,
            #174d31 0%,
            #1f6743 100%
        );

    padding: 28px 16px;

    box-shadow:
        4px 0 20px
        rgba(0,0,0,0.08);

    z-index: 100;
}


.logo {

    text-align: center;

    color: white;

    font-size: 27px;

    font-weight: 800;

    letter-spacing: 1px;

    margin-bottom: 38px;
}

.logo span {
    color: #bfe5c9;
}


.menu a {

    display: flex;

    align-items: center;

    gap: 12px;

    color: #eaf5ed;

    text-decoration: none;

    padding: 13px 15px;

    margin-bottom: 6px;

    border-radius: 9px;

    font-size: 14px;

    transition:
        background .2s,
        transform .2s;
}


.menu a:hover {

    background:
        rgba(255,255,255,0.10);

    transform: translateX(2px);
}


.menu a.active {

    background: #ffffff;

    color: #1f6743;

    font-weight: 700;

    box-shadow:
        0 4px 12px
        rgba(0,0,0,0.10);
}


.logout {

    position: absolute;

    left: 16px;
    right: 16px;

    bottom: 25px;
}


.logout a {

    display: flex;

    align-items: center;

    justify-content: center;

    gap: 8px;

    padding: 11px;

    background:
        rgba(255,255,255,0.10);

    color: white;

    text-decoration: none;

    border-radius: 8px;

    font-size: 14px;

    transition: .2s;
}


.logout a:hover {
    background: #c94a4a;
}


/* =========================================================
   MAIN
========================================================= */

.main {

    margin-left: 245px;

    padding: 32px 38px;

    min-height: 100vh;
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


.page-header h1 {

    color: #194f32;

    font-size: 30px;

    margin-bottom: 5px;
}


.page-header p {

    color: #77827b;

    font-size: 14px;
}


.add-main-btn {

    display: flex;

    align-items: center;

    gap: 8px;

    border: none;

    background: #1f6743;

    color: white;

    padding: 12px 19px;

    border-radius: 9px;

    font-size: 14px;

    font-weight: 600;

    cursor: pointer;

    box-shadow:
        0 5px 15px
        rgba(31,103,67,.18);

    transition: .2s;
}


.add-main-btn:hover {

    background: #185335;

    transform: translateY(-1px);
}


/* =========================================================
   ALERTS
========================================================= */

.alert {

    padding: 13px 17px;

    border-radius: 9px;

    margin-bottom: 22px;

    font-size: 14px;
}


.success {

    background: #e8f5ec;

    color: #257143;

    border: 1px solid #cce7d4;
}


.error {

    background: #fff0f0;

    color: #c53e3e;

    border: 1px solid #f2cccc;
}


/* =========================================================
   STAT CARDS
========================================================= */

.stats {

    display: grid;

    grid-template-columns:
        repeat(4, 1fr);

    gap: 17px;

    margin-bottom: 25px;
}


.stat-card {

    background: white;

    border-radius: 13px;

    padding: 20px;

    border: 1px solid #edf0ed;

    box-shadow:
        0 4px 16px
        rgba(31,103,67,.06);

    display: flex;

    align-items: center;

    gap: 15px;
}


.stat-icon {

    width: 48px;
    height: 48px;

    display: flex;

    align-items: center;
    justify-content: center;

    border-radius: 11px;

    background: #edf7f0;

    font-size: 22px;
}


.stat-content small {

    display: block;

    color: #7d8780;

    font-size: 12px;

    margin-bottom: 5px;
}


.stat-content strong {

    color: #214c33;

    font-size: 23px;
}


/* =========================================================
   SEARCH BAR
========================================================= */

.toolbar {

    background: white;

    padding: 18px;

    border-radius: 13px;

    border: 1px solid #edf0ed;

    box-shadow:
        0 4px 16px
        rgba(31,103,67,.05);

    margin-bottom: 22px;
}


.search-form {

    display: grid;

    grid-template-columns:
        1fr 210px auto auto;

    gap: 10px;
}


.search-input,
.category-select {

    height: 46px;

    border: 1px solid #d9dfda;

    border-radius: 8px;

    padding: 0 14px;

    font-size: 14px;

    color: #334238;

    outline: none;

    background: white;
}


.search-input:focus,
.category-select:focus {

    border-color: #4a8a64;

    box-shadow:
        0 0 0 3px
        rgba(74,138,100,.10);
}


.search-btn {

    height: 46px;

    padding: 0 20px;

    border: none;

    border-radius: 8px;

    background: #1f6743;

    color: white;

    font-weight: 600;

    cursor: pointer;
}


.clear-btn {

    height: 46px;

    display: flex;

    align-items: center;

    justify-content: center;

    padding: 0 17px;

    border-radius: 8px;

    text-decoration: none;

    color: #657169;

    background: #f1f3f1;

    font-size: 14px;
}


.clear-btn:hover {
    background: #e7ebe7;
}


/* =========================================================
   TABLE
========================================================= */

.table-card {

    background: white;

    border: 1px solid #edf0ed;

    border-radius: 15px;

    box-shadow:
        0 4px 18px
        rgba(31,103,67,.06);

    overflow: hidden;
}


.table-header {

    padding: 19px 23px;

    display: flex;

    justify-content: space-between;

    align-items: center;

    border-bottom: 1px solid #edf0ed;
}


.table-header h2 {

    font-size: 18px;

    color: #214f34;
}


.table-header span {

    font-size: 13px;

    color: #7b857e;
}


.table-wrapper {
    overflow-x: auto;
}


table {

    width: 100%;

    min-width: 1050px;

    border-collapse: collapse;
}


thead th {

    background: #f0f6f1;

    color: #35694b;

    padding: 14px 16px;

    text-align: left;

    font-size: 12px;

    font-weight: 700;

    text-transform: uppercase;

    letter-spacing: .4px;

    white-space: nowrap;
}


tbody td {

    padding: 16px;

    border-bottom: 1px solid #edf0ed;

    vertical-align: middle;

    font-size: 14px;
}


tbody tr {

    transition:
        background .2s;
}


tbody tr:hover {

    background: #fbfdfb;
}


tbody tr:last-child td {
    border-bottom: none;
}


/* =========================================================
   PRODUCT
========================================================= */

.product-cell {

    display: flex;

    align-items: center;

    gap: 13px;

    min-width: 300px;
}


.product-image {

    width: 65px;
    height: 65px;

    flex-shrink: 0;

    object-fit: cover;

    border-radius: 10px;

    border: 1px solid #e2e9e3;

    background: #f3f6f3;
}


.no-image {

    width: 65px;
    height: 65px;

    flex-shrink: 0;

    display: flex;

    align-items: center;

    justify-content: center;

    border-radius: 10px;

    background: #f0f4f1;

    color: #87928b;

    font-size: 11px;
}


.product-info {

    max-width: 240px;
}


.product-name {

    color: #25372b;

    font-weight: 700;

    line-height: 1.35;

    font-size: 14px;

    margin-bottom: 4px;
}


.product-id {

    color: #89928c;

    font-size: 11px;
}


/* =========================================================
   CATEGORY
========================================================= */

.category-badge {

    display: inline-block;

    padding: 6px 10px;

    background: #f0f6f1;

    color: #39714f;

    border-radius: 7px;

    font-size: 12px;

    font-weight: 600;

    white-space: nowrap;
}


/* =========================================================
   PRICE
========================================================= */

.price {

    font-weight: 700;

    color: #294e37;

    white-space: nowrap;
}


/* =========================================================
   STOCK
========================================================= */

.stock-number {

    font-weight: 700;

    color: #34463a;
}


.stock-low {

    color: #d78a20;
}


.stock-out {

    color: #d24b4b;
}


/* =========================================================
   STATUS
========================================================= */

.status-badge {

    display: inline-flex;

    align-items: center;

    gap: 5px;

    padding: 6px 10px;

    border-radius: 20px;

    font-size: 11px;

    font-weight: 700;

    white-space: nowrap;
}


.status-active {

    background: #e8f6ed;

    color: #287749;
}


.status-inactive {

    background: #fff0f0;

    color: #d34c4c;
}


/* =========================================================
   ACTIONS
========================================================= */

.actions {

    display: flex;

    gap: 7px;

    white-space: nowrap;
}


.action-btn {

    display: inline-flex;

    align-items: center;

    justify-content: center;

    gap: 5px;

    padding: 8px 11px;

    border-radius: 7px;

    text-decoration: none;

    font-size: 12px;

    font-weight: 600;

    transition: .2s;
}


.edit-btn {

    background: #edf6f0;

    color: #287047;

    border: 1px solid #d5e8da;
}


.edit-btn:hover {
    background: #dceee2;
}


.delete-btn {

    background: #fff0f0;

    color: #d14848;

    border: 1px solid #f2d0d0;
}


.delete-btn:hover {
    background: #ffe1e1;
}


/* =========================================================
   EMPTY
========================================================= */

.empty {

    text-align: center;

    padding: 60px 20px;

    color: #7b857e;
}


.empty-icon {

    font-size: 42px;

    margin-bottom: 12px;
}


.empty h3 {

    color: #405148;

    margin-bottom: 5px;
}


/* =========================================================
   MODAL
========================================================= */

.modal {

    display: none;

    position: fixed;

    inset: 0;

    background:
        rgba(19,38,27,.48);

    z-index: 500;

    align-items: center;

    justify-content: center;

    padding: 20px;
}


.modal.show {
    display: flex;
}


.modal-box {

    width: 100%;

    max-width: 760px;

    max-height: 92vh;

    overflow-y: auto;

    background: white;

    border-radius: 16px;

    box-shadow:
        0 20px 60px
        rgba(0,0,0,.20);
}


.modal-header {

    display: flex;

    align-items: center;

    justify-content: space-between;

    padding: 21px 24px;

    border-bottom: 1px solid #edf0ed;
}


.modal-header h2 {

    color: #1f5f3d;

    font-size: 20px;
}


.close {

    border: none;

    background: #f1f3f1;

    width: 34px;
    height: 34px;

    border-radius: 50%;

    cursor: pointer;

    font-size: 20px;

    color: #56625a;
}


.modal-body {

    padding: 24px;
}


.form-grid {

    display: grid;

    grid-template-columns:
        1fr 1fr;

    gap: 17px;
}


.form-group {

    display: flex;

    flex-direction: column;

    gap: 7px;
}


.form-group.full {
    grid-column: 1 / -1;
}


.form-group label {

    color: #405047;

    font-size: 13px;

    font-weight: 600;
}


.form-group input,
.form-group select,
.form-group textarea {

    width: 100%;

    padding: 11px 12px;

    border: 1px solid #d8dfd9;

    border-radius: 8px;

    outline: none;

    font-size: 14px;

    color: #354239;

    background: white;
}


.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {

    border-color: #4c8b65;

    box-shadow:
        0 0 0 3px
        rgba(76,139,101,.10);
}


.form-group textarea {

    min-height: 100px;

    resize: vertical;
}


.current-image {

    width: 75px;
    height: 75px;

    object-fit: cover;

    border-radius: 9px;

    margin-top: 5px;
}


.modal-footer {

    display: flex;

    justify-content: flex-end;

    gap: 10px;

    padding: 18px 24px;

    border-top: 1px solid #edf0ed;
}


.cancel-btn {

    border: none;

    background: #f0f2f0;

    color: #5f6a62;

    padding: 11px 18px;

    border-radius: 8px;

    cursor: pointer;
}


.save-btn {

    border: none;

    background: #1f6743;

    color: white;

    padding: 11px 20px;

    border-radius: 8px;

    font-weight: 600;

    cursor: pointer;
}


.save-btn:hover {
    background: #185335;
}


/* =========================================================
   RESPONSIVE
========================================================= */

@media(max-width: 1100px) {

    .stats {

        grid-template-columns:
            repeat(2, 1fr);
    }

    .search-form {

        grid-template-columns:
            1fr 1fr;
    }
}


@media(max-width: 800px) {

    .sidebar {

        width: 70px;

        padding: 20px 10px;
    }

    .logo {

        font-size: 0;
    }

    .logo:after {

        content: "P";

        font-size: 25px;
        color: white;
    }

    .menu a {

        justify-content: center;

        font-size: 0;
    }

    .menu a:first-letter {
        font-size: 18px;
    }

    .logout a {
        font-size: 0;
    }

    .logout a:before {
        content: "↪";
        font-size: 18px;
    }

    .main {

        margin-left: 70px;

        padding: 25px 18px;
    }

    .page-header {

        align-items: flex-start;

        gap: 15px;
    }

    .page-header h1 {
        font-size: 24px;
    }
}


@media(max-width: 600px) {

    .stats {

        grid-template-columns: 1fr;
    }

    .search-form {

        grid-template-columns: 1fr;
    }

    .page-header {

        flex-direction: column;
    }

    .add-main-btn {

        width: 100%;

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


<!-- =====================================================
     SIDEBAR
===================================================== -->

<aside class="sidebar">

    <div class="logo">
        PLAN<span>TORA</span>
    </div>


    <nav class="menu">

        <a href="dashboard.php">
            🏠 <span>Dashboard</span>
        </a>

        <a href="products.php" class="active">
            🌱 <span>Products</span>
        </a>

        <a href="categories.php">
            📂 <span>Categories</span>
        </a>

        <a href="customers.php">
            👥 <span>Customers</span>
        </a>

        <a href="suppliers.php">
            🚚 <span>Suppliers</span>
        </a>

        <a href="orders.php">
            🛒 <span>Orders</span>
        </a>

        <a href="invoices.php">
            🧾 <span>Invoices</span>
        </a>

        <a href="reports.php">
            📊 <span>Reports</span>
        </a>

        <a href="stock_request.php">
            📦 <span>Stock Requests</span>
        </a>

    </nav>


    <div class="logout">

        <a href="logout.php">
            ↪ Logout
        </a>

    </div>

</aside>


<!-- =====================================================
     MAIN CONTENT
===================================================== -->

<main class="main">


    <!-- HEADER -->

    <div class="page-header">

        <div>

            <h1>Products</h1>

            <p>
                Manage your Plantora product inventory
            </p>

        </div>


        <button
            class="add-main-btn"
            onclick="openAddModal()"
        >
            ＋ Add Product
        </button>

    </div>


    <!-- ALERT -->

    <?php if ($message !== ""): ?>

        <div class="alert success">
            ✓
            <?php
            echo htmlspecialchars($message);
            ?>
        </div>

    <?php endif; ?>


    <?php if ($error !== ""): ?>

        <div class="alert error">
            ⚠
            <?php
            echo htmlspecialchars($error);
            ?>
        </div>

    <?php endif; ?>


    <!-- =================================================
         STATISTICS
    ================================================== -->

    <div class="stats">


        <div class="stat-card">

            <div class="stat-icon">
                🌿
            </div>

            <div class="stat-content">

                <small>
                    Total Products
                </small>

                <strong>
                    <?php
                    echo $total_products;
                    ?>
                </strong>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon">
                ✓
            </div>

            <div class="stat-content">

                <small>
                    Active Products
                </small>

                <strong>
                    <?php
                    echo $active_products;
                    ?>
                </strong>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon">
                ⏸
            </div>

            <div class="stat-content">

                <small>
                    Inactive Products
                </small>

                <strong>
                    <?php
                    echo $inactive_products;
                    ?>
                </strong>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon">
                📦
            </div>

            <div class="stat-content">

                <small>
                    Total Stock
                </small>

                <strong>
                    <?php
                    echo $total_stock;
                    ?>
                </strong>

            </div>

        </div>

    </div>


    <!-- =================================================
         SEARCH / FILTER
    ================================================== -->

    <div class="toolbar">

        <form
            method="GET"
            class="search-form"
        >

            <input
                type="text"
                name="search"
                class="search-input"
                placeholder="Search product name or category..."
                value="<?php
                    echo htmlspecialchars($search);
                ?>"
            >


            <select
                name="category"
                class="category-select"
            >

                <option value="">
                    All Categories
                </option>


                <?php foreach ($categories as $cat): ?>

                    <option
                        value="<?php
                            echo htmlspecialchars($cat);
                        ?>"
                        <?php
                        if ($filter_category === $cat) {
                            echo "selected";
                        }
                        ?>
                    >

                        <?php
                        echo htmlspecialchars($cat);
                        ?>

                    </option>

                <?php endforeach; ?>

            </select>


            <button
                type="submit"
                class="search-btn"
            >
                🔎 Search
            </button>


            <?php if (
                $search !== "" ||
                $filter_category !== ""
            ): ?>

                <a
                    href="products.php"
                    class="clear-btn"
                >
                    Clear
                </a>

            <?php else: ?>

                <div></div>

            <?php endif; ?>

        </form>

    </div>


    <!-- =================================================
         PRODUCT TABLE
    ================================================== -->

    <div class="table-card">


        <div class="table-header">

            <h2>
                Product Inventory
            </h2>

            <span>
                <?php
                echo $products->num_rows;
                ?>
                product(s) displayed
            </span>

        </div>


        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>

                        <th>
                            ID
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
                            Quantity
                        </th>

                        <th>
                            Stock
                        </th>

                        <th>
                            Status
                        </th>

                        <th>
                            Actions
                        </th>

                    </tr>

                </thead>


                <tbody>


                <?php if (
                    $products &&
                    $products->num_rows > 0
                ): ?>


                    <?php while (
                        $product =
                        $products->fetch_assoc()
                    ): ?>


                        <tr>


                            <!-- ID -->

                            <td>

                                <strong>
                                    #
                                    <?php
                                    echo $product["product_id"];
                                    ?>
                                </strong>

                            </td>


                            <!-- PRODUCT -->

                            <td>

                                <div class="product-cell">


                                    <?php if (
                                        !empty(
                                            $product["image"]
                                        )
                                    ): ?>

                                        <img
                                            src="../images/<?php
                                                echo htmlspecialchars(
                                                    $product["image"]
                                                );
                                            ?>"
                                            class="product-image"
                                            alt="Product"
                                        >

                                    <?php else: ?>

                                        <div class="no-image">
                                            No Image
                                        </div>

                                    <?php endif; ?>


                                    <div class="product-info">

                                        <div class="product-name">

                                            <?php
                                            echo htmlspecialchars(
                                                $product[
                                                    "product_name"
                                                ]
                                            );
                                            ?>

                                        </div>

                                        <div class="product-id">

                                            Product ID:
                                            <?php
                                            echo $product[
                                                "product_id"
                                            ];
                                            ?>

                                        </div>

                                    </div>

                                </div>

                            </td>


                            <!-- CATEGORY -->

                            <td>

                                <span
                                    class="category-badge"
                                >

                                    <?php
                                    echo htmlspecialchars(
                                        $product["category"]
                                    );
                                    ?>

                                </span>

                            </td>


                            <!-- PRICE -->

                            <td>

                                <span class="price">

                                    ₹<?php
                                    echo number_format(
                                        $product["price"],
                                        2
                                    );
                                    ?>

                                </span>

                            </td>


                            <!-- QUANTITY -->

                            <td>

                                <?php
                                echo intval(
                                    $product["quantity"]
                                );
                                ?>

                            </td>


                            <!-- STOCK -->

                            <td>

                                <?php

                                $stock =
                                    intval(
                                        $product["stock"]
                                    );

                                if ($stock == 0) {

                                    $stock_class =
                                        "stock-out";

                                } elseif ($stock <= 5) {

                                    $stock_class =
                                        "stock-low";

                                } else {

                                    $stock_class =
                                        "stock-number";
                                }

                                ?>

                                <span
                                    class="<?php
                                        echo $stock_class;
                                    ?>"
                                >

                                    <?php
                                    echo $stock;
                                    ?>

                                    <?php
                                    if ($stock == 0) {
                                        echo " · Out";
                                    } elseif ($stock <= 5) {
                                        echo " · Low";
                                    }
                                    ?>

                                </span>

                            </td>


                            <!-- STATUS -->

                            <td>

                                <?php if (
                                    $product["status"] == 1
                                ): ?>

                                    <span
                                        class="status-badge status-active"
                                    >
                                        ● Active
                                    </span>

                                <?php else: ?>

                                    <span
                                        class="status-badge status-inactive"
                                    >
                                        ● Inactive
                                    </span>

                                <?php endif; ?>

                            </td>


                            <!-- ACTIONS -->

                            <td>

                                <div class="actions">


                                    <a
                                        href="products.php?edit=<?php
                                            echo $product[
                                                "product_id"
                                            ];
                                        ?>"
                                        class="action-btn edit-btn"
                                    >
                                        ✏ Edit
                                    </a>


                                    <a
                                        href="products.php?delete=<?php
                                            echo $product[
                                                "product_id"
                                            ];
                                        ?>"
                                        class="action-btn delete-btn"
                                        onclick="
                                            return confirm(
                                                'Are you sure you want to delete this product?'
                                            );
                                        "
                                    >
                                        🗑 Delete
                                    </a>


                                </div>

                            </td>


                        </tr>


                    <?php endwhile; ?>


                <?php else: ?>


                    <tr>

                        <td colspan="8">

                            <div class="empty">

                                <div class="empty-icon">
                                    🌱
                                </div>

                                <h3>
                                    No Products Found
                                </h3>

                                <p>
                                    Try changing your search
                                    or add a new product.
                                </p>

                            </div>

                        </td>

                    </tr>


                <?php endif; ?>


                </tbody>

            </table>

        </div>

    </div>


</main>


<!-- =====================================================
     ADD PRODUCT MODAL
===================================================== -->

<div
    class="modal"
    id="addModal"
>


    <div class="modal-box">


        <div class="modal-header">

            <h2>
                Add New Product
            </h2>

            <button
                class="close"
                onclick="closeAddModal()"
            >
                ×
            </button>

        </div>


        <form
            method="POST"
            enctype="multipart/form-data"
        >


            <div class="modal-body">


                <div class="form-grid">


                    <!-- NAME -->

                    <div class="form-group">

                        <label>
                            Product Name *
                        </label>

                        <input
                            type="text"
                            name="product_name"
                            required
                            placeholder="e.g. Money Plant"
                        >

                    </div>


                    <!-- CATEGORY -->

                    <div class="form-group">

                        <label>
                            Category *
                        </label>

                        <select
                            name="category"
                            required
                        >

                            <option value="">
                                Select Category
                            </option>

                            <?php foreach (
                                $categories as $cat
                            ): ?>

                                <option
                                    value="<?php
                                        echo htmlspecialchars($cat);
                                    ?>"
                                >
                                    <?php
                                    echo htmlspecialchars($cat);
                                    ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- DESCRIPTION -->

                    <div class="form-group full">

                        <label>
                            Description
                        </label>

                        <textarea
                            name="description"
                            placeholder="Enter product description..."
                        ></textarea>

                    </div>


                    <!-- PRICE -->

                    <div class="form-group">

                        <label>
                            Price (₹) *
                        </label>

                        <input
                            type="number"
                            name="price"
                            min="0"
                            step="0.01"
                            required
                            placeholder="0.00"
                        >

                    </div>


                    <!-- QUANTITY -->

                    <div class="form-group">

                        <label>
                            Quantity *
                        </label>

                        <input
                            type="number"
                            name="quantity"
                            min="0"
                            value="1"
                            required
                        >

                    </div>


                    <!-- STOCK -->

                    <div class="form-group">

                        <label>
                            Stock *
                        </label>

                        <input
                            type="number"
                            name="stock"
                            min="0"
                            value="0"
                            required
                        >

                    </div>


                    <!-- STATUS -->

                    <div class="form-group">

                        <label>
                            Status
                        </label>

                        <select name="status">

                            <option value="1">
                                Active
                            </option>

                            <option value="0">
                                Inactive
                            </option>

                        </select>

                    </div>


                    <!-- IMAGE -->

                    <div class="form-group full">

                        <label>
                            Product Image
                        </label>

                        <input
                            type="file"
                            name="image"
                            accept=".jpg,.jpeg,.png,.webp"
                        >

                    </div>


                </div>

            </div>


            <div class="modal-footer">

                <button
                    type="button"
                    class="cancel-btn"
                    onclick="closeAddModal()"
                >
                    Cancel
                </button>


                <button
                    type="submit"
                    name="add_product"
                    class="save-btn"
                >
                    ✓ Add Product
                </button>

            </div>


        </form>

    </div>

</div>


<!-- =====================================================
     EDIT PRODUCT MODAL
===================================================== -->

<?php if ($edit_product): ?>

<div
    class="modal show"
    id="editModal"
>


    <div class="modal-box">


        <div class="modal-header">

            <h2>
                Edit Product
            </h2>

            <a
                href="products.php"
                class="close"
                style="
                    display:flex;
                    align-items:center;
                    justify-content:center;
                    text-decoration:none;
                "
            >
                ×
            </a>

        </div>


        <form
            method="POST"
            enctype="multipart/form-data"
        >


            <input
                type="hidden"
                name="product_id"
                value="<?php
                    echo $edit_product["product_id"];
                ?>"
            >


            <div class="modal-body">


                <div class="form-grid">


                    <!-- NAME -->

                    <div class="form-group">

                        <label>
                            Product Name *
                        </label>

                        <input
                            type="text"
                            name="product_name"
                            required
                            value="<?php
                                echo htmlspecialchars(
                                    $edit_product[
                                        "product_name"
                                    ]
                                );
                            ?>"
                        >

                    </div>


                    <!-- CATEGORY -->

                    <div class="form-group">

                        <label>
                            Category *
                        </label>

                        <select
                            name="category"
                            required
                        >

                            <?php foreach (
                                $categories as $cat
                            ): ?>

                                <option
                                    value="<?php
                                        echo htmlspecialchars($cat);
                                    ?>"
                                    <?php
                                    if (
                                        $edit_product[
                                            "category"
                                        ] === $cat
                                    ) {
                                        echo "selected";
                                    }
                                    ?>
                                >
                                    <?php
                                    echo htmlspecialchars($cat);
                                    ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- DESCRIPTION -->

                    <div class="form-group full">

                        <label>
                            Description
                        </label>

                        <textarea
                            name="description"
                        ><?php
                            echo htmlspecialchars(
                                $edit_product[
                                    "description"
                                ]
                            );
                        ?></textarea>

                    </div>


                    <!-- PRICE -->

                    <div class="form-group">

                        <label>
                            Price (₹) *
                        </label>

                        <input
                            type="number"
                            name="price"
                            min="0"
                            step="0.01"
                            required
                            value="<?php
                                echo htmlspecialchars(
                                    $edit_product["price"]
                                );
                            ?>"
                        >

                    </div>


                    <!-- QUANTITY -->

                    <div class="form-group">

                        <label>
                            Quantity *
                        </label>

                        <input
                            type="number"
                            name="quantity"
                            min="0"
                            required
                            value="<?php
                                echo htmlspecialchars(
                                    $edit_product[
                                        "quantity"
                                    ]
                                );
                            ?>"
                        >

                    </div>


                    <!-- STOCK -->

                    <div class="form-group">

                        <label>
                            Stock *
                        </label>

                        <input
                            type="number"
                            name="stock"
                            min="0"
                            required
                            value="<?php
                                echo htmlspecialchars(
                                    $edit_product[
                                        "stock"
                                    ]
                                );
                            ?>"
                        >

                    </div>


                    <!-- STATUS -->

                    <div class="form-group">

                        <label>
                            Status
                        </label>

                        <select name="status">

                            <option
                                value="1"
                                <?php
                                if (
                                    $edit_product[
                                        "status"
                                    ] == 1
                                ) {
                                    echo "selected";
                                }
                                ?>
                            >
                                Active
                            </option>


                            <option
                                value="0"
                                <?php
                                if (
                                    $edit_product[
                                        "status"
                                    ] == 0
                                ) {
                                    echo "selected";
                                }
                                ?>
                            >
                                Inactive
                            </option>

                        </select>

                    </div>


                    <!-- CURRENT IMAGE -->

                    <?php if (
                        !empty(
                            $edit_product["image"]
                        )
                    ): ?>

                        <div class="form-group">

                            <label>
                                Current Image
                            </label>

                            <img
                                src="../images/<?php
                                    echo htmlspecialchars(
                                        $edit_product[
                                            "image"
                                        ]
                                    );
                                ?>"
                                class="current-image"
                            >

                        </div>

                    <?php endif; ?>


                    <!-- NEW IMAGE -->

                    <div
                        class="form-group
                        <?php
                        if (
                            empty(
                                $edit_product["image"]
                            )
                        ) {
                            echo "full";
                        }
                        ?>"
                    >

                        <label>
                            Change Image
                        </label>

                        <input
                            type="file"
                            name="image"
                            accept=".jpg,.jpeg,.png,.webp"
                        >

                    </div>


                </div>

            </div>


            <div class="modal-footer">


                <a
                    href="products.php"
                    class="cancel-btn"
                    style="
                        text-decoration:none;
                        display:flex;
                        align-items:center;
                    "
                >
                    Cancel
                </a>


                <button
                    type="submit"
                    name="update_product"
                    class="save-btn"
                >
                    ✓ Save Changes
                </button>


            </div>


        </form>

    </div>

</div>

<?php endif; ?>


<script>

/* =========================================================
   ADD PRODUCT MODAL
========================================================= */

function openAddModal() {

    document
        .getElementById("addModal")
        .classList.add("show");
}


function closeAddModal() {

    document
        .getElementById("addModal")
        .classList.remove("show");
}


/* =========================================================
   CLOSE WHEN CLICKING OUTSIDE
========================================================= */

document
    .getElementById("addModal")
    .addEventListener(
        "click",
        function(event) {

            if (event.target === this) {
                closeAddModal();
            }

        }
    );


/* =========================================================
   ESCAPE KEY
========================================================= */

document.addEventListener(
    "keydown",
    function(event) {

        if (event.key === "Escape") {
            closeAddModal();
        }

    }
);

</script>


</body>

</html>