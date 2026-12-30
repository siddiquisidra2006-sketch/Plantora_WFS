<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include("includes/db.php");
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit();
}
$cart_products = [];
$grand_total = 0;
$total_items = 0;
foreach ($_SESSION['cart'] as $product_id => $quantity) {
    $product_id = (int) $product_id;
    $quantity = (int) $quantity;
    if ($product_id <= 0 || $quantity <= 0) {
        continue;
    }
    $stmt = $conn->prepare(
        "SELECT *
         FROM products
         WHERE product_id = ?
         AND status = 'Active'"
    );
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $product = $result->fetch_assoc();
        if ($quantity > $product['stock']) {
            $quantity = $product['stock'];
        }
        if ($quantity > 0) {
            $subtotal = $product['price'] * $quantity;
            $product['quantity'] = $quantity;
            $product['subtotal'] = $subtotal;
            $cart_products[] = $product;
            $grand_total += $subtotal;
            $total_items += $quantity;
        }
    } else {
        unset($_SESSION['cart'][$product_id]);
    }
    $stmt->close();
}
if (empty($cart_products)) {
    $_SESSION['cart'] = [];
    header("Location: cart.php");
    exit();
}
$customer_name = "";
$customer_email = "";
$customer_phone = "";
if (isset($_SESSION['user_id'])) {
    $user_id = (int) $_SESSION['user_id'];
    $stmt = $conn->prepare(
        "SELECT *
         FROM users
         WHERE user_id = ?"
    );
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        if (isset($user['name'])) {
            $customer_name = $user['name'];
        }
        if (isset($user['email'])) {
            $customer_email = $user['email'];
        }
        if (isset($user['phone'])) {
            $customer_phone = $user['phone'];
        }
    }
    $stmt->close();
}
$name = $customer_name;
$email = $customer_email;
$phone = $customer_phone;
$address = "";
$city = "";
$state = "";
$pincode = "";
$error_message = "";
$order_success = false;
$new_order_id = 0;
if (isset($_POST['place_order'])) {
    $name = trim($_POST['name'] ?? "");
    $email = trim($_POST['email'] ?? "");
    $phone = trim($_POST['phone'] ?? "");
    $address = trim($_POST['address'] ?? "");
    $city = trim($_POST['city'] ?? "");
    $state = trim($_POST['state'] ?? "");
    $pincode = trim($_POST['pincode'] ?? "");
    if (
        $name === "" ||
        $email === "" ||
        $phone === "" ||
        $address === "" ||
        $city === "" ||
        $state === "" ||
        $pincode === ""
    ) {
        $error_message = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Please enter a valid email address.";
    } elseif (!preg_match('/^[0-9]{10}$/', $phone)) {
        $error_message = "Please enter a valid 10-digit phone number.";
    } elseif (!preg_match('/^[0-9]{6}$/', $pincode)) {
        $error_message = "Please enter a valid 6-digit pincode.";
    } else {
        $conn->begin_transaction();
        try {
            $user_id = null;
            if (isset($_SESSION['user_id'])) {
                $user_id = (int) $_SESSION['user_id'];
            }
            $stmt = $conn->prepare(
                "INSERT INTO orders
                (
                    user_id,
                    customer_name,
                    customer_email,
                    customer_phone,
                    delivery_address,
                    city,
                    state,
                    pincode,
                    total_amount,
                    order_status
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending')"
            );
            $stmt->bind_param(
                "isssssssd",
                $user_id,
                $name,
                $email,
                $phone,
                $address,
                $city,
                $state,
                $pincode,
                $grand_total
            );
            if (!$stmt->execute()) {
                throw new Exception("Unable to create order.");
            }
            $new_order_id = $conn->insert_id;
            $stmt->close();
            foreach ($cart_products as $product) {
                $product_id = (int) $product['product_id'];
                $product_name = $product['product_name'];
                $quantity = (int) $product['quantity'];
                $price = (float) $product['price'];
                $subtotal = (float) $product['subtotal'];
                $detail_stmt = $conn->prepare(
                    "INSERT INTO order_details
                    (
                        order_id,
                        product_id,
                        product_name,
                        quantity,
                        price,
                        subtotal
                    )
                    VALUES (?, ?, ?, ?, ?, ?)"
                );
                $detail_stmt->bind_param(
                    "iisidd",
                    $new_order_id,
                    $product_id,
                    $product_name,
                    $quantity,
                    $price,
                    $subtotal
                );
                if (!$detail_stmt->execute()) {
                    throw new Exception("Unable to save order details.");
                }
                $detail_stmt->close();
                $stock_stmt = $conn->prepare(
                    "UPDATE products
                     SET stock = stock - ?
                     WHERE product_id = ?
                     AND stock >= ?"
                );
                $stock_stmt->bind_param(
                    "iii",
                    $quantity,
                    $product_id,
                    $quantity
                );
                if (!$stock_stmt->execute()) {
                    throw new Exception("Unable to update product stock.");
                }
                if ($stock_stmt->affected_rows == 0) {
                    throw new Exception(
                        "Insufficient stock for " . $product_name
                    );
                }
                $stock_stmt->close();
            }
            $conn->commit();
            $_SESSION['cart'] = [];
            $_SESSION['last_order_id'] = $new_order_id;
            $_SESSION['last_order_total'] = $grand_total;
            $order_success = true;
        } catch (Exception $e) {
            $conn->rollback();
            $error_message = $e->getMessage();
            $new_order_id = 0;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout | Plantora</title>
    <link rel="stylesheet" href="CSS/style.css">
    <style>
        .checkout-page {
            width: 92%;
            max-width: 1200px;
            margin: 45px auto 70px;
        }
        .checkout-title {
            font-size: 32px;
            color: #222222;
            margin-bottom: 30px;
        }
        .checkout-container {
            display: grid;
            grid-template-columns: 1fr 360px;
            gap: 35px;
            align-items: start;
        }
        .checkout-form {
            background: #ffffff;
            border: 1px solid #eeeeee;
            border-radius: 15px;
            padding: 30px;
        }
        .checkout-form h2 {
            margin-top: 0;
            margin-bottom: 25px;
            font-size: 23px;
            color: #222222;
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: 600;
            color: #333333;
        }
        .form-group input,
        .form-group textarea {
            width: 100%;
            box-sizing: border-box;
            padding: 12px 14px;
            border: 1px solid #dddddd;
            border-radius: 8px;
            outline: none;
            font-size: 15px;
            font-family: Arial, Helvetica, sans-serif;
        }
        .form-group input {
            height: 45px;
        }
        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }
        .form-group input:focus,
        .form-group textarea:focus {
            border-color: #126b3c;
        }
        .required {
            color: #d62828;
        }
        .error-message {
            background: #fff1f1;
            border: 1px solid #f0b5b5;
            color: #c62828;
            padding: 13px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .success-message {
            background: #eef9f1;
            border: 1px solid #a8d5b4;
            color: #126b3c;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 30px;
            line-height: 1.7;
        }
        .success-message h2 {
            margin-top: 0;
            color: #126b3c;
        }
        .success-order-id {
            font-size: 20px;
            font-weight: 700;
        }
        .success-btn {
            display: inline-block;
            margin-top: 15px;
            padding: 12px 22px;
            background: #126b3c;
            color: #ffffff;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
        }
        .success-btn:hover {
            background: #0d512d;
        }
        .place-order-btn {
            width: 100%;
            padding: 15px;
            background: #126b3c;
            color: #ffffff;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
        }
        .place-order-btn:hover {
            background: #0d512d;
        }
        .order-summary {
            background: #f8faf8;
            border-radius: 15px;
            padding: 25px;
            position: sticky;
            top: 20px;
        }
        .order-summary h2 {
            margin: 0 0 25px;
            font-size: 23px;
            color: #222222;
        }
        .summary-product {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding-bottom: 15px;
            margin-bottom: 15px;
            border-bottom: 1px solid #dddddd;
        }
        .summary-product-name {
            color: #333333;
            font-size: 14px;
            line-height: 1.5;
        }
        .summary-product-price {
            color: #126b3c;
            font-weight: 600;
            white-space: nowrap;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            color: #555555;
        }
        .summary-total {
            display: flex;
            justify-content: space-between;
            border-top: 1px solid #dddddd;
            padding-top: 18px;
            margin-top: 18px;
            font-size: 20px;
            font-weight: 700;
            color: #126b3c;
        }
        .back-cart {
            display: inline-block;
            margin-top: 20px;
            color: #126b3c;
            text-decoration: none;
            font-weight: 600;
        }
        .back-cart:hover {
            text-decoration: underline;
        }
        @media (max-width: 900px) {
            .checkout-container {
                grid-template-columns: 1fr;
            }
            .order-summary {
                position: static;
            }
        }
        @media (max-width: 600px) {
            .checkout-form {
                padding: 20px;
            }
            .form-row {
                grid-template-columns: 1fr;
                gap: 0;
            }
            .checkout-title {
                font-size: 27px;
            }
        }
    </style>
</head>
<body>
    <?php include("includes/navbar.php"); ?>
    <main class="checkout-page">
        <h1 class="checkout-title">
            Checkout
        </h1>
        <?php if ($order_success): ?>
            <div class="success-message">
                <h2>
                    ✓ Order Placed Successfully!
                </h2>
                <p>
                    Thank you for shopping with Plantora.
                </p>
                <p class="success-order-id">
                    Order ID:
                    #<?php echo $new_order_id; ?>
                </p>
                <p>
                    Order Total:
                    <strong>
                        ₹<?php echo number_format($grand_total, 2); ?>
                    </strong>
                </p>
                <a href="payment.php?order_id=<?php echo $new_order_id; ?>" class="success-btn">
                    Proceed to Payment →
                </a>
            </div>
        <?php else: ?>
            <?php if (!empty($error_message)): ?>
                <div class="error-message">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>
            <div class="checkout-container">
                <div class="checkout-form">
                    <h2>
                        Delivery Information
                    </h2>
                    <form method="POST" action="checkout.php">
                        <!-- NAME + EMAIL -->
                        <div class="form-row">
                            <div class="form-group">
                                <label for="name">
                                    Full Name
                                    <span class="required">*</span>
                                </label>
                                <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($name); ?>"
                                    placeholder="Enter your full name" required>
                            </div>
                            <div class="form-group">
                                <label for="email">
                                    Email Address
                                    <span class="required">*</span>
                                </label>
                                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>"
                                    placeholder="Enter your email" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="phone">
                                Phone Number
                                <span class="required">*</span>
                            </label>
                            <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($phone); ?>"
                                placeholder="Enter 10-digit phone number" maxlength="10" required>
                        </div>
                        <div class="form-group">
                            <label for="address">
                                Delivery Address
                                <span class="required">*</span>
                            </label>
                            <textarea id="address" name="address" placeholder="Enter your complete delivery address"
                                required><?php echo htmlspecialchars($address); ?></textarea>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="city">
                                    City
                                    <span class="required">*</span>
                                </label>
                                <input type="text" id="city" name="city" value="<?php echo htmlspecialchars($city); ?>"
                                    placeholder="Enter city" required>
                            </div>
                            <div class="form-group">
                                <label for="state">
                                    State
                                    <span class="required">*</span>
                                </label>
                                <input type="text" id="state" name="state" value="<?php echo htmlspecialchars($state); ?>"
                                    placeholder="Enter state" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="pincode">
                                Pincode
                                <span class="required">*</span>
                            </label>
                            <input type="text" id="pincode" name="pincode" value="<?php echo htmlspecialchars($pincode); ?>"
                                placeholder="Enter 6-digit pincode" maxlength="6" required>
                        </div>
                        <button type="submit" name="place_order" class="place-order-btn">
                            Place Order
                        </button>
                    </form>
                    <a href="cart.php" class="back-cart">
                        ← Back to Cart
                    </a>
                </div>
                <div class="order-summary">
                    <h2>
                        Order Summary
                    </h2>
                    <?php foreach ($cart_products as $product): ?>
                        <div class="summary-product">
                            <div class="summary-product-name">
                                <strong>
                                    <?php
                                    echo htmlspecialchars(
                                        $product['product_name']
                                    );
                                    ?>
                                </strong>
                                <br>
                                Quantity:
                                <?php echo $product['quantity']; ?>
                            </div>
                            <div class="summary-product-price">
                                ₹<?php
                                echo number_format(
                                    $product['subtotal'],
                                    2
                                );
                                ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <div class="summary-row">
                        <span>
                            Total Items
                        </span>
                        <span>
                            <?php echo $total_items; ?>
                        </span>
                    </div>
                    <div class="summary-row">
                        <span>
                            Subtotal
                        </span>
                        <span>
                            ₹<?php
                            echo number_format(
                                $grand_total,
                                2
                            );
                            ?>
                        </span>
                    </div>
                    <div class="summary-row">
                        <span>
                            Delivery
                        </span>
                        <span>
                            FREE
                        </span>
                    </div>
                    <div class="summary-total">
                        <span>
                            Total
                        </span>
                        <span>
                            ₹<?php
                            echo number_format(
                                $grand_total,
                                2
                            );
                            ?>
                        </span>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>