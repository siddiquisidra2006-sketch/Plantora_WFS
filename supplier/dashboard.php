<?php

session_start();

include("../includes/db.php");

/* =========================================================
   SUPPLIER AUTHENTICATION
========================================================= */

if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["user_role"]) ||
    $_SESSION["user_role"] !== "Supplier"
) {
    header("Location: ../login.php");
    exit();
}


/* =========================================================
   GET LOGGED-IN SUPPLIER DETAILS
========================================================= */

$user_email = $_SESSION["user_email"] ?? "";

$supplier_id = 0;
$supplier_name = "";
$supplier_mobile = "";
$supplier_address = "";

$stmt = $conn->prepare("
    SELECT supplier_id, supplier_name, mobile, address
    FROM supplier_mast
    WHERE email = ?
    LIMIT 1
");

$stmt->bind_param("s", $user_email);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 1) {

    $supplier = $result->fetch_assoc();

    $supplier_id = (int)$supplier["supplier_id"];
    $supplier_name = $supplier["supplier_name"];
    $supplier_mobile = $supplier["mobile"];
    $supplier_address = $supplier["address"];
}

$stmt->close();


/* =========================================================
   CHECK SUPPLIER
========================================================= */

if ($supplier_id == 0) {
    die("Supplier account not found.");
}


/* =========================================================
   DASHBOARD STATISTICS
========================================================= */


/* =========================================================
   1. TOTAL PRODUCTS
   ---------------------------------------------------------
   Show ALL ACTIVE PRODUCTS from products table.
   No stock request or approval restriction.
========================================================= */

$total_products = 0;

$result = $conn->query("
    SELECT COUNT(*) AS total_products
    FROM products
    WHERE status = 'Active'
");

if ($result) {

    $row = $result->fetch_assoc();

    $total_products = (int)($row["total_products"] ?? 0);
}


/* =========================================================
   2. TOTAL STOCK
   ---------------------------------------------------------
   Add stock of ALL ACTIVE PRODUCTS.
========================================================= */

$total_stock = 0;

$result = $conn->query("
    SELECT COALESCE(SUM(stock), 0) AS total_stock
    FROM products
    WHERE status = 'Active'
");

if ($result) {

    $row = $result->fetch_assoc();

    $total_stock = (int)($row["total_stock"] ?? 0);
}


/* =========================================================
   3. PENDING STOCK REQUESTS
   ---------------------------------------------------------
   Only requests belonging to this supplier.
========================================================= */

$pending_requests = 0;

$stmt = $conn->prepare("
    SELECT COUNT(*) AS pending_requests
    FROM stock_requests
    WHERE supplier_id = ?
    AND status = 'Pending'
");

$stmt->bind_param("i", $supplier_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result) {

    $row = $result->fetch_assoc();

    $pending_requests = (int)($row["pending_requests"] ?? 0);
}

$stmt->close();


/* =========================================================
   4. OUT OF STOCK
   ---------------------------------------------------------
   Count ALL ACTIVE PRODUCTS having stock = 0.
========================================================= */

$out_of_stock = 0;

$result = $conn->query("
    SELECT COUNT(*) AS out_of_stock
    FROM products
    WHERE status = 'Active'
    AND stock = 0
");

if ($result) {

    $row = $result->fetch_assoc();

    $out_of_stock = (int)($row["out_of_stock"] ?? 0);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Supplier Dashboard | Plantora</title>


    <style>

        /* =====================================================
           GENERAL
        ===================================================== */

        * {
            box-sizing: border-box;
        }

        body {

            margin: 0;
            padding: 0;

            background: #f7faf8;

            font-family: Arial, Helvetica, sans-serif;

            color: #333;
        }


        /* =====================================================
           PLANTORA HEADER
        ===================================================== */

        .plantora-header {

            width: 100%;

            height: 75px;

            background: #ffffff;

            display: flex;

            align-items: center;

            justify-content: center;

            border-bottom: 1px solid #e5e5e5;

            box-shadow: 0 2px 10px rgba(0,0,0,0.06);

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


        /* =====================================================
           PROFILE DROPDOWN
        ===================================================== */

        .profile-dropdown {

            position: absolute;

            right: 30px;

            top: 50%;

            transform: translateY(-50%);
        }


        .profile-btn {

            background: #f5f9f6;

            color: #126b3c;

            border: 1px solid #dce9e1;

            border-radius: 22px;

            padding: 10px 17px;

            font-size: 14px;

            font-weight: 600;

            cursor: pointer;

            transition: 0.3s ease;
        }


        .profile-btn:hover {

            background: #126b3c;

            color: #ffffff;
        }


        /* =====================================================
           PROFILE MENU
        ===================================================== */

        .profile-menu {

            display: none;

            position: absolute;

            right: 0;

            top: 52px;

            width: 280px;

            background: #ffffff;

            border-radius: 12px;

            box-shadow: 0 10px 30px rgba(0,0,0,0.15);

            border: 1px solid #e5ebe7;

            overflow: hidden;
        }


        .profile-dropdown:hover .profile-menu {

            display: block;
        }


        /* =====================================================
           SUPPLIER DETAILS
        ===================================================== */

        .supplier-details {

            padding: 18px;
        }


        .details-title {

            color: #126b3c;

            font-family: Georgia, "Times New Roman", serif;

            font-size: 18px;

            font-weight: bold;

            margin-bottom: 15px;

            padding-bottom: 10px;

            border-bottom: 1px solid #eeeeee;
        }


        .detail-item {

            display: flex;

            align-items: flex-start;

            gap: 10px;

            padding: 8px 0;

            color: #555;

            font-size: 13px;

            line-height: 1.4;
        }


        .detail-item span:first-child {

            width: 20px;

            flex-shrink: 0;
        }


        /* =====================================================
           LOGOUT
        ===================================================== */

        .logout-link {

            display: block;

            padding: 13px 18px;

            border-top: 1px solid #eeeeee;

            color: #c62828;

            text-decoration: none;

            font-size: 14px;

            font-weight: 600;

            transition: 0.3s ease;
        }


        .logout-link:hover {

            background: #fff3f3;

            color: #b71c1c;
        }


        /* =====================================================
           MAIN CONTENT
        ===================================================== */

        .dashboard-container {

            width: 92%;

            max-width: 1200px;

            margin: auto;

            padding: 35px 0 50px;
        }


        /* =====================================================
           WELCOME
        ===================================================== */

        .welcome-section {

            text-align: center;

            margin-bottom: 35px;
        }


        .welcome-section h1 {

            text-align: center;

            color: #126b3c;

            font-family: Georgia, "Times New Roman", serif;

            font-size: 34px;

            font-weight: 700;

            letter-spacing: 1px;

            margin: 15px 0 8px;

            line-height: 1.3;
        }


        .welcome-section h1::after {

            content: "";

            display: block;

            width: 70px;

            height: 3px;

            background: #126b3c;

            border-radius: 10px;

            margin: 12px auto 0;
        }


        .welcome-section p {

            text-align: center;

            color: #777;

            font-family: Arial, sans-serif;

            font-size: 15px;

            line-height: 1.7;

            letter-spacing: 0.3px;

            margin: 12px auto 0;

            max-width: 650px;
        }


        /* =====================================================
           STATISTICS
        ===================================================== */

        .stats-grid {

            display: grid;

            grid-template-columns: repeat(4, 1fr);

            gap: 20px;

            margin-bottom: 35px;
        }


        .stat-card {

            background: #ffffff;

            border: 1px solid #e5ebe7;

            border-radius: 12px;

            padding: 22px;

            text-align: center;

            box-shadow: 0 4px 15px rgba(0,0,0,0.05);

            transition: 0.3s ease;
        }


        .stat-card:hover {

            transform: translateY(-4px);

            box-shadow: 0 8px 22px rgba(0,0,0,0.09);
        }


        .stat-icon {

            font-size: 28px;

            margin-bottom: 8px;
        }


        .stat-number {

            color: #126b3c;

            font-size: 28px;

            font-weight: bold;
        }


        .stat-title {

            color: #777;

            font-size: 13px;

            margin-top: 5px;
        }


        /* =====================================================
           DASHBOARD CARDS
        ===================================================== */

        .section-title {

            text-align: center;

            color: #333;

            font-family: Georgia, "Times New Roman", serif;

            font-size: 25px;

            margin: 10px 0 22px;
        }


        .dashboard-grid {

            display: grid;

            grid-template-columns: repeat(4, 1fr);

            gap: 22px;
        }


        .dashboard-card {

            background: #ffffff;

            border: 1px solid #e5ebe7;

            border-radius: 14px;

            padding: 28px 20px;

            text-align: center;

            text-decoration: none;

            color: #333;

            box-shadow: 0 5px 18px rgba(0,0,0,0.05);

            transition: 0.3s ease;
        }


        .dashboard-card:hover {

            transform: translateY(-6px);

            box-shadow: 0 10px 25px rgba(0,0,0,0.10);

            border-color: #cfe2d6;
        }


        .card-icon {

            font-size: 40px;

            margin-bottom: 15px;
        }


        .dashboard-card h3 {

            color: #126b3c;

            font-family: Georgia, "Times New Roman", serif;

            font-size: 20px;

            margin: 0 0 8px;
        }


        .dashboard-card p {

            color: #777;

            font-size: 13px;

            line-height: 1.5;

            margin: 0;
        }


        /* =====================================================
           RESPONSIVE
        ===================================================== */

        @media (max-width: 1000px) {

            .stats-grid {

                grid-template-columns: repeat(2, 1fr);
            }

            .dashboard-grid {

                grid-template-columns: repeat(2, 1fr);
            }
        }


        @media (max-width: 650px) {

            .plantora-logo {

                font-size: 26px;
            }


            .profile-dropdown {

                right: 15px;
            }


            .profile-btn {

                padding: 8px 12px;

                font-size: 12px;
            }


            .profile-menu {

                width: 250px;
            }


            .dashboard-container {

                width: 94%;
            }


            .stats-grid {

                grid-template-columns: 1fr;
            }


            .dashboard-grid {

                grid-template-columns: 1fr;
            }


            .welcome-section h1 {

                font-size: 28px;
            }
        }

    </style>

</head>


<body>


<!-- =========================================================
     PLANTORA HEADER
========================================================= -->

<div class="plantora-header">

    <a href="../index.php" class="plantora-logo">
        🌿 PLANTORA
    </a>


    <!-- =====================================================
         PROFILE
    ====================================================== -->

    <div class="profile-dropdown">

        <button class="profile-btn">
            👤 Profile ▾
        </button>


        <div class="profile-menu">


            <div class="supplier-details">

                <div class="details-title">
                    Supplier Details
                </div>


                <div class="detail-item">

                    <span>👤</span>

                    <span>
                        <?= htmlspecialchars($supplier_name) ?>
                    </span>

                </div>


                <div class="detail-item">

                    <span>📧</span>

                    <span>
                        <?= htmlspecialchars($user_email) ?>
                    </span>

                </div>


                <div class="detail-item">

                    <span>📱</span>

                    <span>
                        <?= htmlspecialchars($supplier_mobile) ?>
                    </span>

                </div>


                <div class="detail-item">

                    <span>📍</span>

                    <span>
                        <?= htmlspecialchars($supplier_address) ?>
                    </span>

                </div>

            </div>


            <a href="../logout.php" class="logout-link">
                🚪 Logout
            </a>

        </div>

    </div>

</div>



<!-- =========================================================
     MAIN DASHBOARD
========================================================= -->

<div class="dashboard-container">


    <!-- =====================================================
         WELCOME
    ====================================================== -->

    <div class="welcome-section">

        <h1>
            Welcome back, <?= htmlspecialchars($supplier_name) ?> 🌿
        </h1>

        <p>
            Manage all Plantora products, stock requests,
            inventory, reports, and your supplier account from one place.
        </p>

    </div>



    <!-- =====================================================
         STATISTICS
    ====================================================== -->

    <div class="stats-grid">


        <!-- TOTAL PRODUCTS -->

        <div class="stat-card">

            <div class="stat-icon">
                🌱
            </div>

            <div class="stat-number">
                <?= $total_products ?>
            </div>

            <div class="stat-title">
                Total Products
            </div>

        </div>



        <!-- TOTAL STOCK -->

        <div class="stat-card">

            <div class="stat-icon">
                📦
            </div>

            <div class="stat-number">
                <?= $total_stock ?>
            </div>

            <div class="stat-title">
                Total Stock
            </div>

        </div>



        <!-- PENDING REQUESTS -->

        <div class="stat-card">

            <div class="stat-icon">
                📋
            </div>

            <div class="stat-number">
                <?= $pending_requests ?>
            </div>

            <div class="stat-title">
                Pending Requests
            </div>

        </div>



        <!-- OUT OF STOCK -->

        <div class="stat-card">

            <div class="stat-icon">
                ⚠️
            </div>

            <div class="stat-number">
                <?= $out_of_stock ?>
            </div>

            <div class="stat-title">
                Out of Stock
            </div>

        </div>


    </div>



    <!-- =====================================================
         SUPPLIER SERVICES
    ====================================================== -->

    <h2 class="section-title">
        Supplier Services
    </h2>


    <div class="dashboard-grid">


        <!-- =================================================
             STOCK MANAGEMENT
        ================================================== -->

        <a href="stock_management.php" class="dashboard-card">

            <div class="card-icon">
                📦
            </div>

            <h3>
                Stock Management
            </h3>

            <p>
                View and manage stock for all Plantora products.
            </p>

        </a>



        <!-- =================================================
             STOCK REQUESTS
        ================================================== -->

        <a href="supplier_requests.php" class="dashboard-card">

            <div class="card-icon">
                📋
            </div>

            <h3>
                Stock Requests
            </h3>

            <p>
                View and respond to stock requests from Plantora.
            </p>

        </a>



        <!-- =================================================
             REPORTS
        ================================================== -->

        <a href="reports.php" class="dashboard-card">

            <div class="card-icon">
                📊
            </div>

            <h3>
                Reports
            </h3>

            <p>
                View stock and supplier performance reports.
            </p>

        </a>



        <!-- =================================================
             PROFILE
        ================================================== -->

        <a href="profile.php" class="dashboard-card">

            <div class="card-icon">
                👤
            </div>

            <h3>
                My Profile
            </h3>

            <p>
                Manage your supplier account and password.
            </p>

        </a>


    </div>

</div>


</body>

</html>