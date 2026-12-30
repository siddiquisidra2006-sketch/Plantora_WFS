<?php
session_start();
require_once "includes/db.php";

/* Load active categories from database */
$categories = [];
$categoryResult = $conn->query("
    SELECT category_name
    FROM categories
    WHERE status = 1
    ORDER BY category_id ASC
");

if ($categoryResult) {
    while ($cat = $categoryResult->fetch_assoc()) {
        $categories[] = $cat['category_name'];
    }
}

/* Category image mapping */
function getCategoryImage($category) {
    $key = strtolower(trim($category));

    $images = [
        'plants' => 'plants.jpg',
        'indoor plants' => 'plants.jpg',
        'pots' => 'pots.jpg',
        'pots & planters' => 'pots.jpg',
        'soils' => 'soils.jpg',
        'fertilizers' => 'fertilizers.jpg',
        'fertilisers' => 'fertilizers.jpg',
        'seeds' => 'seeds.jpg',
        'garden tools' => 'tools.jpg',
        'tools' => 'tools.jpg',
        'watering' => 'watering.jpg',
        'pest control' => 'pest.jpg',
        'pest' => 'pest.jpg',
        'gardening decor' => 'decor.jpg',
        'decor items' => 'decor.jpg',
        'decor' => 'decor.jpg'
    ];

    return $images[$key] ?? 'plants.jpg';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Plantora | Online Nursery Shopping</title>
    <link rel="stylesheet" href="CSS/style.css">


    <style>
/* =========================================================
   DATABASE CATEGORY DROPDOWN
========================================================= */
.category-dropdown {
    position: relative;
}

.category-menu-link {
    display: block;
    padding: 8px 0;
}

.category-dropdown-menu {
    display: none;
    position: absolute;
    top: 100%;
    left: 50%;
    transform: translateX(-50%);
    min-width: 210px;
    max-height: 360px;
    overflow-y: auto;
    background: #ffffff;
    border: 1px solid #e1e8e2;
    border-radius: 10px;
    box-shadow: 0 12px 30px rgba(0,0,0,.12);
    padding: 8px;
    z-index: 200;
}

.category-dropdown:hover .category-dropdown-menu {
    display: block;
}

.category-dropdown-menu a {
    display: block;
    padding: 10px 12px;
    border-radius: 7px;
    color: #33463a;
    text-decoration: none;
    font-size: 13px;
    white-space: nowrap;
}

.category-dropdown-menu a:hover {
    background: #f1f7f2;
    color: #126b3c;
}

@media (max-width: 650px) {
    .category-dropdown-menu {
        left: 0;
        transform: none;
    }
}
    </style>

</head>
<body>

<?php include("includes/navbar.php"); ?>


<!-- =========================
     HERO
========================= -->

<section class="hero-banner">

    <div class="hero-overlay">

        <div class="hero-text">

            <p class="hero-label">
                WELCOME TO PLANTORA
            </p>

            <h1>
                Bring <span>Life</span><br>
                To Your Space
            </h1>

            <p>
                Discover beautiful plants, pots, seeds,
                fertilizers and everything you need to
                create your perfect green space.
            </p>

            <a href="products.php" class="shop-button">
                SHOP NOW →
            </a>

        </div>

    </div>

</section>


<!-- =========================
     BREADCRUMB
========================= -->

<div class="breadcrumb">

    <a href="index.php">Home</a>

    <span>/</span>

    <span>Plants</span>

</div>


<!-- =========================
     CATEGORY SECTION
========================= -->

<section class="category-section">

    <div class="section-heading">

        <p>
            EXPLORE OUR COLLECTION
        </p>

        <h2>
            Shop By Category
        </h2>

    </div>


    <div class="category-container">

        <?php foreach ($categories as $cat): ?>

            <a href="products.php?category=<?php echo urlencode($cat); ?>"
               class="category-item">

                <div class="category-image">
                    <img
                        src="images/<?php echo htmlspecialchars(getCategoryImage($cat)); ?>"
                        alt="<?php echo htmlspecialchars($cat); ?>"
                    >
                </div>

                <h3><?php echo htmlspecialchars($cat); ?></h3>

            </a>

        <?php endforeach; ?>

    </div>

</section>


<!-- =========================
     POPULAR PRODUCTS
========================= -->

<section class="popular-products">

    <div class="products-heading">

        <div>
            <span>OUR FAVOURITES</span>

            <h2>Popular Plants</h2>
        </div>

        <a href="products.php" class="view-all">
            View All Products →
        </a>

    </div>


    <div class="product-grid">


        <!-- PRODUCT 1 -->

        <div class="product-card">

            <div class="product-image">

                <img src="images/plants.jpg" alt="Indoor Plant">

                <span class="product-badge">
                    BEST SELLER
                </span>

            </div>

            <div class="product-info">

                <p class="product-category">
                    Indoor Plants
                </p>

                <h3>
                    Green Indoor Plant
                </h3>

                <div class="rating">
                    ★★★★★
                    <span>(24)</span>
                </div>

                <div class="product-bottom">

                    <strong>₹299</strong>

                    <button type="button"
                            class="add-cart">
                        Add to Cart
                    </button>

                </div>

            </div>

        </div>



        <!-- PRODUCT 2 -->

        <div class="product-card">

            <div class="product-image">

                <img src="images/pots.jpg" alt="Plant Pot">

                <span class="product-badge">
                    POPULAR
                </span>

            </div>

            <div class="product-info">

                <p class="product-category">
                    Pots & Planters
                </p>

                <h3>
                    Ceramic Plant Pot
                </h3>

                <div class="rating">
                    ★★★★★
                    <span>(18)</span>
                </div>

                <div class="product-bottom">

                    <strong>₹399</strong>

                    <button type="button"
                            class="add-cart">
                        Add to Cart
                    </button>

                </div>

            </div>

        </div>



        <!-- PRODUCT 3 -->

        <div class="product-card">

            <div class="product-image">

                <img src="images/seeds.jpg" alt="Flower Seeds">

            </div>

            <div class="product-info">

                <p class="product-category">
                    Seeds
                </p>

                <h3>
                    Flower Seeds Pack
                </h3>

                <div class="rating">
                    ★★★★★
                    <span>(31)</span>
                </div>

                <div class="product-bottom">

                    <strong>₹149</strong>

                    <button type="button"
                            class="add-cart">
                        Add to Cart
                    </button>

                </div>

            </div>

        </div>



        <!-- PRODUCT 4 -->

        <div class="product-card">

            <div class="product-image">

                <img src="images/fertilizers.jpg"
                     alt="Plant Fertilizer">

                <span class="product-badge">
                    NEW
                </span>

            </div>

            <div class="product-info">

                <p class="product-category">
                    Plant Care
                </p>

                <h3>
                    Organic Plant Fertilizer
                </h3>

                <div class="rating">
                    ★★★★★
                    <span>(12)</span>
                </div>

                <div class="product-bottom">

                    <strong>₹249</strong>

                    <button type="button"
                            class="add-cart">
                        Add to Cart
                    </button>

                </div>

            </div>

        </div>


    </div>

</section>
<!-- =========================
     WHY PLANTORA
========================= -->

<section class="why-plantora">

    <div class="why-header">

        <div class="why-title">

            <span class="why-tag">
                WHY PLANTORA
            </span>

            <h2>
                Growing More Than<br>
                <em>Just Plants.</em>
            </h2>

        </div>


        <div class="why-intro">

            <p>
                We make gardening simple, beautiful and accessible.
                From your first plant to your dream garden, Plantora
                provides everything you need to grow with confidence.
            </p>

            <a href="products.php" class="why-link">
                Explore Our Collection
                <span>→</span>
            </a>

        </div>

    </div>



    <!-- FEATURES -->

    <div class="why-features">


        <!-- CARD 1 -->

        <div class="feature-card">

            <div class="feature-number">
                01
            </div>

            <div class="feature-icon">
                🌱
            </div>

            <h3>
                Healthy Plants
            </h3>

            <p>
                Carefully selected plants that are
                ready to bring life into your home.
            </p>

        </div>



        <!-- CARD 2 -->

        <div class="feature-card">

            <div class="feature-number">
                02
            </div>

            <div class="feature-icon">
                🪴
            </div>

            <h3>
                Everything You Need
            </h3>

            <p>
                Plants, pots, seeds, soil, fertilizers
                and gardening essentials in one place.
            </p>

        </div>



        <!-- CARD 3 -->

        <div class="feature-card">

            <div class="feature-number">
                03
            </div>

            <div class="feature-icon">
                🚚
            </div>

            <h3>
                Safe Delivery
            </h3>

            <p>
                Your gardening products are packed
                carefully and delivered to your doorstep.
            </p>

        </div>



        <!-- CARD 4 -->

        <div class="feature-card">

            <div class="feature-number">
                04
            </div>

            <div class="feature-icon">
                💚
            </div>

            <h3>
                Plant Care Support
            </h3>

            <p>
                Helpful products and guidance to keep
                your plants healthy and growing.
            </p>

        </div>


    </div>



    <!-- STATS -->

    <div class="plantora-stats">

        <div class="stat">

            <strong>100+</strong>

            <span>Plant Varieties</span>

        </div>


        <div class="stat-divider"></div>


        <div class="stat">

            <strong>50+</strong>

            <span>Gardening Products</span>

        </div>


        <div class="stat-divider"></div>


        <div class="stat">

            <strong>100%</strong>

            <span>Garden Love</span>

        </div>


        <div class="stat-divider"></div>


        <div class="stat">

            <strong>24/7</strong>

            <span>Online Shopping</span>

        </div>

    </div>

</section>

<!-- =========================
     FOOTER
========================= -->

<footer class="plantora-footer">

    <div>

        <h2>
            🌿 Plantora
        </h2>

        <p>
            Bringing nature closer to your home.
        </p>

    </div>


    <div>

        <h3>
            Quick Links
        </h3>

        <a href="index.php">Home</a>

        <a href="products.php">Products</a>

        <a href="about.php">About Us</a>

        <a href="contact.php">Contact</a>

    </div>


    <div>

        <h3>
            Customer Service
        </h3>

        <p>Easy Ordering</p>

        <p>Secure Payment</p>

        <p>Fast Delivery</p>

    </div>


    <div>

        <h3>
            Plantora
        </h3>

        <p>
            Grow green. Live better.
        </p>

    </div>

</footer>


<div class="copyright">

    © 2026 Plantora | All Rights Reserved

</div>


</body>

</html>
