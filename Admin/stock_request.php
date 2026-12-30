<?php
session_start();
require_once "../includes/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] !== "Admin") {
    header("Location: ../login.php");
    exit();
}

$message = "";
$message_type = "";

/* =========================================================
   CREATE STOCK REQUEST
========================================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["create_request"])) {

    $supplier_id = intval($_POST["supplier_id"] ?? 0);
    $product_id = intval($_POST["product_id"] ?? 0);
    $requested_quantity = intval($_POST["requested_quantity"] ?? 0);
    $request_message = trim($_POST["message"] ?? "");

    if ($supplier_id <= 0 || $product_id <= 0 || $requested_quantity <= 0) {

        $message = "Please select a supplier, product and enter a valid quantity.";
        $message_type = "error";

    } else {

        /* Check supplier */
        $supplier_check = $conn->prepare("
            SELECT supplier_id
            FROM supplier_mast
            WHERE supplier_id = ?
            LIMIT 1
        ");

        $supplier_check->bind_param("i", $supplier_id);
        $supplier_check->execute();
        $supplier_result = $supplier_check->get_result();

        /* Check product */
        $product_check = $conn->prepare("
            SELECT product_id
            FROM products
            WHERE product_id = ?
            LIMIT 1
        ");

        $product_check->bind_param("i", $product_id);
        $product_check->execute();
        $product_result = $product_check->get_result();

        if ($supplier_result->num_rows === 0) {

            $message = "Selected supplier does not exist.";
            $message_type = "error";

        } elseif ($product_result->num_rows === 0) {

            $message = "Selected product does not exist.";
            $message_type = "error";

        } else {

            /* INSERT REQUEST */

            $stmt = $conn->prepare("
                INSERT INTO stock_requests
                (
                    supplier_id,
                    product_id,
                    requested_quantity,
                    message,
                    status
                )
                VALUES
                (?, ?, ?, ?, 'Pending')
            ");

            if (!$stmt) {

                $message = "Database error: " . $conn->error;
                $message_type = "error";

            } else {

                $stmt->bind_param(
                    "iiis",
                    $supplier_id,
                    $product_id,
                    $requested_quantity,
                    $request_message
                );

                if ($stmt->execute()) {

                    $message = "Stock request sent successfully.";
                    $message_type = "success";

                } else {

                    $message = "Unable to create stock request: " . $stmt->error;
                    $message_type = "error";
                }

                $stmt->close();
            }
        }

        $supplier_check->close();
        $product_check->close();
    }
}


/* =========================================================
   UPDATE REQUEST STATUS
   Admin can cancel a request if required.
========================================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_status"])) {

    $request_id = intval($_POST["request_id"] ?? 0);
    $new_status = $_POST["status"] ?? "";

    $allowed_statuses = [
        "Pending",
        "Approved",
        "Rejected"
    ];

    if ($request_id > 0 && in_array($new_status, $allowed_statuses, true)) {

        $stmt = $conn->prepare("
            UPDATE stock_requests
            SET
                status = ?,
                response_date = CURRENT_TIMESTAMP
            WHERE request_id = ?
        ");

        $stmt->bind_param(
            "si",
            $new_status,
            $request_id
        );

        if ($stmt->execute()) {

            $message = "Request status updated successfully.";
            $message_type = "success";

        } else {

            $message = "Unable to update request.";
            $message_type = "error";
        }

        $stmt->close();
    }
}


/* =========================================================
   LOAD SUPPLIERS
========================================================= */

$suppliers = [];

$result = $conn->query("
    SELECT
        supplier_id,
        supplier_name,
        email
    FROM supplier_mast
    ORDER BY supplier_name ASC
");

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $suppliers[] = $row;
    }
}


/* =========================================================
   LOAD PRODUCTS
========================================================= */

$products = [];

$result = $conn->query("
    SELECT
        product_id,
        product_name,
        category,
        stock
    FROM products
    WHERE status = 'Active'
    ORDER BY product_name ASC
");

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}


/* =========================================================
   SEARCH
========================================================= */

$search = trim($_GET["search"] ?? "");


/* =========================================================
   LOAD STOCK REQUESTS
========================================================= */

$requests = [];

if ($search !== "") {

    $searchTerm = "%" . $search . "%";

    $stmt = $conn->prepare("
        SELECT
            sr.request_id,
            sr.supplier_id,
            sr.product_id,
            sr.requested_quantity,
            sr.message,
            sr.status,
            sr.request_date,
            sr.response_date,

            sm.supplier_name,
            sm.email AS supplier_email,

            p.product_name,
            p.category,
            p.stock,
            p.image

        FROM stock_requests sr

        LEFT JOIN supplier_mast sm
            ON sr.supplier_id = sm.supplier_id

        LEFT JOIN products p
            ON sr.product_id = p.product_id

        WHERE
            sm.supplier_name LIKE ?
            OR sm.email LIKE ?
            OR p.product_name LIKE ?
            OR sr.status LIKE ?

        ORDER BY sr.request_id DESC
    ");

    $stmt->bind_param(
        "ssss",
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm
    );

    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $requests[] = $row;
    }

    $stmt->close();

} else {

    $result = $conn->query("
        SELECT
            sr.request_id,
            sr.supplier_id,
            sr.product_id,
            sr.requested_quantity,
            sr.message,
            sr.status,
            sr.request_date,
            sr.response_date,

            sm.supplier_name,
            sm.email AS supplier_email,

            p.product_name,
            p.category,
            p.stock,
            p.image

        FROM stock_requests sr

        LEFT JOIN supplier_mast sm
            ON sr.supplier_id = sm.supplier_id

        LEFT JOIN products p
            ON sr.product_id = p.product_id

        ORDER BY sr.request_id DESC
    ");

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $requests[] = $row;
        }
    }
}


/* =========================================================
   STATISTICS
========================================================= */

$total_requests = 0;
$pending_requests = 0;
$approved_requests = 0;
$rejected_requests = 0;

$result = $conn->query("
    SELECT
        COUNT(*) AS total_requests,
        SUM(status = 'Pending') AS pending_requests,
        SUM(status = 'Approved') AS approved_requests,
        SUM(status = 'Rejected') AS rejected_requests
    FROM stock_requests
");

if ($result) {

    $stats = $result->fetch_assoc();

    $total_requests = (int)($stats["total_requests"] ?? 0);
    $pending_requests = (int)($stats["pending_requests"] ?? 0);
    $approved_requests = (int)($stats["approved_requests"] ?? 0);
    $rejected_requests = (int)($stats["rejected_requests"] ?? 0);
}

?>
<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Stock Requests | Plantora Admin</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, Helvetica, sans-serif;
    background: #f5f8f6;
    color: #222;
}

.header {
    height: 72px;
    background: #ffffff;
    border-bottom: 1px solid #e5e5e5;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 40px;
}

.logo {
    color: #126b3c;
    font-size: 26px;
    font-weight: 700;
}

.back-btn {
    text-decoration: none;
    color: #126b3c;
    font-weight: 600;
}

.container {
    width: 92%;
    max-width: 1300px;
    margin: 30px auto;
}

.page-title {
    margin-bottom: 25px;
}

.page-title h1 {
    margin: 0;
    color: #126b3c;
    font-size: 30px;
}

.page-title p {
    color: #666;
    margin-top: 8px;
}


/* MESSAGE */

.message {
    padding: 14px 18px;
    border-radius: 8px;
    margin-bottom: 22px;
    font-weight: 600;
}

.success {
    background: #e7f7ed;
    color: #176b3b;
    border: 1px solid #bde5cb;
}

.error {
    background: #fdeaea;
    color: #a12626;
    border: 1px solid #f1bcbc;
}


/* STATS */

.stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 28px;
}

.stat-card {
    background: #ffffff;
    border-radius: 12px;
    padding: 22px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.06);
}

.stat-card h3 {
    margin: 0 0 8px;
    font-size: 15px;
    color: #666;
}

.stat-card strong {
    font-size: 28px;
    color: #126b3c;
}


/* FORM */

.form-card {
    background: #ffffff;
    border-radius: 14px;
    padding: 25px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.06);
    margin-bottom: 30px;
}

.form-card h2 {
    margin-top: 0;
    color: #126b3c;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
}

.form-group {
    display: flex;
    flex-direction: column;
}

.form-group.full {
    grid-column: 1 / -1;
}

.form-group label {
    margin-bottom: 7px;
    font-weight: 600;
}

.form-group input,
.form-group select,
.form-group textarea {
    padding: 12px;
    border: 1px solid #d8d8d8;
    border-radius: 7px;
    font-size: 14px;
    outline: none;
}

.form-group textarea {
    resize: vertical;
    min-height: 90px;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    border-color: #126b3c;
}

.submit-btn {
    margin-top: 20px;
    padding: 12px 24px;
    border: none;
    border-radius: 7px;
    background: #126b3c;
    color: white;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
}

.submit-btn:hover {
    background: #0d562f;
}


/* SEARCH */

.search-box {
    background: #ffffff;
    padding: 18px;
    border-radius: 12px;
    margin-bottom: 20px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.05);
}

.search-form {
    display: flex;
    gap: 10px;
}

.search-form input {
    flex: 1;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 7px;
}

.search-form button,
.reset-btn {
    padding: 12px 20px;
    border-radius: 7px;
    border: none;
    cursor: pointer;
    text-decoration: none;
    font-weight: 600;
}

.search-form button {
    background: #126b3c;
    color: white;
}

.reset-btn {
    background: #eeeeee;
    color: #333;
}


/* REQUEST LIST */

.requests-title {
    color: #126b3c;
    margin-bottom: 18px;
}

.request-card {
    background: white;
    border-radius: 14px;
    padding: 22px;
    margin-bottom: 18px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.06);
}

.request-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    margin-bottom: 15px;
}

.request-id {
    font-weight: 700;
    color: #126b3c;
}

.status {
    padding: 7px 13px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 700;
}

.status.Pending {
    background: #fff4d6;
    color: #946200;
}

.status.Approved {
    background: #e5f7eb;
    color: #176b3b;
}

.status.Rejected {
    background: #fde8e8;
    color: #a12626;
}

.request-content {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px 30px;
}

.request-content p {
    margin: 5px 0;
}

.request-content strong {
    color: #333;
}

.admin-message {
    margin-top: 16px;
    background: #f6f8f7;
    padding: 13px;
    border-radius: 8px;
}

.status-form {
    margin-top: 18px;
    display: flex;
    gap: 10px;
}

.status-form button {
    padding: 9px 16px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 600;
}

.approve-btn {
    background: #126b3c;
    color: white;
}

.reject-btn {
    background: #d9534f;
    color: white;
}

.empty {
    background: white;
    padding: 45px;
    text-align: center;
    border-radius: 14px;
    color: #777;
}


/* RESPONSIVE */

@media(max-width: 800px) {

    .stats {
        grid-template-columns: repeat(2, 1fr);
    }

    .form-grid,
    .request-content {
        grid-template-columns: 1fr;
    }

    .header {
        padding: 0 20px;
    }
}

@media(max-width: 500px) {

    .stats {
        grid-template-columns: 1fr;
    }

    .search-form {
        flex-direction: column;
    }
}

</style>

</head>

<body>


<header class="header">

    <div class="logo">
        🌿 Plantora
    </div>

    <a href="dashboard.php" class="back-btn">
        ← Back to Dashboard
    </a>

</header>


<div class="container">


    <div class="page-title">

        <h1>Stock Request Management</h1>

        <p>
            Create and monitor stock requests sent to suppliers.
        </p>

    </div>


    <?php if ($message !== ""): ?>

        <div class="message <?php echo $message_type; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php endif; ?>


    <!-- STATISTICS -->

    <div class="stats">

        <div class="stat-card">
            <h3>Total Requests</h3>
            <strong><?php echo $total_requests; ?></strong>
        </div>

        <div class="stat-card">
            <h3>Pending</h3>
            <strong><?php echo $pending_requests; ?></strong>
        </div>

        <div class="stat-card">
            <h3>Approved</h3>
            <strong><?php echo $approved_requests; ?></strong>
        </div>

        <div class="stat-card">
            <h3>Rejected</h3>
            <strong><?php echo $rejected_requests; ?></strong>
        </div>

    </div>


    <!-- CREATE REQUEST -->

    <div class="form-card">

        <h2>Send New Stock Request</h2>

        <form method="POST" action="stock_request.php">

            <div class="form-grid">

                <div class="form-group">

                    <label>Select Supplier</label>

                    <select name="supplier_id" required>

                        <option value="">-- Select Supplier --</option>

                        <?php foreach ($suppliers as $supplier): ?>

                            <option value="<?php echo $supplier["supplier_id"]; ?>">

                                <?php
                                echo htmlspecialchars(
                                    $supplier["supplier_name"]
                                );
                                ?>

                                -
                                <?php
                                echo htmlspecialchars(
                                    $supplier["email"]
                                );
                                ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <div class="form-group">

                    <label>Select Product</label>

                    <select name="product_id" required>

                        <option value="">-- Select Product --</option>

                        <?php foreach ($products as $product): ?>

                            <option value="<?php echo $product["product_id"]; ?>">

                                <?php
                                echo htmlspecialchars(
                                    $product["product_name"]
                                );
                                ?>

                                - Stock:
                                <?php echo $product["stock"]; ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


                <div class="form-group">

                    <label>Requested Quantity</label>

                    <input
                        type="number"
                        name="requested_quantity"
                        min="1"
                        required
                        placeholder="Enter quantity"
                    >

                </div>


                <div class="form-group full">

                    <label>Message to Supplier</label>

                    <textarea
                        name="message"
                        placeholder="Enter stock requirement message..."
                    ></textarea>

                </div>

            </div>


            <button
                type="submit"
                name="create_request"
                class="submit-btn"
            >
                Send Stock Request
            </button>

        </form>

    </div>


    <!-- SEARCH -->

    <div class="search-box">

        <form
            method="GET"
            action="stock_request.php"
            class="search-form"
        >

            <input
                type="text"
                name="search"
                value="<?php echo htmlspecialchars($search); ?>"
                placeholder="Search supplier, product or status..."
            >

            <button type="submit">
                Search
            </button>

            <a
                href="stock_request.php"
                class="reset-btn"
            >
                Reset
            </a>

        </form>

    </div>


    <!-- REQUESTS -->

    <h2 class="requests-title">
        Stock Requests
    </h2>


    <?php if (count($requests) > 0): ?>

        <?php foreach ($requests as $request): ?>

            <div class="request-card">

                <div class="request-top">

                    <div class="request-id">

                        Request #<?php
                        echo (int)$request["request_id"];
                        ?>

                    </div>

                    <div class="status <?php echo htmlspecialchars($request["status"]); ?>">

                        <?php
                        echo htmlspecialchars($request["status"]);
                        ?>

                    </div>

                </div>


                <div class="request-content">

                    <p>
                        <strong>Supplier:</strong>
                        <?php
                        echo htmlspecialchars(
                            $request["supplier_name"] ?? "Unknown Supplier"
                        );
                        ?>
                    </p>


                    <p>
                        <strong>Email:</strong>
                        <?php
                        echo htmlspecialchars(
                            $request["supplier_email"] ?? "-"
                        );
                        ?>
                    </p>


                    <p>
                        <strong>Product:</strong>
                        <?php
                        echo htmlspecialchars(
                            $request["product_name"] ?? "Unknown Product"
                        );
                        ?>
                    </p>


                    <p>
                        <strong>Product ID:</strong>
                        <?php
                        echo (int)$request["product_id"];
                        ?>
                    </p>


                    <p>
                        <strong>Current Stock:</strong>
                        <?php
                        echo (int)($request["stock"] ?? 0);
                        ?>
                    </p>


                    <p>
                        <strong>Requested Quantity:</strong>
                        <?php
                        echo (int)$request["requested_quantity"];
                        ?>
                    </p>


                    <p>
                        <strong>Request Date:</strong>
                        <?php
                        echo htmlspecialchars(
                            $request["request_date"]
                        );
                        ?>
                    </p>


                    <?php if (!empty($request["response_date"])): ?>

                        <p>
                            <strong>Response Date:</strong>
                            <?php
                            echo htmlspecialchars(
                                $request["response_date"]
                            );
                            ?>
                        </p>

                    <?php endif; ?>

                </div>


                <?php if (!empty($request["message"])): ?>

                    <div class="admin-message">

                        <strong>Admin Message:</strong><br>

                        <?php
                        echo nl2br(
                            htmlspecialchars($request["message"])
                        );
                        ?>

                    </div>

                <?php endif; ?>


                <?php if ($request["status"] === "Pending"): ?>

                    <form
                        method="POST"
                        action="stock_request.php"
                        class="status-form"
                    >

                        <input
                            type="hidden"
                            name="request_id"
                            value="<?php echo (int)$request["request_id"]; ?>"
                        >

                        <button
                            type="submit"
                            name="update_status"
                            value="Approved"
                            class="approve-btn"
                        >
                            Mark Approved
                        </button>

                        <button
                            type="submit"
                            name="update_status"
                            value="Rejected"
                            class="reject-btn"
                        >
                            Mark Rejected
                        </button>
                    </form>

                <?php endif; ?>


            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <div class="empty">

            <h3>No Stock Requests Found</h3>

            <p>
                Create a stock request using the form above.
            </p>

        </div>

    <?php endif; ?>


</div>

</body>
</html>