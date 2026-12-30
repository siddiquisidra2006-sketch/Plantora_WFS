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
   SEARCH
========================= */
$search = isset($_GET["search"]) ? trim($_GET["search"]) : "";

/* =========================
   DELETE SUPPLIER
========================= */
if (isset($_GET["delete"])) {

    $supplier_id = intval($_GET["delete"]);

    if ($supplier_id > 0) {

        $stmt = $conn->prepare(
            "DELETE FROM supplier_mast WHERE supplier_id = ?"
        );

        $stmt->bind_param("i", $supplier_id);

        if ($stmt->execute()) {
            $stmt->close();

            header("Location: suppliers.php?deleted=1");
            exit();
        }

        $stmt->close();
    }
}

/* =========================
   GET SUPPLIERS
========================= */

if ($search !== "") {

    $stmt = $conn->prepare("
        SELECT
            supplier_id,
            supplier_name,
            address,
            mobile,
            email
        FROM supplier_mast
        WHERE
            supplier_name LIKE ?
            OR address LIKE ?
            OR mobile LIKE ?
            OR email LIKE ?
        ORDER BY supplier_id DESC
    ");

    $searchTerm = "%" . $search . "%";

    $stmt->bind_param(
        "ssss",
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm
    );

    $stmt->execute();

    $suppliers = $stmt->get_result();

} else {

    $suppliers = $conn->query("
        SELECT
            supplier_id,
            supplier_name,
            address,
            mobile,
            email
        FROM supplier_mast
        ORDER BY supplier_id DESC
    ");
}

/* =========================
   TOTAL SUPPLIERS
========================= */

$totalSuppliers = 0;

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM supplier_mast
");

if ($result) {

    $row = $result->fetch_assoc();

    $totalSuppliers = $row["total"];
}

/* =========================
   DISPLAYED SUPPLIERS
========================= */

$displayedSuppliers = $suppliers ? $suppliers->num_rows : 0;

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Suppliers | Plantora Admin</title>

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
           MAIN CONTENT
        ========================= */

        .main {
            margin-left: 358px;
            padding: 55px;
            min-height: 100vh;
        }

        .top-section {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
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
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
            margin-bottom: 35px;
        }

        .stat-card {
            background: white;
            border-radius: 18px;
            padding: 27px;
            display: flex;
            align-items: center;
            gap: 20px;
            box-shadow: 0 5px 18px rgba(0,0,0,0.05);
        }

        .stat-icon {
            width: 65px;
            height: 65px;
            border-radius: 15px;
            background: #edf7f1;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
        }

        .stat-label {
            color: #777;
            font-size: 17px;
            margin-bottom: 5px;
        }

        .stat-number {
            font-size: 32px;
            font-weight: bold;
            color: #155d3d;
        }

        /* =========================
           SEARCH BOX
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
           SUPPLIER TABLE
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
            min-width: 950px;
        }

        th {
            background: #edf6f1;
            color: #296548;
            padding: 19px 18px;
            text-align: left;
            font-size: 15px;
            text-transform: uppercase;
        }

        td {
            padding: 20px 18px;
            border-bottom: 1px solid #edf0ee;
            color: #35463e;
            font-size: 16px;
        }

        tr:hover td {
            background: #fafcfb;
        }

        .supplier-id {
            font-weight: bold;
            color: #176b43;
        }

        .supplier-name {
            font-weight: bold;
            color: #183d2d;
        }

        .email {
            color: #53665c;
        }

        .address {
            max-width: 260px;
            line-height: 1.4;
        }

        /* =========================
           DELETE BUTTON
        ========================= */

        .action-btn {
            border: none;
            padding: 9px 14px;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
        }

        .delete-btn {
            background: #ffe9e9;
            color: #c73737;
        }

        .delete-btn:hover {
            background: #ffd5d5;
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

        @media (max-width: 1000px) {

            .sidebar {
                width: 230px;
            }

            .main {
                margin-left: 230px;
                padding: 30px;
            }

            .stats {
                grid-template-columns: 1fr;
            }

            .logo {
                font-size: 28px;
            }

            .menu a {
                font-size: 17px;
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

        <a href="suppliers.php" class="active">
            <span class="menu-icon">🚚</span>
            <span>Suppliers</span>
        </a>

        <a href="orders.php">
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
     MAIN CONTENT
========================= -->

<div class="main">

    <div class="top-section">

        <div>

            <div class="page-title">
                Suppliers
            </div>

            <div class="subtitle">
                Manage your Plantora suppliers
            </div>

        </div>

    </div>


    <!-- =========================
         DELETE MESSAGE
    ========================= -->

    <?php if (isset($_GET["deleted"])): ?>

        <div class="alert">
            ✓ Supplier deleted successfully.
        </div>

    <?php endif; ?>


    <!-- =========================
         STATISTICS
    ========================= -->

    <div class="stats">

        <div class="stat-card">

            <div class="stat-icon">
                🚚
            </div>

            <div>

                <div class="stat-label">
                    Total Suppliers
                </div>

                <div class="stat-number">
                    <?= $totalSuppliers ?>
                </div>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon">
                🔍
            </div>

            <div>

                <div class="stat-label">
                    Search Results
                </div>

                <div class="stat-number">
                    <?= $displayedSuppliers ?>
                </div>

            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon">
                🌱
            </div>

            <div>

                <div class="stat-label">
                    Plantora Suppliers
                </div>

                <div class="stat-number">
                    <?= $totalSuppliers ?>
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
                placeholder="Search supplier name, email, mobile or address..."
                value="<?= htmlspecialchars($search) ?>"
            >

            <button type="submit" class="search-btn">
                🔍 Search
            </button>

            <?php if ($search !== ""): ?>

                <a href="suppliers.php" class="clear-btn">
                    Clear
                </a>

            <?php endif; ?>

        </form>

    </div>


    <!-- =========================
         SUPPLIER TABLE
    ========================= -->

    <div class="table-card">

        <div class="table-header">

            <div class="table-title">
                Supplier List
            </div>

            <div class="count">
                <?= $displayedSuppliers ?> supplier(s) displayed
            </div>

        </div>


        <div class="table-wrapper">

            <?php if ($suppliers && $suppliers->num_rows > 0): ?>

                <table>

                    <thead>

                        <tr>

                            <th>ID</th>

                            <th>Supplier</th>

                            <th>Email</th>

                            <th>Mobile</th>

                            <th>Address</th>

                            <th>Action</th>

                        </tr>

                    </thead>

                    <tbody>

                    <?php while ($supplier = $suppliers->fetch_assoc()): ?>

                        <tr>

                            <td>

                                <span class="supplier-id">
                                    #<?= htmlspecialchars($supplier["supplier_id"]) ?>
                                </span>

                            </td>


                            <td>

                                <span class="supplier-name">
                                    <?= htmlspecialchars($supplier["supplier_name"]) ?>
                                </span>

                            </td>


                            <td>

                                <span class="email">
                                    <?= htmlspecialchars($supplier["email"]) ?>
                                </span>

                            </td>


                            <td>

                                <?= htmlspecialchars($supplier["mobile"]) ?>

                            </td>


                            <td>

                                <div class="address">
                                    <?= htmlspecialchars($supplier["address"]) ?>
                                </div>

                            </td>


                            <td>

                                <a
                                    href="suppliers.php?delete=<?= intval($supplier["supplier_id"]) ?>"
                                    class="action-btn delete-btn"
                                    onclick="return confirm('Are you sure you want to delete this supplier?');"
                                >
                                    🗑 Delete
                                </a>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                    </tbody>

                </table>

            <?php else: ?>

                <div class="empty">

                    <div class="empty-icon">
                        🚚
                    </div>

                    <h3>
                        No Suppliers Found
                    </h3>

                    <p>

                        <?php if ($search !== ""): ?>

                            No supplier matches your search.

                        <?php else: ?>

                            There are currently no suppliers registered.

                        <?php endif; ?>

                    </p>

                </div>

            <?php endif; ?>

        </div>

    </div>

</div>

</body>

</html>