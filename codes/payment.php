<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
include("includes/db.php");
if (!isset($_GET['order_id']) || !is_numeric($_GET['order_id'])) {
    die("Invalid Order ID.");
}
$order_id = intval($_GET['order_id']);
$stmt = $conn->prepare(
    "SELECT * FROM orders WHERE order_id = ?"
);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows == 0) {
    die("Order not found.");
}
$order = $result->fetch_assoc();
$message = "";
$error = "";
$payment_method = "";
$payment_status = "";
$transaction_id = "";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $payment_method = isset($_POST['payment_method'])
        ? trim($_POST['payment_method'])
        : "";
    if ($payment_method == "") {
        $error = "Please select a payment method.";
    } else {
        if ($payment_method == "Cash on Delivery") {
            $payment_status = "Pending";
            $transaction_id = "";
        }
        else {
            $payment_status = "Paid";
            $transaction_id = "TXN" . time();
        }
        $stmt = $conn->prepare(
            "INSERT INTO payment
            (
                order_id,
                payment_method,
                payment_amount,
                payment_status,
                transaction_id
            )
            VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->bind_param(
            "isdss",
            $order_id,
            $payment_method,
            $order['total_amount'],
            $payment_status,
            $transaction_id
        );
        if ($stmt->execute()) {
            $update = $conn->prepare(
                "UPDATE orders
                 SET order_status = 'Confirmed'
                 WHERE order_id = ?"
            );
            $update->bind_param("i", $order_id);
            $update->execute();
            $message = "success";
        } else {
            $error = "Payment could not be processed.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">
    <title>Payment - Plantora</title>
    <link rel="stylesheet"
          href="CSS/style.css">
    <style>
        .payment-container {
            width: 90%;
            max-width: 700px;
            margin: 50px auto;
            background: #ffffff;
            padding: 35px;
            border-radius: 15px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
            box-sizing: border-box;
        }
        .payment-container h1 {
            color: #126b3c;
            margin-bottom: 25px;
        }
        .order-summary {
            background: #f5f8f5;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
        }
        .order-summary p {
            margin: 10px 0;
            font-size: 16px;
        }
        .payment-methods {
            margin-top: 20px;
        }
        .payment-option {
            display: block;
            border: 1px solid #ddd;
            padding: 15px;
            margin: 12px 0;
            border-radius: 10px;
            cursor: pointer;
        }
        .payment-option:hover {
            border-color: #126b3c;
            background: #f7faf7;
        }
        .payment-option input {
            margin-right: 10px;
        }
        .pay-btn {
            width: 100%;
            padding: 14px;
            margin-top: 20px;
            border: none;
            border-radius: 8px;
            background: #126b3c;
            color: white;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }
        .pay-btn:hover {
            background: #0d542f;
        }
        .success-box {
            text-align: center;
            padding: 30px;
        }
        .success-box h2 {
            color: #126b3c;
            margin-bottom: 20px;
        }
        .success-box p {
            font-size: 16px;
            margin: 12px 0;
        }
        .home-btn {
            display: inline-block;
            margin-top: 25px;
            padding: 12px 25px;
            background: #126b3c;
            color: white;
            text-decoration: none;
            border-radius: 8px;
        }
        .error-message {
            color: #b00020;
            background: #ffecec;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
<?php include("includes/navbar.php"); ?>
<div class="payment-container">
<?php if ($message == "success"): ?>
    <?php if ($payment_method == "Cash on Delivery"): ?>
        <div class="success-box">
            <h2>
                ✓ Order Confirmed!
            </h2>
            <p>
                Your order has been successfully placed.
            </p>
            <p>
                <strong>Order ID:</strong>
                #<?php echo $order_id; ?>
            </p>
            <p>
                <strong>Order Total:</strong>
                ₹<?php echo number_format($order['total_amount'], 2); ?>
            </p>
            <p>
                <strong>Payment Method:</strong>
                Cash on Delivery
            </p>
            <p>
                <strong>Payment Status:</strong>
                Payment will be collected on delivery.
            </p>
            <a
                href="index.php"
                class="home-btn">
                Continue Shopping
            </a>
        </div>
    <?php else: ?>
        <div class="success-box">
            <h2>
                ✓ Payment Successful!
            </h2>
            <p>
                Your payment has been successfully recorded.
            </p>
            <p>
                <strong>Order ID:</strong>
                #<?php echo $order_id; ?>
            </p>
            <p>
                <strong>Amount Paid:</strong>
                ₹<?php echo number_format($order['total_amount'], 2); ?>
            </p>
            <p>
                <strong>Payment Method:</strong>
                <?php echo htmlspecialchars($payment_method); ?>
            </p>
            <p>
                <strong>Transaction ID:</strong>
                <?php echo htmlspecialchars($transaction_id); ?>
            </p>
            <p>
                <strong>Order Status:</strong>
                Confirmed
            </p>
            <a
                href="index.php"
                class="home-btn">
                Continue Shopping
            </a>
        </div>
    <?php endif; ?>
<?php else: ?>
    <?php if (!empty($error)): ?>
        <div class="error-message">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>
    <h1>
        💳 Payment
    </h1>
    <div class="order-summary">
        <h3>
            Order Summary
        </h3>
        <p>
            <strong>Order ID:</strong>
            #<?php echo $order_id; ?>
        </p>
        <p>
            <strong>Total Amount:</strong>
            ₹<?php echo number_format($order['total_amount'], 2); ?>
        </p>
    </div>
    <form method="POST">
        <div class="payment-methods">
            <h3>
                Select Payment Method
            </h3>
            <label class="payment-option">
                <input
                    type="radio"
                    name="payment_method"
                    value="UPI">
                📱 UPI
            </label>
            <label class="payment-option">
                <input
                    type="radio"
                    name="payment_method"
                    value="Debit/Credit Card">
                💳 Debit / Credit Card
            </label>
            <label class="payment-option">
                <input
                    type="radio"
                    name="payment_method"
                    value="Net Banking">
                🏦 Net Banking
            </label>
            <label class="payment-option">
                <input
                    type="radio"
                    name="payment_method"
                    value="Cash on Delivery">
                🚚 Cash on Delivery
            </label>
        </div>
        <button
            type="submit"
            class="pay-btn">
            Pay ₹<?php echo number_format($order['total_amount'], 2); ?>
        </button>
    </form>
<?php endif; ?>
</div>
</body>
</html>