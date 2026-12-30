<?php
session_start();
require_once "../includes/db.php";

/* =========================
   SUPPLIER LOGIN PROTECTION
========================= */
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["user_role"]) ||
    $_SESSION["user_role"] !== "Supplier"
) {
    header("Location: ../login.php");
    exit();
}

$message = "";
$message_type = "";

/* =========================
   GET SUPPLIER ID
========================= */
$supplier_id = 0;

$stmt = $conn->prepare("
    SELECT supplier_id
    FROM supplier_mast
    WHERE email = ?
    LIMIT 1
");

$stmt->bind_param("s", $_SESSION["user_email"]);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $supplier = $result->fetch_assoc();
    $supplier_id = (int)$supplier["supplier_id"];
}

$stmt->close();

/* =========================
   SUPPLIER PROFILE CHECK
========================= */
if ($supplier_id == 0) {

    $message = "Supplier profile not found. Please make sure your supplier email matches supplier_mast.";
    $message_type = "error";
}


/* =========================
   UPDATE STOCK
========================= */
if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["update_stock"]) &&
    $supplier_id != 0
) {

    $product_id = isset($_POST["product_id"])
        ? (int)$_POST["product_id"]
        : 0;

    $new_stock = isset($_POST["stock"])
        ? (int)$_POST["stock"]
        : 0;


    /* Validate stock */
    if ($product_id <= 0) {

        $message = "Invalid product.";
        $message_type = "error";

    } elseif ($new_stock < 0) {

        $message = "Stock cannot be negative.";
        $message_type = "error";

    } else {

        /*
         * IMPORTANT:
         * Supplier can now update stock for ANY
         * active Plantora product.
         *
         * We no longer require an approved
         * stock_requests record.
         */

        $check = $conn->prepare("
            SELECT product_id
            FROM products
            WHERE product_id = ?
              AND status = 'Active'
            LIMIT 1
        ");

        $check->bind_param("i", $product_id);
        $check->execute();

        $check_result = $check->get_result();

        if ($check_result->num_rows === 1) {

            $check->close();

            $update = $conn->prepare("
                UPDATE products
                SET stock = ?
                WHERE product_id = ?
                AND status = 'Active'
            ");

            $update->bind_param(
                "ii",
                $new_stock,
                $product_id
            );

            if ($update->execute()) {

                $message = "Stock updated successfully.";
                $message_type = "success";

            } else {

                $message = "Unable to update stock.";
                $message_type = "error";
            }

            $update->close();

        } else {

            $check->close();

            $message = "Product not found or inactive.";
            $message_type = "error";
        }
    }
}


/* =========================
   SEARCH
========================= */
$search = trim($_GET["search"] ?? "");


/* =========================
   GET ALL ACTIVE PRODUCTS
========================= */

$sql = "
    SELECT
        product_id,
        product_name,
        category,
        price,
        stock,
        image,
        status
    FROM products
    WHERE status = 'Active'
";

if ($search !== "") {

    $sql .= "
        AND (
            product_name LIKE ?
            OR category LIKE ?
            OR description LIKE ?
        )
    ";
}

$sql .= "
    ORDER BY product_id DESC
";


$stmt = $conn->prepare($sql);


if ($search !== "") {

    $search_term = "%" . $search . "%";

    $stmt->bind_param(
        "sss",
        $search_term,
        $search_term,
        $search_term
    );
}


$stmt->execute();

$products_result = $stmt->get_result();


/* =========================
   STATISTICS
========================= */

$total_products = 0;
$total_stock = 0;
$out_of_stock = 0;

$products = [];


while ($product = $products_result->fetch_assoc()) {

    $products[] = $product;

    $total_products++;

    $total_stock += (int)$product["stock"];

    if ((int)$product["stock"] <= 0) {
        $out_of_stock++;
    }
}

$stmt->close();


$in_stock = $total_products - $out_of_stock;

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Stock Management | Plantora</title>

    <link
        rel="stylesheet"
        href="../CSS/style.css"
    >

    <style>

        body {
            background: #f5f8f5;
        }


        .stock-page {
            width: 94%;
            max-width: 1250px;
            margin: 35px auto;
        }


        .page-header {
            background: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }


        .page-header h1 {
            margin: 0 0 8px;
            color: #126b3c;
            font-size: 30px;
        }


        .page-header p {
            margin: 0;
            color: #666;
        }


        .stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 25px;
        }


        .stat-card {
            background: white;
            padding: 22px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.07);
        }


        .stat-card .icon {
            font-size: 28px;
            margin-bottom: 8px;
        }


        .stat-card h3 {
            margin: 0;
            font-size: 28px;
            color: #126b3c;
        }


        .stat-card p {
            margin: 5px 0 0;
            color: #777;
        }


        .success-message {
            background: #e8f7ed;
            color: #176b38;
            border: 1px solid #b9e5c7;
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
        }


        .error-message {
            background: #fdecec;
            color: #a12626;
            border: 1px solid #f1bcbc;
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
        }


        .toolbar {
            background: white;
            padding: 18px;
            border-radius: 15px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.07);
        }


        .search-form {
            display: flex;
            width: 100%;
            max-width: 450px;
        }


        .search-form input {
            flex: 1;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px 0 0 8px;
            outline: none;
            font-size: 14px;
        }


        .search-form button {
            border: none;
            padding: 0 20px;
            background: #126b3c;
            color: white;
            border-radius: 0 8px 8px 0;
            cursor: pointer;
        }


        .table-container {
            background: white;
            border-radius: 15px;
            overflow-x: auto;
            box-shadow: 0 4px 15px rgba(0,0,0,0.07);
        }


        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }


        th {
            background: #126b3c;
            color: white;
            padding: 15px;
            text-align: left;
            font-size: 14px;
        }


        td {
            padding: 15px;
            border-bottom: 1px solid #eee;
            vertical-align: middle;
        }


        tr:last-child td {
            border-bottom: none;
        }


        .product-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }


        .product-image {
            width: 55px;
            height: 55px;
            border-radius: 10px;
            object-fit: cover;
            border: 1px solid #eee;
        }


        .product-name {
            font-weight: 600;
            color: #333;
        }


        .category {
            color: #666;
            font-size: 14px;
        }


        .stock-number {
            font-size: 18px;
            font-weight: bold;
            color: #126b3c;
        }


        .out-stock {
            color: #c62828;
        }


        .stock-form {
            display: flex;
            align-items: center;
            gap: 8px;
        }


        .stock-input {
            width: 90px;
            padding: 9px 10px;
            border: 1px solid #ccc;
            border-radius: 7px;
            text-align: center;
            font-size: 14px;
        }


        .update-btn {
            padding: 9px 14px;
            border: none;
            background: #126b3c;
            color: white;
            border-radius: 7px;
            cursor: pointer;
            font-size: 13px;
        }


        .update-btn:hover {
            background: #0d542f;
        }


        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }


        .status-active {
            background: #e5f6eb;
            color: #176b38;
        }


        .status-out {
            background: #fde7e7;
            color: #b32626;
        }


        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #777;
        }


        .empty-state .empty-icon {
            font-size: 50px;
            margin-bottom: 15px;
        }


        /* Navbar dropdown */

        .top-header {
            position: relative !important;
            z-index: 10000 !important;
            overflow: visible !important;
        }


        .main-nav {
            position: relative !important;
            z-index: 10001 !important;
            overflow: visible !important;
        }


        .category-dropdown {
            position: relative !important;
            display: flex !important;
            align-items: center !important;
            z-index: 10002 !important;
        }


        .category-menu-link {
            display: inline-block !important;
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
            box-shadow: 0 8px 20px rgba(0,0,0,0.15) !important;
            z-index: 100000 !important;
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
            letter-spacing: 0 !important;
            line-height: 1.4 !important;
            white-space: nowrap !important;
            transform: none !important;
        }


        .category-dropdown-menu a:hover {
            background: #f1f7f2 !important;
            color: #126b3c !important;
            transform: none !important;
        }


        /* Plantora Header */

        .plantora-header {
            width: 100%;
            height: 75px;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            border-bottom: 1px solid #e5e5e5;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.06);
        }


        .plantora-header a {
            color: #126b3c;
            text-decoration: none;
            font-family: Georgia, "Times New Roman", serif;
            font-size: 32px;
            font-weight: bold;
            letter-spacing: 4px;
        }


        @media (max-width: 900px) {

            .stats {
                grid-template-columns: repeat(2, 1fr);
            }

        }


        @media (max-width: 600px) {

            .stats {
                grid-template-columns: 1fr;
            }


            .toolbar {
                flex-direction: column;
                align-items: stretch;
            }


            .search-form {
                max-width: none;
            }


            .stock-page {
                width: 95%;
            }

        }

    </style>

</head>


<body>


<div class="plantora-header">

    <a href="../index.php">
        🌿 PLANTORA
    </a>

</div>


<main class="stock-page">


    <!-- PAGE HEADER -->

    <div class="page-header">

        <h1>📦 Stock Management</h1>

        <p>
            Manage and update stock for all active Plantora products.
        </p>

    </div>


    <!-- MESSAGE -->

    <?php if ($message !== ""): ?>

        <?php if ($message_type === "success"): ?>

            <div class="success-message">
                ✅ <?php echo htmlspecialchars($message); ?>
            </div>

        <?php else: ?>

            <div class="error-message">
                ⚠️ <?php echo htmlspecialchars($message); ?>
            </div>

        <?php endif; ?>

    <?php endif; ?>


    <!-- STATISTICS -->

    <div class="stats">


        <div class="stat-card">

            <div class="icon">📦</div>

            <h3>
                <?php echo $total_products; ?>
            </h3>

            <p>
                Total Products
            </p>

        </div>


        <div class="stat-card">

            <div class="icon">📊</div>

            <h3>
                <?php echo $total_stock; ?>
            </h3>

            <p>
                Total Stock
            </p>

        </div>


        <div class="stat-card">

            <div class="icon">🟢</div>

            <h3>
                <?php echo $in_stock; ?>
            </h3>

            <p>
                In Stock
            </p>

        </div>


        <div class="stat-card">

            <div class="icon">🔴</div>

            <h3>
                <?php echo $out_of_stock; ?>
            </h3>

            <p>
                Out of Stock
            </p>

        </div>


    </div>


    <?php if ($supplier_id != 0): ?>


        <!-- SEARCH -->

        <div class="toolbar">

            <form
                method="GET"
                class="search-form"
            >

                <input
                    type="text"
                    name="search"
                    placeholder="Search product or category..."
                    value="<?php echo htmlspecialchars($search); ?>"
                >

                <button type="submit">
                    🔍
                </button>

            </form>

        </div>


        <!-- PRODUCT TABLE -->

        <div class="table-container">


            <?php if (count($products) > 0): ?>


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
                                Price
                            </th>

                            <th>
                                Current Stock
                            </th>

                            <th>
                                Update Stock
                            </th>

                            <th>
                                Status
                            </th>

                        </tr>

                    </thead>


                    <tbody>


                    <?php foreach ($products as $product): ?>


                        <tr>


                            <!-- PRODUCT -->

                            <td>

                                <div class="product-info">


                                    <?php if (!empty($product["image"])): ?>

                                        <img
                                            src="../images/<?php echo htmlspecialchars($product["image"]); ?>"
                                            class="product-image"
                                            alt="<?php echo htmlspecialchars($product["product_name"]); ?>"
                                        >

                                    <?php else: ?>

                                        <div
                                            class="product-image"
                                            style="display:flex;align-items:center;justify-content:center;background:#f1f1f1;"
                                        >
                                            🌱
                                        </div>

                                    <?php endif; ?>


                                    <div>

                                        <div class="product-name">

                                            <?php
                                            echo htmlspecialchars(
                                                $product["product_name"]
                                            );
                                            ?>

                                        </div>

                                    </div>


                                </div>

                            </td>


                            <!-- CATEGORY -->

                            <td>

                                <span class="category">

                                    <?php
                                    echo htmlspecialchars(
                                        $product["category"]
                                    );
                                    ?>

                                </span>

                            </td>


                            <!-- PRICE -->

                            <td>

                                ₹<?php
                                echo number_format(
                                    (float)$product["price"],
                                    2
                                );
                                ?>

                            </td>


                            <!-- CURRENT STOCK -->

                            <td>

                                <span
                                    class="stock-number <?php
                                    echo (
                                        (int)$product["stock"] <= 0
                                    )
                                        ? 'out-stock'
                                        : '';
                                    ?>"
                                >

                                    <?php
                                    echo (int)$product["stock"];
                                    ?>

                                </span>

                            </td>


                            <!-- UPDATE STOCK -->

                            <td>

                                <form
                                    method="POST"
                                    class="stock-form"
                                >

                                    <input
                                        type="hidden"
                                        name="product_id"
                                        value="<?php
                                        echo (int)$product["product_id"];
                                        ?>"
                                    >


                                    <input
                                        type="number"
                                        name="stock"
                                        class="stock-input"
                                        min="0"
                                        value="<?php
                                        echo (int)$product["stock"];
                                        ?>"
                                        required
                                    >


                                    <button
                                        type="submit"
                                        name="update_stock"
                                        class="update-btn"
                                    >
                                        Update
                                    </button>

                                </form>

                            </td>


                            <!-- STATUS -->

                            <td>

                                <?php if ((int)$product["stock"] > 0): ?>

                                    <span
                                        class="status-badge status-active"
                                    >
                                        In Stock
                                    </span>

                                <?php else: ?>

                                    <span
                                        class="status-badge status-out"
                                    >
                                        Out of Stock
                                    </span>

                                <?php endif; ?>

                            </td>


                        </tr>


                    <?php endforeach; ?>


                    </tbody>

                </table>


            <?php else: ?>


                <div class="empty-state">

                    <div class="empty-icon">
                        📦
                    </div>

                    <h3>
                        No Products Found
                    </h3>

                    <p>

                        <?php if ($search !== ""): ?>

                            No active Plantora products match
                            your search.

                        <?php else: ?>

                            There are currently no active
                            Plantora products.

                        <?php endif; ?>

                    </p>

                </div>


            <?php endif; ?>


        </div>


    <?php endif; ?>


</main>


</body>

</html>