<?php
session_start();
require_once "../includes/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] !== "Supplier") {
    header("Location: ../login.php");
    exit();
}

$message = "";
$message_type = "";

/* =========================================================
   FIND SUPPLIER
========================================================= */

$user_email = $_SESSION["user_email"] ?? "";

$supplier_id = 0;
$supplier_name = "";

$stmt = $conn->prepare("
    SELECT supplier_id, supplier_name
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
}

$stmt->close();

if ($supplier_id <= 0) {
    die("Supplier account not found.");
}


/* =========================================================
   APPROVE / REJECT REQUEST
========================================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $request_id = intval($_POST["request_id"] ?? 0);
    $action = $_POST["action"] ?? "";

    if ($request_id > 0 && in_array($action, ["Approved", "Rejected"], true)) {

        /* Make sure request belongs to this supplier */

        $check = $conn->prepare("
            SELECT
                request_id,
                product_id,
                requested_quantity,
                status
            FROM stock_requests
            WHERE request_id = ?
            AND supplier_id = ?
            LIMIT 1
        ");

        $check->bind_param(
            "ii",
            $request_id,
            $supplier_id
        );

        $check->execute();

        $check_result = $check->get_result();

        if ($check_result->num_rows === 1) {

            $request = $check_result->fetch_assoc();

            if ($request["status"] !== "Pending") {

                $message = "This request has already been processed.";
                $message_type = "error";

            } else {

                /*
                 * APPROVED
                 *
                 * Update request status and automatically
                 * add requested quantity to product stock.
                 */

                if ($action === "Approved") {

                    $conn->begin_transaction();

                    try {

                        $update_request = $conn->prepare("
                            UPDATE stock_requests
                            SET
                                status = 'Approved',
                                response_date = CURRENT_TIMESTAMP
                            WHERE request_id = ?
                            AND supplier_id = ?
                            AND status = 'Pending'
                        ");

                        $update_request->bind_param(
                            "ii",
                            $request_id,
                            $supplier_id
                        );

                        if (!$update_request->execute()) {
                            throw new Exception(
                                "Unable to update request."
                            );
                        }

                        $update_request->close();


                        /* Add requested quantity to product stock */

                        $update_stock = $conn->prepare("
                            UPDATE products
                            SET stock = stock + ?
                            WHERE product_id = ?
                        ");

                        $update_stock->bind_param(
                            "ii",
                            $request["requested_quantity"],
                            $request["product_id"]
                        );

                        if (!$update_stock->execute()) {
                            throw new Exception(
                                "Unable to update product stock."
                            );
                        }

                        $update_stock->close();


                        $conn->commit();

                        $message = "Stock request approved and product stock updated successfully.";
                        $message_type = "success";

                    } catch (Exception $e) {

                        $conn->rollback();

                        $message = $e->getMessage();
                        $message_type = "error";
                    }


                } else {

                    /* REJECT REQUEST */

                    $update = $conn->prepare("
                        UPDATE stock_requests
                        SET
                            status = 'Rejected',
                            response_date = CURRENT_TIMESTAMP
                        WHERE request_id = ?
                        AND supplier_id = ?
                        AND status = 'Pending'
                    ");

                    $update->bind_param(
                        "ii",
                        $request_id,
                        $supplier_id
                    );

                    if ($update->execute()) {

                        $message = "Stock request rejected.";
                        $message_type = "success";

                    } else {

                        $message = "Unable to reject request.";
                        $message_type = "error";
                    }

                    $update->close();
                }
            }

        } else {

            $message = "Stock request not found for this supplier.";
            $message_type = "error";
        }

        $check->close();
    }
}


/* =========================================================
   LOAD SUPPLIER REQUESTS
========================================================= */

$requests = [];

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

        p.product_name,
        p.category,
        p.price,
        p.stock,
        p.image

    FROM stock_requests sr

    LEFT JOIN products p
        ON sr.product_id = p.product_id

    WHERE sr.supplier_id = ?

    ORDER BY sr.request_id DESC
");

$stmt->bind_param("i", $supplier_id);
$stmt->execute();

$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $requests[] = $row;
}

$stmt->close();


/* =========================================================
   STATISTICS
========================================================= */

$total_requests = 0;
$pending_requests = 0;
$approved_requests = 0;
$rejected_requests = 0;

$stmt = $conn->prepare("
    SELECT
        COUNT(*) AS total_requests,
        SUM(status = 'Pending') AS pending_requests,
        SUM(status = 'Approved') AS approved_requests,
        SUM(status = 'Rejected') AS rejected_requests
    FROM stock_requests
    WHERE supplier_id = ?
");

$stmt->bind_param("i", $supplier_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result) {

    $stats = $result->fetch_assoc();

    $total_requests = (int)($stats["total_requests"] ?? 0);
    $pending_requests = (int)($stats["pending_requests"] ?? 0);
    $approved_requests = (int)($stats["approved_requests"] ?? 0);
    $rejected_requests = (int)($stats["rejected_requests"] ?? 0);
}

$stmt->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Stock Requests | Plantora Supplier</title>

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


/* HEADER */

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


/* CONTAINER */

.container {
    width: 92%;
    max-width: 1300px;
    margin: 30px auto;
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
    margin: 22px 0;
    font-weight: 600;
}

.message.success {
    background: #e7f7ed;
    color: #176b3b;
    border: 1px solid #bde5cb;
}

.message.error {
    background: #fdeaea;
    color: #a12626;
    border: 1px solid #f1bcbc;
}


/* STATS */

.stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin: 28px 0;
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


/* REQUEST CARD */

.request-card {
    background: #ffffff;
    border-radius: 14px;
    padding: 24px;
    margin-bottom: 20px;

    box-shadow: 0 3px 12px rgba(0,0,0,0.06);
}

.request-top {
    display: flex;
    justify-content: space-between;
    align-items: center;

    border-bottom: 1px solid #eeeeee;

    padding-bottom: 15px;
    margin-bottom: 18px;
}

.request-id {
    color: #126b3c;
    font-weight: 700;
    font-size: 17px;
}

.status {
    padding: 7px 14px;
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


/* PRODUCT */

.product-info {
    display: flex;
    gap: 20px;
    align-items: center;
    margin-bottom: 20px;
}

.product-image {
    width: 95px;
    height: 95px;

    object-fit: cover;

    border-radius: 10px;

    background: #f3f5f3;
}

.product-image-placeholder {
    width: 95px;
    height: 95px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 10px;

    background: #f3f5f3;
    font-size: 35px;
}

.product-info h2 {
    margin: 0 0 7px;
    color: #126b3c;
}

.product-info p {
    margin: 4px 0;
    color: #666;
}


/* DETAILS */

.details {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 12px 30px;

    background: #f8faf8;

    padding: 18px;

    border-radius: 10px;
}

.details p {
    margin: 4px 0;
}

.details strong {
    color: #333;
}


/* MESSAGE */

.admin-message {
    margin-top: 18px;

    padding: 15px;

    background: #f6f8f7;

    border-left: 4px solid #126b3c;

    border-radius: 6px;
}

.admin-message strong {
    color: #126b3c;
}


/* ACTIONS */

.actions {
    display: flex;
    gap: 12px;

    margin-top: 20px;
}

.actions button {
    border: none;

    padding: 11px 20px;

    border-radius: 7px;

    cursor: pointer;

    font-weight: 600;
}

.approve-btn {
    background: #126b3c;
    color: white;
}

.approve-btn:hover {
    background: #0d562f;
}

.reject-btn {
    background: #d9534f;
    color: white;
}

.reject-btn:hover {
    background: #bd3f3b;
}


/* EMPTY */

.empty {
    background: #ffffff;

    padding: 55px;

    text-align: center;

    border-radius: 14px;

    box-shadow: 0 3px 12px rgba(0,0,0,0.05);
}

.empty h2 {
    color: #126b3c;
}

.empty p {
    color: #777;
}


/* RESPONSIVE */

@media(max-width: 800px) {

    .stats {
        grid-template-columns: repeat(2, 1fr);
    }

    .details {
        grid-template-columns: 1fr;
    }

}

@media(max-width: 550px) {

    .stats {
        grid-template-columns: 1fr;
    }

    .header {
        padding: 0 20px;
    }

    .product-info {
        align-items: flex-start;
    }

    .actions {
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

        <h1>Stock Requests</h1>

        <p>
            View and respond to stock requests received from Plantora Admin.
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

            <strong>
                <?php echo $total_requests; ?>
            </strong>

        </div>


        <div class="stat-card">

            <h3>Pending</h3>

            <strong>
                <?php echo $pending_requests; ?>
            </strong>

        </div>


        <div class="stat-card">

            <h3>Approved</h3>

            <strong>
                <?php echo $approved_requests; ?>
            </strong>

        </div>


        <div class="stat-card">

            <h3>Rejected</h3>

            <strong>
                <?php echo $rejected_requests; ?>
            </strong>

        </div>

    </div>


    <!-- REQUEST LIST -->

    <?php if (count($requests) > 0): ?>


        <?php foreach ($requests as $request): ?>

            <div class="request-card">


                <div class="request-top">

                    <div class="request-id">

                        Request #
                        <?php echo (int)$request["request_id"]; ?>

                    </div>


                    <div class="status <?php echo htmlspecialchars($request["status"]); ?>">

                        <?php
                        echo htmlspecialchars($request["status"]);
                        ?>

                    </div>

                </div>


                <!-- PRODUCT -->

                <div class="product-info">


                    <?php if (!empty($request["image"])): ?>

                        <img
                            src="../images/<?php echo htmlspecialchars($request["image"]); ?>"
                            class="product-image"
                            alt="Product"
                        >

                    <?php else: ?>

                        <div class="product-image-placeholder">
                            🌱
                        </div>

                    <?php endif; ?>


                    <div>

                        <h2>
                            <?php
                            echo htmlspecialchars(
                                $request["product_name"] ?? "Product"
                            );
                            ?>
                        </h2>

                        <p>
                            Category:
                            <?php
                            echo htmlspecialchars(
                                $request["category"] ?? "-"
                            );
                            ?>
                        </p>

                        <p>
                            Product ID:
                            <?php
                            echo (int)$request["product_id"];
                            ?>
                        </p>

                    </div>

                </div>


                <!-- DETAILS -->

                <div class="details">

                    <p>
                        <strong>Requested Quantity:</strong>
                        <?php
                        echo (int)$request["requested_quantity"];
                        ?>
                    </p>


                    <p>
                        <strong>Current Stock:</strong>
                        <?php
                        echo (int)($request["stock"] ?? 0);
                        ?>
                    </p>


                    <p>
                        <strong>Product Price:</strong>
                        ₹<?php
                        echo number_format(
                            (float)($request["price"] ?? 0),
                            2
                        );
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


                <!-- ADMIN MESSAGE -->

                <?php if (!empty($request["message"])): ?>

                    <div class="admin-message">

                        <strong>
                            Message from Admin
                        </strong>

                        <br><br>

                        <?php
                        echo nl2br(
                            htmlspecialchars(
                                $request["message"]
                            )
                        );
                        ?>

                    </div>

                <?php endif; ?>


                <!-- ACTIONS -->

                <?php if ($request["status"] === "Pending"): ?>

                    <div class="actions">


                        <form method="POST">

                            <input
                                type="hidden"
                                name="request_id"
                                value="<?php echo (int)$request["request_id"]; ?>"
                            >

                            <input
                                type="hidden"
                                name="action"
                                value="Approved"
                            >

                            <button
                                type="submit"
                                class="approve-btn"
                            >
                                ✓ Approve Request
                            </button>

                        </form>


                        <form method="POST">

                            <input
                                type="hidden"
                                name="request_id"
                                value="<?php echo (int)$request["request_id"]; ?>"
                            >

                            <input
                                type="hidden"
                                name="action"
                                value="Rejected"
                            >

                            <button
                                type="submit"
                                class="reject-btn"
                            >
                                ✕ Reject Request
                            </button>

                        </form>


                    </div>

                <?php endif; ?>


            </div>

        <?php endforeach; ?>


    <?php else: ?>


        <div class="empty">

            <h2>No Stock Requests</h2>

            <p>
                You currently have no stock requests from Admin.
            </p>

        </div>


    <?php endif; ?>


</div>

</body>

</html>