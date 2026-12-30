<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include("includes/db.php");
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}
if (isset($_POST['add_to_cart'])) {
    $product_id = isset($_POST['product_id'])
        ? (int) $_POST['product_id']
        : 0;
    $quantity = isset($_POST['quantity'])
        ? (int) $_POST['quantity']
        : 1;
    if ($product_id > 0 && $quantity > 0) {
        $stmt = $conn->prepare(
            "SELECT * FROM products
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
            if (isset($_SESSION['cart'][$product_id])) {
                $_SESSION['cart'][$product_id] += $quantity;
            } else {
                $_SESSION['cart'][$product_id] = $quantity;
            }
            if ($_SESSION['cart'][$product_id] > $product['stock']) {
                $_SESSION['cart'][$product_id] = $product['stock'];
            }
        }
        $stmt->close();
    }
    header("Location: cart.php");
    exit();
}
if (isset($_POST['update_cart'])) {
    if (isset($_POST['quantities']) && is_array($_POST['quantities'])) {
        foreach ($_POST['quantities'] as $product_id => $quantity) {
            $product_id = (int) $product_id;
            $quantity = (int) $quantity;
            if ($product_id <= 0) {
                continue;
            }
            $stmt = $conn->prepare(
                "SELECT stock FROM products
                 WHERE product_id = ?
                 AND status = 'Active'"
            );
            $stmt->bind_param("i", $product_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $product = $result->fetch_assoc();
                if ($quantity <= 0) {
                    unset($_SESSION['cart'][$product_id]);
                } else {
                    if ($quantity > $product['stock']) {
                        $quantity = $product['stock'];
                    }
                    $_SESSION['cart'][$product_id] = $quantity;
                }
            }
            $stmt->close();
        }
    }
    header("Location: cart.php");
    exit();
}
if (isset($_GET['remove'])) {
    $product_id = (int) $_GET['remove'];
    if (isset($_SESSION['cart'][$product_id])) {
        unset($_SESSION['cart'][$product_id]);
    }
    header("Location: cart.php");
    exit();
}
if (isset($_GET['clear'])) {
    $_SESSION['cart'] = [];
    header("Location: cart.php");
    exit();
}
$cart_products = [];
$grand_total = 0;
$total_items = 0;
if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $product_id => $quantity) {
        $product_id = (int) $product_id;
        $quantity = (int) $quantity;
        $stmt = $conn->prepare(
            "SELECT * FROM products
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
                $_SESSION['cart'][$product_id] = $quantity;
            }
            $subtotal = $product['price'] * $quantity;
            $product['quantity'] = $quantity;
            $product['subtotal'] = $subtotal;
            $cart_products[] = $product;
            $grand_total += $subtotal;
            $total_items += $quantity;
        } else {
            unset($_SESSION['cart'][$product_id]);
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart | Plantora</title>
    <link rel="stylesheet" href="CSS/style.css">
    <style>
        .cart-page {
            width: 92%;
            max-width: 1200px;
            margin: 45px auto 70px;
        }

        .cart-title {
            font-size: 32px;
            color: #222;
            margin-bottom: 30px;
        }

        .empty-cart {
            text-align: center;
            padding: 70px 20px;
            background: #f8faf8;
            border-radius: 18px;
        }

        .empty-cart h2 {
            font-size: 26px;
            color: #333;
            margin-bottom: 12px;
        }

        .empty-cart p {
            color: #666;
            margin-bottom: 25px;
        }

        .continue-btn {
            display: inline-block;
            padding: 13px 25px;
            background: #126b3c;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
        }

        .continue-btn:hover {
            background: #0d512d;
        }

        .cart-container {
            display: grid;
            grid-template-columns: 1fr 340px;
            gap: 30px;
            align-items: start;
        }

        .cart-items {
            background: white;
            border: 1px solid #eeeeee;
            border-radius: 15px;
            overflow: hidden;
        }

        .cart-item {
            display: grid;
            grid-template-columns: 110px 1fr auto auto auto;
            gap: 20px;
            align-items: center;
            padding: 22px;
            border-bottom: 1px solid #eeeeee;
        }

        .cart-item:last-child {
            border-bottom: none;
        }

        .cart-item-image {
            width: 110px;
            height: 110px;
            border-radius: 12px;
            overflow: hidden;
            background: #f5f7f5;
        }

        .cart-item-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .cart-item-info h3 {
            margin: 0 0 8px;
            font-size: 18px;
            color: #222;
        }

        .cart-item-info p {
            margin: 0;
            color: #126b3c;
            font-weight: 600;
        }

        .cart-quantity input {
            width: 65px;
            height: 38px;
            text-align: center;
            border: 1px solid #ddd;
            border-radius: 7px;
            font-size: 15px;
        }

        .cart-subtotal {
            font-weight: 700;
            color: #222;
            white-space: nowrap;
        }

        .remove-btn {
            color: #d62828;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
        }

        .remove-btn:hover {
            text-decoration: underline;
        }

        .cart-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 22px;
            border-top: 1px solid #eeeeee;
        }

        .update-btn {
            padding: 11px 20px;
            background: #126b3c;
            color: white;
            border: none;
            border-radius: 7px;
            font-weight: 600;
            cursor: pointer;
        }

        .update-btn:hover {
            background: #0d512d;
        }

        .clear-cart {
            color: #d62828;
            text-decoration: none;
            font-weight: 600;
        }

        .cart-summary {
            background: #f8faf8;
            border-radius: 15px;
            padding: 25px;
            position: sticky;
            top: 20px;
        }

        .cart-summary h2 {
            margin: 0 0 25px;
            font-size: 23px;
            color: #222;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            color: #555;
        }

        .summary-total {
            display: flex;
            justify-content: space-between;
            border-top: 1px solid #ddd;
            padding-top: 18px;
            margin-top: 15px;
            font-size: 20px;
            font-weight: 700;
            color: #126b3c;
        }

        .checkout-btn {
            display: block;
            width: 100%;
            box-sizing: border-box;
            text-align: center;
            margin-top: 25px;
            padding: 14px;
            background: #126b3c;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
        }

        .checkout-btn:hover {
            background: #0d512d;
        }

        @media (max-width: 900px) {
            .cart-container {
                grid-template-columns: 1fr;
            }

            .cart-summary {
                position: static;
            }
        }

        @media (max-width: 650px) {
            .cart-item {
                grid-template-columns: 80px 1fr;
                gap: 15px;
            }

            .cart-item-image {
                width: 80px;
                height: 80px;
            }

            .cart-quantity,
            .cart-subtotal,
            .remove-btn {
                grid-column: 2;
            }
        }

        /* =====================================================
   CART PAGE - CATEGORY DROPDOWN FIX
===================================================== */

        .top-header {
            position: relative !important;
            z-index: 99999 !important;
            overflow: visible !important;
        }

        .main-nav {
            position: relative !important;
            overflow: visible !important;
            z-index: 100000 !important;
        }

        .category-dropdown {
            position: relative !important;
            z-index: 100001 !important;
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
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15) !important;
            z-index: 100002 !important;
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
            line-height: 1.4 !important;
            white-space: nowrap !important;
        }

        .category-dropdown-menu a:hover {
            background: #f1f7f2 !important;
            color: #126b3c !important;
        }
    </style>
</head>

<body>
    <?php include("includes/navbar.php"); ?>
    <main class="cart-page">
        <h1 class="cart-title">
            🛒 Shopping Cart
        </h1>
        <?php if (empty($cart_products)): ?>
            <div class="empty-cart">
                <h2>Your cart is empty</h2>
                <p>
                    Looks like you haven't added any products yet.
                </p>
                <a href="products.php" class="continue-btn">
                    Continue Shopping
                </a>
            </div>
        <?php else: ?>
            <div class="cart-container">
                <div class="cart-items">
                    <?php foreach ($cart_products as $product): ?>
                        <div class="cart-item">
                            <div class="cart-item-image">
                                <?php if (!empty($product['image'])): ?>
                                    <img src="images/<?php echo htmlspecialchars($product['image']); ?>"
                                        alt="<?php echo htmlspecialchars($product['product_name']); ?>">
                                <?php else: ?>
                                    <img src="images/hero.jpg" alt="Plantora Product">
                                <?php endif; ?>
                            </div>
                            <div class="cart-item-info">
                                <h3>
                                    <a href="product_details.php?id=<?php echo $product['product_id']; ?>"
                                        style="color: inherit; text-decoration: none;">
                                        <?php echo htmlspecialchars($product['product_name']); ?>
                                    </a>
                                </h3>
                                <p>
                                    ₹<?php echo number_format($product['price'], 2); ?>
                                </p>
                            </div>
                            <div class="cart-quantity">
                                <input type="number" name="quantity_display" value="<?php echo $product['quantity']; ?>" min="1"
                                    max="<?php echo $product['stock']; ?>" disabled>
                            </div>
                            <div class="cart-subtotal">
                                ₹<?php echo number_format($product['subtotal'], 2); ?>
                            </div>
                            <div>
                                <a href="cart.php?remove=<?php echo $product['product_id']; ?>" class="remove-btn"
                                    onclick="return confirm('Remove this product from your cart?');">
                                    Remove
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <div class="cart-actions">
                        <a href="products.php" class="continue-btn">
                            ← Continue Shopping
                        </a>
                        <a href="cart.php?clear=1" class="clear-cart"
                            onclick="return confirm('Are you sure you want to clear your cart?');">
                            Clear Cart
                        </a>
                    </div>
                </div>
                <div class="cart-summary">
                    <h2>
                        Cart Summary
                    </h2>
                    <div class="summary-row">
                        <span>
                            Items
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
                            ₹<?php echo number_format($grand_total, 2); ?>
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
                            ₹<?php echo number_format($grand_total, 2); ?>
                        </span>
                    </div>
                    <a href="checkout.php" class="checkout-btn">
                        Proceed to Checkout →
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </main>
</body>

</html>