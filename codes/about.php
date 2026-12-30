<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>About Us | Plantora</title>
<style>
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
    font-family: Arial, Helvetica, sans-serif;
    background: #f8faf8;
    color: #173d29;
}
.top-header {
    width: 100%;
    height: 72px;
    display: flex;
    align-items: center;
    padding: 0 4%;
    gap: 30px;
    background: #ffffff;
    border-bottom: 1px solid #eeeeee;
}
.brand {
    flex-shrink: 0;
}
.brand a {
    color: #126b3c;
    text-decoration: none;
    font-size: 27px;
    font-weight: 700;
    white-space: nowrap;
}
.main-nav {
    display: flex;
    align-items: center;
    gap: 28px;
    flex-shrink: 0;
}
.main-nav a {
    color: #111111;
    font-size: 15px;
    font-weight: 600;
    letter-spacing: 0.5px;
    text-decoration: none;
    white-space: nowrap;
    transition: 0.2s ease;
}
.main-nav a:hover {
    color: #126b3c;
}
.main-nav a.active {
    color: #126b3c;
}
.nav-search {
    flex: 1;
    max-width: 380px;
    min-width: 200px;
}
.nav-search form {
    width: 100%;
    height: 42px;
    display: flex;
    align-items: center;
    border: 1px solid #dddddd;
    border-radius: 25px;
    background: #f8faf8;
    overflow: hidden;
}
.nav-search input {
    flex: 1;
    min-width: 0;
    height: 100%;
    border: none;
    outline: none;
    background: transparent;
    padding: 0 16px;
    font-size: 14px;
}
.nav-search button {
    width: 48px;
    height: 100%;
    border: none;
    background: transparent;
    cursor: pointer;
    font-size: 17px;
}
.account-area {
    display: flex;
    align-items: center;
    gap: 18px;
    flex-shrink: 0;
    white-space: nowrap;
}
.account-area a,
.account-area span {
    font-size: 15px;
    font-weight: 600;
}
.account-area a {
    color: #126b3c;
    text-decoration: none;
}
.account-area a:hover {
    color: #0d5931;
}
.about-hero {
    width: 92%;
    height: 390px;
    margin: 30px auto;
    border-radius: 24px;
    overflow: hidden;
    position: relative;
    background-image:
        linear-gradient(
            90deg,
            rgba(13, 65, 38, 0.88),
            rgba(13, 65, 38, 0.30)
        ),
        url("images/plants.jpg");
    background-size: cover;
    background-position: center;
}
.about-hero-content {
    position: absolute;
    top: 50%;
    left: 65px;
    transform: translateY(-50%);
    color: white;
    max-width: 560px;
}
.about-small-title {
    font-size: 12px;
    letter-spacing: 3px;
    font-weight: 700;
    margin-bottom: 15px;
    opacity: 0.9;
}
.about-hero h1 {
    font-family: Georgia, "Times New Roman", serif;
    font-size: 52px;
    font-weight: 500;
    line-height: 1.15;
    margin-bottom: 18px;
}
.about-hero p {
    font-size: 16px;
    line-height: 1.7;
    opacity: 0.95;
}
.about-intro {
    width: 82%;
    max-width: 1100px;
    margin: 75px auto;
    text-align: center;
}
.about-intro .label {
    font-size: 12px;
    letter-spacing: 2px;
    color: #126b3c;
    font-weight: 700;
    margin-bottom: 12px;
}
.about-intro h2 {
    font-family: Georgia, "Times New Roman", serif;
    font-size: 38px;
    font-weight: 500;
    color: #173d29;
    margin-bottom: 20px;
}
.about-intro p {
    max-width: 850px;
    margin: auto;
    color: #68786e;
    font-size: 15px;
    line-height: 1.8;
}
.about-content {
    width: 88%;
    max-width: 1150px;
    margin: 0 auto 80px;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 60px;
    align-items: center;
}
.about-image {
    height: 420px;
    border-radius: 20px;
    overflow: hidden;
}
.about-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.about-text h2 {
    font-family: Georgia, "Times New Roman", serif;
    font-size: 36px;
    font-weight: 500;
    color: #173d29;
    margin-bottom: 18px;
}
.about-text p {
    font-size: 15px;
    line-height: 1.8;
    color: #68786e;
    margin-bottom: 15px;
}
.values-section {
    background: #edf5ef;
    padding: 75px 5%;
}
.values-header {
    text-align: center;
    margin-bottom: 45px;
}
.values-header .label {
    font-size: 12px;
    letter-spacing: 2px;
    color: #126b3c;
    font-weight: 700;
    margin-bottom: 10px;
}
.values-header h2 {
    font-family: Georgia, "Times New Roman", serif;
    font-size: 38px;
    font-weight: 500;
}
.values-grid {
    max-width: 1150px;
    margin: auto;
    display: grid;
    grid-template-columns:
        repeat(3, 1fr);
    gap: 25px;
}
.value-card {
    background: #ffffff;
    border: 1px solid #e0e9e2;
    border-radius: 16px;
    padding: 35px 28px;
    text-align: center;
    transition: 0.25s ease;
}
.value-card:hover {
    transform: translateY(-5px);
    box-shadow:
        0 12px 30px rgba(30, 70, 45, 0.09);
}
.value-icon {
    width: 65px;
    height: 65px;
    margin: 0 auto 20px;
    border-radius: 50%;
    background: #e5f2e8;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
}
.value-card h3 {
    font-size: 18px;
    margin-bottom: 12px;
    color: #173d29;
}
.value-card p {
    font-size: 13px;
    line-height: 1.7;
    color: #748078;
}
.why-section {
    width: 88%;
    max-width: 1150px;
    margin: 80px auto;
}
.why-section h2 {
    text-align: center;
    font-family: Georgia, "Times New Roman", serif;
    font-size: 38px;
    font-weight: 500;
    margin-bottom: 45px;
}
.why-grid {
    display: grid;
    grid-template-columns:
        repeat(4, 1fr);
    gap: 20px;
}
.why-item {
    text-align: center;
    padding: 20px;
}
.why-number {
    font-size: 30px;
    font-weight: 700;
    color: #126b3c;
    margin-bottom: 12px;
}
.why-item h3 {
    font-size: 16px;
    margin-bottom: 8px;
}
.why-item p {
    font-size: 13px;
    line-height: 1.6;
    color: #748078;
}
.about-cta {
    width: 88%;
    max-width: 1150px;
    margin: 0 auto 80px;
    padding: 60px 40px;
    border-radius: 22px;
    background: #126b3c;
    color: white;
    text-align: center;
}
.about-cta h2 {
    font-family: Georgia, "Times New Roman", serif;
    font-size: 38px;
    font-weight: 500;
    margin-bottom: 12px;
}
.about-cta p {
    font-size: 15px;
    opacity: 0.9;
    margin-bottom: 25px;
}
.shop-btn {
    display: inline-block;
    padding: 13px 28px;
    border-radius: 8px;
    background: white;
    color: #126b3c;
    text-decoration: none;
    font-size: 14px;
    font-weight: 700;
    transition: 0.2s ease;
}
.shop-btn:hover {
    transform: translateY(-2px);
    box-shadow:
        0 8px 20px rgba(0,0,0,0.15);
}
.site-footer {
    background: #123c27;
    color: white;
    padding: 45px 5% 25px;
}
.footer-content {
    max-width: 1150px;
    margin: auto;
    display: grid;
    grid-template-columns:
        2fr 1fr 1fr;
    gap: 50px;
}
.footer-brand h3 {
    font-size: 24px;
    margin-bottom: 12px;
}
.footer-brand p {
    font-size: 13px;
    line-height: 1.7;
    color: #c5d5ca;
    max-width: 380px;
}
.footer-column h4 {
    font-size: 14px;
    margin-bottom: 15px;
}
.footer-column a {
    display: block;
    color: #c5d5ca;
    text-decoration: none;
    font-size: 13px;
    margin-bottom: 10px;
}
.footer-column a:hover {
    color: white;
}
.footer-bottom {
    max-width: 1150px;
    margin: 35px auto 0;
    padding-top: 20px;
    border-top: 1px solid rgba(255,255,255,0.15);
    text-align: center;
    font-size: 12px;
    color: #b9cbbf;
}
@media (max-width: 900px) {
    .products-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    .about-content {
        grid-template-columns: 1fr;
    }
    .values-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    .why-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    .footer-content {
        grid-template-columns: 1fr 1fr;
    }
}
@media (max-width: 650px) {
    .top-header {
        height: auto;
        min-height: 72px;
        flex-wrap: wrap;
        padding: 15px 4%;
    }
    .nav-search {
        order: 3;
        flex-basis: 100%;
        max-width: none;
    }
    .about-hero {
        height: 320px;
    }
    .about-hero-content {
        left: 30px;
        right: 25px;
    }
    .about-hero h1 {
        font-size: 38px;
    }
    .values-grid {
        grid-template-columns: 1fr;
    }
    .why-grid {
        grid-template-columns: 1fr;
    }
    .footer-content {
        grid-template-columns: 1fr;
        gap: 30px;
    }
}
</style>
</head>
<body>
<header class="top-header">
    <div class="brand">
        <a href="index.php">
            🌿 Plantora
        </a>
    </div>
    <nav class="main-nav">
        <a href="index.php">
            HOME
        </a>
        <a href="about.php" class="active">
            ABOUT US
        </a>
    </nav>
    <div class="nav-search">
        <form action="products.php" method="GET">
            <input
                type="text"
                name="search"
                placeholder="Search plants, pots, seeds..."
            >
            <button type="submit">
                🔍
            </button>
        </form>
    </div>
    <div class="account-area">
        <?php if (isset($_SESSION['user_id'])): ?>
            <span>
                Hello,
                <?php
                echo htmlspecialchars(
                    $_SESSION['user_name']
                );
                ?>
            </span>
            <a href="cart.php">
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
<section class="about-hero">
    <div class="about-hero-content">
        <div class="about-small-title">
            ABOUT PLANTORA
        </div>
        <h1>
            Bringing nature closer to you.
        </h1>
        <p>
            Plantora is your online destination for
            plants, gardening essentials and everything
            you need to create a greener space.
        </p>
    </div>
</section>
<section class="about-intro">
    <div class="label">
        OUR STORY
    </div>
    <h2>
        Growing a greener tomorrow.
    </h2>
    <p>
        At Plantora, we believe that every space can
        become a little greener. Our goal is to make
        gardening simple, accessible and enjoyable by
        bringing plants and quality gardening products
        together in one convenient place.
    </p>
</section>
<section class="about-content">
    <div class="about-image">
        <img
            src="images/plants.jpg"
            alt="Plants at Plantora">
    </div>
    <div class="about-text">
        <h2>
            More than just a plant store.
        </h2>
        <p>
            Plantora is designed for everyone who loves
            plants — from beginners growing their first
            plant to experienced gardeners creating
            beautiful green spaces.
        </p>
        <p>
            We offer a wide range of plants, pots,
            soils, fertilisers, seeds, garden tools,
            watering products, pest control solutions
            and gardening decor.
        </p>
        <p>
            Our aim is to make finding the right
            gardening products easy while providing a
            smooth and enjoyable online shopping
            experience.
        </p>
    </div>
</section>
<section class="values-section">
    <div class="values-header">
        <div class="label">
            WHAT WE BELIEVE
        </div>
        <h2>
            Our values
        </h2>
    </div>
    <div class="values-grid">
        <div class="value-card">
            <div class="value-icon">
                🌱
            </div>
            <h3>
                Love for Nature
            </h3>
            <p>
                We believe plants make our surroundings
                healthier, happier and more beautiful.
            </p>
        </div>
        <div class="value-card">
            <div class="value-icon">
                ✨
            </div>
            <h3>
                Quality
            </h3>
            <p>
                We aim to provide useful and reliable
                gardening products for every plant lover.
            </p>
        </div>
        <div class="value-card">
            <div class="value-icon">
                🤝
            </div>
            <h3>
                Customer First
            </h3>
            <p>
                We focus on creating a simple,
                convenient and enjoyable shopping
                experience.
            </p>
        </div>
    </div>
</section>
<section class="why-section">
    <h2>
        Why choose Plantora?
    </h2>
    <div class="why-grid">
        <div class="why-item">
            <div class="why-number">
                01
            </div>
            <h3>
                Wide Selection
            </h3>
            <p>
                Plants and gardening essentials
                in one place.
            </p>
        </div>
        <div class="why-item">
            <div class="why-number">
                02
            </div>
            <h3>
                Easy Shopping
            </h3>
            <p>
                Browse products and place your order
                with ease.
            </p>
        </div>
        <div class="why-item">
            <div class="why-number">
                03
            </div>
            <h3>
                Secure Checkout
            </h3>
            <p>
                A simple checkout and payment process
                for your orders.
            </p>
        </div>
        <div class="why-item">
            <div class="why-number">
                04
            </div>
            <h3>
                Green Living
            </h3>
            <p>
                Helping more people bring nature
                into their everyday lives.
            </p>
        </div>
    </div>
</section>
<section class="about-cta">
    <h2>
        Ready to grow something beautiful?
    </h2>
    <p>
        Explore our collection and find something
        perfect for your green space.
    </p>
    <a
        href="products.php"
        class="shop-btn">
        Explore Products →
    </a>
</section>
<footer class="site-footer">
    <div class="footer-content">
        <div class="footer-brand">
            <h3>
                🌿 Plantora
            </h3>
            <p>
                Your online destination for plants,
                gardening essentials and everything
                you need to grow a greener space.
            </p>
        </div>
        <div class="footer-column">
            <h4>
                Quick Links
            </h4>
            <a href="index.php">
                Home
            </a>
            <a href="products.php">
                Products
            </a>
            <a href="about.php">
                About Us
            </a>
        </div>
        <div class="footer-column">
            <h4>
                Customer
            </h4>
            <a href="cart.php">
                Cart
            </a>
            <a href="login.php">
                Login
            </a>
            <a href="register.php">
                Register
            </a>
        </div>
    </div>
    <div class="footer-bottom">
        © <?php echo date("Y"); ?> Plantora.
        All Rights Reserved.
    </div>
</footer>
</body>
</html>