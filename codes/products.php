<?php
session_start();

require_once "includes/db.php";

/* =========================================================
   SEARCH + CATEGORY
========================================================= */

$category = isset($_GET['category'])
    ? trim($_GET['category'])
    : '';

$search = isset($_GET['search'])
    ? trim($_GET['search'])
    : '';


/* =========================================================
   CATEGORY ORDER
========================================================= */

$categoryOrder = "
    FIELD(
        LOWER(category),
        'plants',
        'pots',
        'pots & planters',
        'soils',
        'fertilizers',
        'seeds',
        'garden tools',
        'watering',
        'pest control',
        'gardening decor'
    )
";


/* =========================================================
   ACTIVE PRODUCT CONDITION

   Supports both:
   status = Active
   status = 1

   This makes products added from Admin appear here.
========================================================= */

$activeCondition = "
    (
        LOWER(CAST(status AS CHAR)) = 'active'
        OR CAST(status AS CHAR) = '1'
    )
";


/* =========================================================
   FETCH PRODUCTS
========================================================= */

if ($search !== '') {

    $searchTerm = "%" . $search . "%";

    $stmt = $conn->prepare("
        SELECT *
        FROM products

        WHERE $activeCondition

        AND (
            product_name LIKE ?
            OR category LIKE ?
            OR description LIKE ?
        )

        ORDER BY
            $categoryOrder,
            product_id DESC
    ");

    $stmt->bind_param(
        "sss",
        $searchTerm,
        $searchTerm,
        $searchTerm
    );

    $stmt->execute();

    $result = $stmt->get_result();

    $stmt->close();


} elseif ($category !== '') {

    $stmt = $conn->prepare("
        SELECT *
        FROM products

        WHERE $activeCondition

        AND LOWER(category) = LOWER(?)

        ORDER BY product_id DESC
    ");

    $stmt->bind_param(
        "s",
        $category
    );

    $stmt->execute();

    $result = $stmt->get_result();

    $stmt->close();


} else {

    $result = $conn->query("
        SELECT *
        FROM products

        WHERE $activeCondition

        ORDER BY
            $categoryOrder,
            product_id DESC
    ");
}

/* =========================================================
   CATEGORY LIST
   Load active categories from database
========================================================= */

$categories = [];

$categoryResult = $conn->query("
    SELECT category_name
    FROM categories
    WHERE status = 1
    ORDER BY category_name ASC
");

if ($categoryResult) {

    while ($cat = $categoryResult->fetch_assoc()) {

        $categories[] = $cat['category_name'];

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

<title>Shop | Plantora</title>


<style>

/* =========================================================
   RESET
========================================================= */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}


html,
body {
    width: 100%;
    overflow-x: hidden;
}


body {

    font-family:
        "Segoe UI",
        Arial,
        Helvetica,
        sans-serif;

    background: #f7faf7;

    color: #173d29;
}


/* =========================================================
   NAVIGATION
========================================================= */

.top-header {

    width: 100%;

    min-height: 74px;

    display: flex;

    align-items: center;

    gap: 28px;

    padding: 0 5%;

    background: #ffffff;

    border-bottom: 1px solid #e7ece8;

    position: sticky;

    top: 0;

    z-index: 100;
}


/* BRAND */

.brand {

    flex-shrink: 0;
}


.brand a {

    text-decoration: none;

    color: #126b3c;

    font-family:
        Georgia,
        "Times New Roman",
        serif;

    font-size: 29px;

    font-weight: 700;

    letter-spacing: -.5px;
}


.brand a span {

    font-size: 12px;

    display: block;

    letter-spacing: 2px;

    color: #799181;

    font-family: Arial, sans-serif;

    margin-left: 28px;

    margin-top: -4px;
}


/* NAVIGATION */

.main-nav {

    display: flex;

    align-items: center;

    gap: 25px;

    flex-shrink: 0;
}


.main-nav a {

    text-decoration: none;

    color: #33463a;

    font-size: 14px;

    font-weight: 600;

    transition: .2s;
}


.main-nav a:hover,
.main-nav a.active {

    color: #126b3c;
}


/* SEARCH */

.nav-search {

    flex: 1;

    max-width: 390px;

    margin-left: auto;
}


.nav-search form {

    height: 42px;

    display: flex;

    align-items: center;

    background: #f5f8f5;

    border: 1px solid #dfe7e1;

    border-radius: 24px;

    overflow: hidden;

    transition: .2s;
}


.nav-search form:focus-within {

    background: #ffffff;

    border-color: #3d7c57;

    box-shadow:
        0 0 0 3px
        rgba(61,124,87,.08);
}


.nav-search input {

    flex: 1;

    min-width: 0;

    height: 100%;

    border: none;

    outline: none;

    background: transparent;

    padding: 0 17px;

    font-size: 13px;
}


.nav-search button {

    width: 48px;

    height: 100%;

    border: none;

    background: transparent;

    cursor: pointer;

    font-size: 16px;
}


/* ACCOUNT */

.account-area {

    display: flex;

    align-items: center;

    gap: 17px;

    white-space: nowrap;
}


.account-area a,
.account-area span {

    text-decoration: none;

    color: #2f4236;

    font-size: 13px;

    font-weight: 600;
}


.account-area a:hover {

    color: #126b3c;
}


.cart-link {

    width: 38px;

    height: 38px;

    display: flex;

    align-items: center;

    justify-content: center;

    border-radius: 50%;

    background: #eef6f0;

    font-size: 17px !important;

    transition: .2s;
}


.cart-link:hover {

    background: #dcecdf;

    transform: translateY(-1px);
}


/* =========================================================
   HERO
========================================================= */

.products-hero {

    width: 92%;

    height: 330px;

    margin: 30px auto;

    position: relative;

    overflow: hidden;

    border-radius: 22px;

    background-image:

        linear-gradient(
            90deg,
            rgba(17,62,38,.88),
            rgba(17,62,38,.40),
            rgba(17,62,38,.05)
        ),

        url("images/products-banner.jpg");

    background-size: cover;

    background-position: center;
}


.products-hero-content {

    position: absolute;

    left: 65px;

    top: 50%;

    transform: translateY(-50%);

    max-width: 540px;

    color: white;
}


.hero-label {

    display: inline-block;

    padding: 7px 12px;

    border-radius: 20px;

    background:
        rgba(255,255,255,.15);

    border: 1px solid
        rgba(255,255,255,.25);

    font-size: 10px;

    letter-spacing: 2px;

    font-weight: 700;

    margin-bottom: 15px;
}


.products-hero h1 {

    font-family:
        Georgia,
        "Times New Roman",
        serif;

    font-size: 48px;

    line-height: 1.12;

    font-weight: 500;

    margin-bottom: 14px;
}


.products-hero p {

    font-size: 15px;

    line-height: 1.7;

    max-width: 480px;

    color: rgba(255,255,255,.92);
}


/* =========================================================
   SECTION HEADER
========================================================= */

.products-header {

    width: 92%;

    margin: 48px auto 22px;

    display: flex;

    justify-content: space-between;

    align-items: end;

    gap: 20px;
}


.header-left h2 {

    font-family:
        Georgia,
        "Times New Roman",
        serif;

    font-size: 31px;

    font-weight: 500;

    color: #173d29;
}


.header-left p {

    color: #7b8980;

    font-size: 13px;

    margin-top: 7px;
}


.product-count {

    color: #6f7e74;

    font-size: 13px;

    white-space: nowrap;
}


/* =========================================================
   CATEGORY FILTER
========================================================= */

.category-filter {

    width: 92%;

    margin: 0 auto 35px;

    display: flex;

    align-items: center;

    gap: 9px;

    flex-wrap: wrap;
}


.category-filter a {

    text-decoration: none;

    color: #4e6355;

    background: #ffffff;

    border: 1px solid #dce5de;

    padding: 9px 17px;

    border-radius: 25px;

    font-size: 12px;

    font-weight: 600;

    transition: .2s;
}


.category-filter a:hover {

    color: #126b3c;

    border-color: #126b3c;

    transform: translateY(-1px);
}


.category-filter a.active {

    color: white;

    background: #126b3c;

    border-color: #126b3c;

    box-shadow:
        0 4px 12px
        rgba(18,107,60,.18);
}


/* =========================================================
   PRODUCT GRID
========================================================= */

.products-grid {

    width: 92%;

    margin: 0 auto 80px;

    display: grid;

    grid-template-columns:
        repeat(4, minmax(0, 1fr));

    gap: 24px;
}


/* =========================================================
   PRODUCT CARD
========================================================= */

.product-card {

    background: white;

    border: 1px solid #e4ebe5;

    border-radius: 15px;

    overflow: hidden;

    position: relative;

    transition:
        transform .25s ease,
        box-shadow .25s ease;
}


.product-card:hover {

    transform: translateY(-6px);

    box-shadow:
        0 18px 38px
        rgba(28,73,46,.11);
}


/* =========================================================
   IMAGE
========================================================= */

.product-image {

    width: 100%;

    height: 245px;

    overflow: hidden;

    background: #edf3ee;

    position: relative;
}


.product-image img {

    width: 100%;

    height: 100%;

    display: block;

    object-fit: cover;

    transition:
        transform .45s ease;
}


.product-card:hover
.product-image img {

    transform: scale(1.07);
}


/* IMAGE OVERLAY */

.image-overlay {

    position: absolute;

    inset: 0;

    background:
        linear-gradient(
            to top,
            rgba(0,0,0,.12),
            transparent 40%
        );

    pointer-events: none;
}


/* =========================================================
   PRODUCT INFO
========================================================= */

.product-info {

    padding: 18px;
}


.product-category {

    color: #789181;

    font-size: 10px;

    font-weight: 700;

    text-transform: uppercase;

    letter-spacing: 1.2px;

    margin-bottom: 7px;
}


.product-name {

    color: #183d29;

    font-size: 17px;

    font-weight: 700;

    line-height: 1.3;

    min-height: 44px;

    margin-bottom: 7px;
}


.product-description {

    color: #7b8780;

    font-size: 12px;

    line-height: 1.5;

    height: 37px;

    overflow: hidden;

    margin-bottom: 17px;
}


/* =========================================================
   PRICE + BUTTON
========================================================= */

.product-bottom {

    display: flex;

    justify-content: space-between;

    align-items: center;

    gap: 10px;
}


.product-price {

    color: #126b3c;

    font-size: 20px;

    font-weight: 750;
}


.product-quantity {

    color: #89948d;

    font-size: 11px;

    margin-top: 4px;
}


.view-product {

    display: inline-flex;

    align-items: center;

    justify-content: center;

    padding: 9px 13px;

    border-radius: 7px;

    background: #126b3c;

    color: white;

    text-decoration: none;

    font-size: 11px;

    font-weight: 700;

    transition: .2s;
}


.view-product:hover {

    background: #0d5931;

    transform: translateY(-1px);
}


/* =========================================================
   STOCK
========================================================= */

.stock {

    margin-top: 12px;

    padding-top: 10px;

    border-top: 1px solid #edf1ed;

    font-size: 11px;

    font-weight: 600;
}


.stock.available {

    color: #2b7949;
}


.stock.low {

    color: #d48a20;
}


.stock.out {

    color: #c74444;
}


/* =========================================================
   NO PRODUCTS
========================================================= */

.no-products {

    width: 92%;

    margin: 20px auto 80px;

    background: white;

    border: 1px solid #e4ebe5;

    border-radius: 15px;

    padding: 75px 20px;

    text-align: center;
}


.no-products-icon {

    font-size: 45px;

    margin-bottom: 15px;
}


.no-products h3 {

    color: #294535;

    font-family:
        Georgia,
        "Times New Roman",
        serif;

    font-size: 24px;

    margin-bottom: 8px;
}


.no-products p {

    color: #7b8780;

    font-size: 13px;
}


/* =========================================================
   FOOTER
========================================================= */

footer {

    background: #173d29;

    color: white;

    padding: 35px 5%;

    text-align: center;
}


footer .footer-logo {

    font-family:
        Georgia,
        serif;

    font-size: 24px;

    margin-bottom: 7px;
}


footer p {

    color: #c4d3c8;

    font-size: 12px;
}


/* =========================================================
   RESPONSIVE
========================================================= */

@media(max-width: 1100px) {

    .products-grid {

        grid-template-columns:
            repeat(3, minmax(0, 1fr));
    }

    .top-header {

        gap: 18px;
    }

    .main-nav {

        gap: 16px;
    }
}


@media(max-width: 850px) {

    .top-header {

        flex-wrap: wrap;

        padding: 14px 4%;
    }

    .nav-search {

        order: 5;

        flex-basis: 100%;

        max-width: none;

        margin-left: 0;
    }

    .products-grid {

        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }

    .products-hero-content {

        left: 40px;

        right: 30px;
    }

    .products-hero h1 {

        font-size: 40px;
    }
}


@media(max-width: 600px) {

    .main-nav {

        gap: 12px;
    }

    .main-nav a {

        font-size: 12px;
    }

    .account-area {

        margin-left: auto;

        gap: 9px;
    }

    .account-area span {

        display: none;
    }

    .products-hero {

        width: 94%;

        height: 280px;
    }

    .products-hero-content {

        left: 27px;

        right: 20px;
    }

    .products-hero h1 {

        font-size: 34px;
    }

    .products-header {

        width: 94%;

        display: block;
    }

    .product-count {

        display: block;

        margin-top: 8px;
    }

    .category-filter {

        width: 94%;
    }

    .products-grid {

        width: 94%;

        grid-template-columns: 1fr;

        gap: 18px;
    }

    .product-image {

        height: 260px;
    }
}


</style>

</head>


<body>


<!-- =====================================================
     NAVIGATION
===================================================== -->

<header class="top-header">


    <!-- BRAND -->

    <div class="brand">

        <a href="index.php">
            🌿 Plantora
        </a>

    </div>


    <!-- NAV -->

    <nav class="main-nav">

        <a href="index.php">
            HOME
        </a>

        <a
            href="products.php"
            class="active"
        >
            SHOP
        </a>

        <a href="about.php">
            ABOUT US
        </a>

    </nav>


    <!-- SEARCH -->

    <div class="nav-search">

        <form
            action="products.php"
            method="GET"
        >

            <input
                type="text"
                name="search"
                placeholder="Search plants, pots, seeds..."
                value="<?php
                    echo htmlspecialchars($search);
                ?>"
            >

            <button type="submit">
                🔍
            </button>

        </form>

    </div>


    <!-- ACCOUNT -->

    <div class="account-area">


        <?php if (
            isset($_SESSION['user_id'])
        ): ?>

            <span>
                Hello,
                <?php
                echo htmlspecialchars(
                    $_SESSION['user_name']
                );
                ?>
            </span>


            <a
                href="cart.php"
                class="cart-link"
            >
                🛒
            </a>


            <a href="logout.php">
                Logout
            </a>


        <?php else: ?>

            <a href="login.php">
                Login
            </a>

            <a href="register.php">
                Register
            </a>

        <?php endif; ?>


    </div>


</header>


<!-- =====================================================
     HERO
===================================================== -->

<section class="products-hero">


    <div class="products-hero-content">


        <div class="hero-label">
            PLANTORA COLLECTION
        </div>


        <h1>
            Everything your garden needs.
        </h1>


        <p>
            Discover beautiful plants, stylish pots,
            quality seeds and everything you need
            to create your perfect green space.
        </p>


    </div>


</section>


<!-- =====================================================
     HEADER
===================================================== -->

<div class="products-header">


    <div class="header-left">

        <h2>

            <?php

            if ($search !== '') {

                echo "Search Results";

            } elseif ($category !== '') {

                echo htmlspecialchars(
                    $category
                );

            } else {

                echo "All Products";
            }

            ?>

        </h2>


        <p>
            Choose something beautiful
            for your garden.
        </p>

    </div>


    <div class="product-count">

        <?php

        if ($result) {

            echo $result->num_rows;

        } else {

            echo 0;
        }

        ?>

        products available

    </div>


</div>


<!-- =====================================================
     CATEGORY FILTER
===================================================== -->

<div class="category-filter">


    <a
        href="products.php"
        class="<?php
            echo $category === ''
                ? 'active'
                : '';
        ?>"
    >
        All Products
    </a>


    <?php foreach (
        $categories as $cat
    ): ?>

        <a
            href="products.php?category=<?php
                echo urlencode($cat);
            ?>"
            class="<?php
                echo strtolower($category)
                    === strtolower($cat)
                    ? 'active'
                    : '';
            ?>"
        >

            <?php
            echo htmlspecialchars($cat);
            ?>

        </a>

    <?php endforeach; ?>


</div>


<!-- =====================================================
     PRODUCTS
===================================================== -->

<?php if (
    $result &&
    $result->num_rows > 0
): ?>


    <div class="products-grid">


        <?php while (
            $product =
            $result->fetch_assoc()
        ): ?>


            <div class="product-card">


                <!-- IMAGE -->

                <a
                    href="product_details.php?id=<?php
                        echo $product['product_id'];
                    ?>"
                >

                    <div class="product-image">


                        <?php

                        $imageFile =
                            trim(
                                $product['image'] ?? ''
                            );

                        $imagePath =
                            "images/" .
                            $imageFile;

                        ?>


                        <?php if (
                            $imageFile !== '' &&
                            file_exists($imagePath)
                        ): ?>

                            <img
                                src="<?php
                                    echo htmlspecialchars(
                                        $imagePath
                                    );
                                ?>"
                                alt="<?php
                                    echo htmlspecialchars(
                                        $product[
                                            'product_name'
                                        ]
                                    );
                                ?>"
                            >

                        <?php else: ?>

                            <img
                                src="images/plants.jpg"
                                alt="Plantora"
                            >

                        <?php endif; ?>


                        <div
                            class="image-overlay"
                        ></div>


                    </div>

                </a>


                <!-- INFO -->

                <div class="product-info">


                    <div class="product-category">

                        <?php
                        echo htmlspecialchars(
                            $product['category']
                        );
                        ?>

                    </div>


                    <div class="product-name">

                        <?php
                        echo htmlspecialchars(
                            $product['product_name']
                        );
                        ?>

                    </div>


                    <div class="product-description">

                        <?php

                        $description =
                            trim(
                                $product[
                                    'description'
                                ] ?? ''
                            );

                        echo htmlspecialchars(
                            $description !== ''
                                ? $description
                                : 'Quality gardening product from Plantora.'
                        );

                        ?>

                    </div>


                    <!-- PRICE -->

                    <div class="product-bottom">


                        <div>

                            <div class="product-price">

                                ₹<?php

                                echo number_format(
                                    (float)
                                    $product['price'],
                                    2
                                );

                                ?>

                            </div>


                            <?php if (
                                isset(
                                    $product['quantity']
                                )
                            ): ?>

                                <div class="product-quantity">

                                    Quantity:
                                    <?php
                                    echo htmlspecialchars(
                                        $product[
                                            'quantity'
                                        ]
                                    );
                                    ?>

                                </div>

                            <?php endif; ?>


                        </div>


                        <a
                            href="product_details.php?id=<?php
                                echo $product[
                                    'product_id'
                                ];
                            ?>"
                            class="view-product"
                        >
                            View Product →
                        </a>


                    </div>


                    <!-- STOCK -->

                    <?php

                    $stock =
                        intval(
                            $product['stock'] ?? 0
                        );

                    if ($stock <= 0) {

                        $stockClass = "out";

                    } elseif ($stock <= 5) {

                        $stockClass = "low";

                    } else {

                        $stockClass = "available";
                    }

                    ?>


                    <div
                        class="stock <?php
                            echo $stockClass;
                        ?>"
                    >


                        <?php if (
                            $stock <= 0
                        ): ?>

                            ✕ Out of stock

                        <?php elseif (
                            $stock <= 5
                        ): ?>

                            ⚠ Only
                            <?php
                            echo $stock;
                            ?>
                            left

                        <?php else: ?>

                            ✓
                            <?php
                            echo $stock;
                            ?>
                            available

                        <?php endif; ?>


                    </div>


                </div>


            </div>


        <?php endwhile; ?>


    </div>


<?php else: ?>


    <!-- NO PRODUCTS -->

    <div class="no-products">


        <div class="no-products-icon">
            🌱
        </div>


        <h3>
            No products found
        </h3>


        <p>
            Try another category or search
            for a different product.
        </p>


    </div>


<?php endif; ?>


<!-- =====================================================
     FOOTER
===================================================== -->

<footer>

    <div class="footer-logo">
        🌿 Plantora
    </div>

    <p>
        Grow your space. Grow your happiness.
    </p>

</footer>


</body>

</html>