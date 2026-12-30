<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/db.php";

$navbar_categories = [];

$navbarCategoryResult = $conn->query("
    SELECT category_name
    FROM categories
    WHERE status = 1
    ORDER BY category_id ASC
");

if ($navbarCategoryResult) {
    while ($cat = $navbarCategoryResult->fetch_assoc()) {
        $navbar_categories[] = $cat['category_name'];
    }
}

?>

<header class="top-header">

    <!-- LOGO -->
    <div class="brand">
        <a href="index.php">🌿 Plantora</a>
    </div>


    <!-- NAVIGATION -->
    <nav class="main-nav">

        <a href="index.php">HOME</a>

        <a href="products.php">PRODUCTS</a>

        <a href="about.php">ABOUT US</a>


        <!-- CATEGORIES -->
        <div class="category-dropdown">

            <a href="products.php" class="category-menu-link">
                CATEGORIES ▾
            </a>

            <div class="category-dropdown-menu">

                <?php foreach ($navbar_categories as $cat): ?>

                    <a href="products.php?category=<?php echo urlencode($cat); ?>">
                        <?php echo htmlspecialchars($cat); ?>
                    </a>

                <?php endforeach; ?>

            </div>

        </div>

    </nav>


    <!-- SEARCH -->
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


    <!-- ACCOUNT -->
    <div class="account-area">

        <?php if (isset($_SESSION['user_id'])): ?>

            <!-- PROFILE DROPDOWN -->
            <div class="profile-dropdown">

                <button type="button" class="profile-btn">

                    <span class="profile-icon-small">
                        👤
                    </span>

                    <span>
                        <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                    </span>

                    <span class="profile-arrow">
                        ▾
                    </span>

                </button>


                <!-- ONLY ONE PROFILE MENU -->
                <div class="profile-menu">

                    <!-- PROFILE HEADER -->
                    <div class="profile-header">

                        <div class="profile-icon">
                            👤
                        </div>

                        <div class="profile-user-info">

                            <strong>
                                <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                            </strong>

                            <small>
                                <?php echo htmlspecialchars($_SESSION['user_email']); ?>
                            </small>

                        </div>

                    </div>


                    <!-- CUSTOMER OPTIONS -->
                    <?php if (
                        isset($_SESSION['user_role']) &&
                        $_SESSION['user_role'] === 'Customer'
                    ): ?>

                        <a href="my_profile.php">
                            👤 My Profile
                        </a>

                        <a href="my_orders.php">
                            📦 My Orders
                        </a>

                        <a href="cart.php">
                            🛒 My Cart
                        </a>

                    <?php endif; ?>


                    <!-- LOGOUT -->
                    <a href="logout.php" class="logout-link">
                        🚪 Logout
                    </a>

                </div>

            </div>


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


<style>

/* =====================================================
   PROFILE DROPDOWN
===================================================== */

.profile-dropdown {
    position: relative;
    display: inline-block;
    z-index: 99999;
}


/* PROFILE BUTTON */

.profile-btn {
    border: none;
    background: transparent;
    cursor: pointer;

    display: flex;
    align-items: center;
    gap: 6px;

    padding: 8px 5px;

    color: #222222;

    font-size: 15px;
    font-family: Arial, Helvetica, sans-serif;
    font-weight: 600;

    white-space: nowrap;
}

.profile-btn:hover {
    color: #126b3c;
}


/* SMALL USER ICON */

.profile-icon-small {
    font-size: 16px;
}


/* ARROW */

.profile-arrow {
    font-size: 12px;
}


/* =====================================================
   PROFILE MENU
===================================================== */

.profile-menu {
    display: none;

    position: absolute;

    top: calc(100% + 8px);
    right: 0;

    width: 260px;

    background: #ffffff;

    border: 1px solid #e5e5e5;

    border-radius: 12px;

    box-shadow: 0 10px 30px rgba(0,0,0,0.15);

    overflow: hidden;

    z-index: 999999;
}


/* SHOW PROFILE MENU */

.profile-dropdown:hover .profile-menu {
    display: block;
}


/* =====================================================
   PROFILE HEADER
===================================================== */

.profile-header {

    display: flex;

    align-items: center;

    gap: 12px;

    padding: 16px;

    background: #f7faf7;

    border-bottom: 1px solid #eeeeee;
}


/* PROFILE CIRCLE */

.profile-icon {

    width: 42px;
    height: 42px;

    border-radius: 50%;

    background: #126b3c;

    color: #ffffff;

    display: flex;

    align-items: center;
    justify-content: center;

    font-size: 20px;

    flex-shrink: 0;
}


/* USER INFORMATION */

.profile-user-info {
    min-width: 0;
}

.profile-user-info strong {

    display: block;

    color: #222222;

    font-size: 14px;

    margin-bottom: 4px;
}

.profile-user-info small {

    display: block;

    color: #777777;

    font-size: 12px;

    max-width: 175px;

    overflow: hidden;

    text-overflow: ellipsis;

    white-space: nowrap;
}


/* =====================================================
   PROFILE LINKS
===================================================== */

.profile-menu a {

    display: block;

    padding: 13px 16px;

    color: #333333;

    background: #ffffff;

    text-decoration: none;

    font-size: 14px;

    font-family: Arial, Helvetica, sans-serif;

    font-weight: 500;

    border-bottom: 1px solid #f1f1f1;
}


.profile-menu a:hover {

    background: #f3f8f4;

    color: #126b3c;
}


/* =====================================================
   LOGOUT
===================================================== */

.profile-menu .logout-link {

    color: #c62828;

    border-bottom: none;
}


.profile-menu .logout-link:hover {

    background: #fff1f1;

    color: #b71c1c;
}


/* =====================================================
   IMPORTANT NAVBAR LAYER
===================================================== */

.top-header {

    position: relative;

    z-index: 10000;

    overflow: visible !important;
}


/* =====================================================
   PROFILE DROPDOWN MUST STAY ABOVE HERO
===================================================== */

.account-area {

    position: relative;

    z-index: 10001;
}

</style>