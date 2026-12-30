<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include("includes/db.php");
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: products.php");
    exit();
}
$product_id = (int) $_GET['id'];
$stmt = $conn->prepare(
    "SELECT * FROM products
     WHERE product_id = ?
     AND status = 'Active'"
);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows == 0) {
    header("Location: products.php");
    exit();
}
$product = $result->fetch_assoc();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?php echo htmlspecialchars($product['product_name']); ?> | Plantora
    </title>
    <link rel="stylesheet" href="CSS/style.css">
    <style>
        .product-details-page {
            width: 92%;
            max-width: 1200px;
            margin: 50px auto;
        }

        .product-details-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 60px;
            align-items: center;
        }

        .product-details-image {
            width: 100%;
            height: 500px;
            border-radius: 20px;
            overflow: hidden;
            background: #f5f7f5;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .product-details-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s ease;
        }

        .product-details-image img:hover {
            transform: scale(1.05);
        }

        .product-details-info {
            padding: 10px;
        }

        .product-category {
            display: inline-block;
            color: #126b3c;
            font-size: 14px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 12px;
        }

        .product-details-info h1 {
            font-size: 38px;
            line-height: 1.2;
            margin: 0 0 18px;
            color: #222222;
        }

        .product-price {
            font-size: 30px;
            font-weight: 700;
            color: #126b3c;
            margin-bottom: 20px;
        }

        .product-description {
            color: #555555;
            font-size: 16px;
            line-height: 1.7;
            margin-bottom: 25px;
        }

        .product-stock {
            margin-bottom: 25px;
            font-size: 15px;
            font-weight: 600;
        }

        .stock-available {
            color: #126b3c;
        }

        .stock-out {
            color: #d62828;
        }

        .quantity-section {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
        }

        .quantity-section label {
            font-weight: 600;
            color: #333333;
        }

        .quantity-input {
            width: 70px;
            height: 42px;
            border: 1px solid #dddddd;
            border-radius: 8px;
            text-align: center;
            font-size: 16px;
            outline: none;
        }

        .quantity-input:focus {
            border-color: #126b3c;
        }

        .add-cart-btn {
            display: inline-block;
            padding: 14px 30px;
            background: #126b3c;
            color: #ffffff;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: background 0.3s ease,
                transform 0.2s ease;
        }

        .add-cart-btn:hover {
            background: #0d512d;
            transform: translateY(-2px);
        }

        .add-cart-btn:disabled {
            background: #aaaaaa;
            cursor: not-allowed;
            transform: none;
        }

        .back-products {
            display: inline-block;
            margin-top: 25px;
            color: #126b3c;
            text-decoration: none;
            font-weight: 600;
        }

        .back-products:hover {
            text-decoration: underline;
        }

        @media (max-width: 768px) {
            .product-details-container {
                grid-template-columns: 1fr;
                gap: 30px;
            }

            .product-details-image {
                height: 380px;
            }

            .product-details-info h1 {
                font-size: 30px;
            }

            .product-price {
                font-size: 26px;
            }
        }
    </style>
</head>

<body>
    <?php
    include("includes/navbar.php");
    ?>
    <main class="product-details-page">
        <div class="product-details-container">
            <div class="product-details-image">
                <?php if (!empty($product['image'])): ?>
                    <img src="images/<?php echo htmlspecialchars($product['image']); ?>"
                        alt="<?php echo htmlspecialchars($product['product_name']); ?>">
                <?php else: ?>
                    <img src="images/hero.jpg" alt="Plantora Product">
                <?php endif; ?>
            </div>
            <div class="product-details-info">
                <span class="product-category">
                    <?php echo htmlspecialchars($product['category']); ?>
                </span>
                <h1>
                    <?php echo htmlspecialchars($product['product_name']); ?>
                </h1>
                <div class="product-price">
                    ₹<?php echo number_format($product['price'], 2); ?>
                </div>
                <p class="product-quantity">
                    Quantity:
                    <?php echo htmlspecialchars($product['quantity']); ?>
                </p>
                <div class="product-description">
                    <?php
                    if (!empty($product['description'])) {
                        echo nl2br(
                            htmlspecialchars($product['description'])
                        );
                    } else {
                        echo "No description available for this product.";
                    }
                    ?>
                </div>
                <div class="product-stock">
                    <?php if ($product['stock'] > 0): ?>
                        <span class="stock-available">
                            ✓ <?php echo $product['stock']; ?> items available
                        </span>
                    <?php else: ?>
                        <span class="stock-out">
                            ✕ Out of Stock
                        </span>
                    <?php endif; ?>
                </div>
                <?php if ($product['stock'] > 0): ?>
                    <form action="cart.php" method="POST">
                        <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                        <div class="quantity-section">
                            <label for="quantity">
                                Quantity:
                            </label>
                            <input type="number" id="quantity" name="quantity" class="quantity-input" value="1" min="1"
                                max="<?php echo $product['stock']; ?>" required>
                        </div>
                        <button type="submit" name="add_to_cart" class="add-cart-btn">
                            🛒 Add to Cart
                        </button>
                    </form>
                <?php else: ?>
                    <button type="button" class="add-cart-btn" disabled>
                        Out of Stock
                    </button>
                <?php endif; ?>
                <br>
                <a href="products.php" class="back-products">
                    ← Continue Shopping
                </a>
            </div>
        </div>
    </main>
</body>

</html>