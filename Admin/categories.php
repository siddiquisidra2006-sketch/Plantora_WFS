<?php
session_start();
require_once "../includes/db.php";

/* =========================
   ADMIN LOGIN CHECK
========================= */
if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] !== "Admin") {
    header("Location: ../login.php");
    exit();
}

$message = "";
$error = "";

/* =========================
   CATEGORY IMAGE UPLOAD
========================= */
$upload_dir = __DIR__ . "/../images/categories/";
$upload_url = "../images/categories/";

if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

function uploadCategoryImage($file, $upload_dir) {
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ["success" => true, "filename" => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ["success" => false, "error" => "There was a problem uploading the image."];
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        return ["success" => false, "error" => "Image size must be 5 MB or less."];
    }

    $allowed = ["jpg", "jpeg", "png", "webp"];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed, true)) {
        return ["success" => false, "error" => "Only JPG, JPEG, PNG and WEBP images are allowed."];
    }

    $check = @getimagesize($file['tmp_name']);
    if ($check === false) {
        return ["success" => false, "error" => "Please select a valid image file."];
    }

    $filename = "category_" . time() . "_" . bin2hex(random_bytes(5)) . "." . $ext;

    if (!move_uploaded_file($file['tmp_name'], $upload_dir . $filename)) {
        return ["success" => false, "error" => "Unable to save the uploaded image."];
    }

    return ["success" => true, "filename" => $filename];
}

function deleteCategoryImage($filename, $upload_dir) {
    if (!empty($filename)) {
        $safe = basename($filename);
        $path = $upload_dir . $safe;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}

/* =========================
   SUCCESS MESSAGE
========================= */
if (isset($_GET["success"])) {
    if ($_GET["success"] == "added") {
        $message = "Category added successfully.";
    } elseif ($_GET["success"] == "updated") {
        $message = "Category updated successfully.";
    } elseif ($_GET["success"] == "deleted") {
        $message = "Category deleted successfully.";
    } elseif ($_GET["success"] == "status") {
        $message = "Category status updated successfully.";
    }
}

/* =========================
   ADD CATEGORY
========================= */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_category"])) {

    $category_name = trim($_POST["category_name"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $status = isset($_POST["status"]) ? (int)$_POST["status"] : 1;
    $image_name = null;

    if ($category_name === "") {
        $error = "Please enter a category name.";
    } else {

        /* Check duplicate */
        $check = $conn->prepare(
            "SELECT category_id FROM categories WHERE category_name = ?"
        );
        $check->bind_param("s", $category_name);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $error = "This category already exists.";
        } else {

            $upload = uploadCategoryImage($_FILES["category_image"] ?? null, $upload_dir);

            if (!$upload["success"]) {
                $error = $upload["error"];
            } else {
                $image_name = $upload["filename"];

                $stmt = $conn->prepare(
                    "INSERT INTO categories (category_name, description, status, image)
                     VALUES (?, ?, ?, ?)"
                );

                $stmt->bind_param(
                    "ssis",
                    $category_name,
                    $description,
                    $status,
                    $image_name
                );

                if ($stmt->execute()) {
                    header("Location: categories.php?success=added");
                    exit();
                } else {
                    if ($image_name) {
                        deleteCategoryImage($image_name, $upload_dir);
                    }
                    $error = "Error adding category: " . $stmt->error;
                }

                $stmt->close();
            }
        }

        $check->close();
    }
}

/* =========================
   UPDATE CATEGORY
========================= */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_category"])) {

    $category_id = (int)($_POST["category_id"] ?? 0);
    $category_name = trim($_POST["category_name"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $status = isset($_POST["status"]) ? (int)$_POST["status"] : 1;

    if ($category_id <= 0) {
        $error = "Invalid category.";
    } elseif ($category_name === "") {
        $error = "Please enter a category name.";
    } else {

        /* Check duplicate except current category */
        $check = $conn->prepare(
            "SELECT category_id
             FROM categories
             WHERE category_name = ?
             AND category_id != ?"
        );

        $check->bind_param(
            "si",
            $category_name,
            $category_id
        );

        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {

            $error = "Another category with this name already exists.";

        } else {

            $currentStmt = $conn->prepare(
                "SELECT image FROM categories WHERE category_id = ?"
            );
            $currentStmt->bind_param("i", $category_id);
            $currentStmt->execute();
            $currentResult = $currentStmt->get_result();
            $currentData = $currentResult->fetch_assoc();
            $currentImage = $currentData["image"] ?? null;
            $currentStmt->close();

            $newImage = $currentImage;
            $imageChanged = false;

            if (isset($_FILES["category_image"]) && $_FILES["category_image"]["error"] !== UPLOAD_ERR_NO_FILE) {
                $upload = uploadCategoryImage($_FILES["category_image"], $upload_dir);

                if (!$upload["success"]) {
                    $error = $upload["error"];
                } else {
                    $newImage = $upload["filename"];
                    $imageChanged = true;
                }
            }

            if ($error === "") {
                $stmt = $conn->prepare(
                    "UPDATE categories
                     SET category_name = ?, description = ?, status = ?, image = ?
                     WHERE category_id = ?"
                );

                $stmt->bind_param(
                    "ssisi",
                    $category_name,
                    $description,
                    $status,
                    $newImage,
                    $category_id
                );

                if ($stmt->execute()) {
                    if ($imageChanged && $currentImage) {
                        deleteCategoryImage($currentImage, $upload_dir);
                    }
                    header("Location: categories.php?success=updated");
                    exit();
                } else {
                    if ($imageChanged && $newImage) {
                        deleteCategoryImage($newImage, $upload_dir);
                    }
                    $error = "Error updating category: " . $stmt->error;
                }

                $stmt->close();
            }
        }

        $check->close();
    }
}

/* =========================
   DELETE CATEGORY
========================= */
if (isset($_GET["delete"])) {

    $category_id = (int)$_GET["delete"];

    if ($category_id > 0) {

        $imgStmt = $conn->prepare(
            "SELECT image FROM categories WHERE category_id = ?"
        );
        $imgStmt->bind_param("i", $category_id);
        $imgStmt->execute();
        $imgResult = $imgStmt->get_result();
        $imgData = $imgResult->fetch_assoc();
        $categoryImage = $imgData["image"] ?? null;
        $imgStmt->close();

        $stmt = $conn->prepare(
            "DELETE FROM categories WHERE category_id = ?"
        );

        $stmt->bind_param("i", $category_id);

        if ($stmt->execute()) {
            deleteCategoryImage($categoryImage, $upload_dir);
            header("Location: categories.php?success=deleted");
            exit();
        } else {
            $error = "Unable to delete category.";
        }

        $stmt->close();
    }
}

/* =========================
   CHANGE STATUS
========================= */
if (isset($_GET["toggle"])) {

    $category_id = (int)$_GET["toggle"];

    if ($category_id > 0) {

        $stmt = $conn->prepare(
            "UPDATE categories
             SET status = IF(status = 1, 0, 1)
             WHERE category_id = ?"
        );

        $stmt->bind_param("i", $category_id);

        if ($stmt->execute()) {
            header("Location: categories.php?success=status");
            exit();
        } else {
            $error = "Unable to change category status.";
        }

        $stmt->close();
    }
}

/* =========================
   EDIT CATEGORY
========================= */
$edit_category = null;

if (isset($_GET["edit"])) {

    $category_id = (int)$_GET["edit"];

    if ($category_id > 0) {

        $stmt = $conn->prepare(
            "SELECT category_id, category_name, description, status, image
             FROM categories
             WHERE category_id = ?"
        );

        $stmt->bind_param("i", $category_id);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $edit_category = $result->fetch_assoc();
        }

        $stmt->close();
    }
}

/* =========================
   SEARCH
========================= */
$search = trim($_GET["search"] ?? "");

if ($search !== "") {

    $stmt = $conn->prepare(
        "SELECT category_id, category_name, description, status, image, created_at
         FROM categories
         WHERE category_name LIKE ?
         OR description LIKE ?
         ORDER BY category_id DESC"
    );

    $searchTerm = "%" . $search . "%";

    $stmt->bind_param(
        "ss",
        $searchTerm,
        $searchTerm
    );

    $stmt->execute();

    $categories = $stmt->get_result();

} else {

    $categories = $conn->query(
        "SELECT category_id, category_name, description, status, image, created_at
         FROM categories
         ORDER BY category_id DESC"
    );
}

/* =========================
   CATEGORY COUNTS
========================= */
$total_categories = 0;
$active_categories = 0;
$inactive_categories = 0;

$countResult = $conn->query(
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) AS active,
        SUM(CASE WHEN status = 0 THEN 1 ELSE 0 END) AS inactive
     FROM categories"
);

if ($countResult && $countResult->num_rows > 0) {
    $countData = $countResult->fetch_assoc();

    $total_categories = (int)$countData["total"];
    $active_categories = (int)$countData["active"];
    $inactive_categories = (int)$countData["inactive"];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Categories | Plantora Admin</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #f5f7f6;
            color: #26332b;
        }

        /* =========================
           SIDEBAR
        ========================= */

        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 250px;
            height: 100vh;
            background: #173c2a;
            color: white;
            padding: 25px 15px;
            overflow-y: auto;
        }

        .logo {
            text-align: center;
            margin-bottom: 35px;
        }

        .logo h1 {
            font-size: 29px;
            letter-spacing: 2px;
        }

        .logo p {
            font-size: 12px;
            color: #c7d8ce;
            margin-top: 5px;
        }

        .menu-title {
            font-size: 11px;
            color: #9fb6a8;
            text-transform: uppercase;
            margin: 20px 12px 8px;
            letter-spacing: 1px;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: #e8f1ec;
            padding: 13px 14px;
            margin: 4px 0;
            border-radius: 8px;
            font-size: 14px;
            transition: 0.2s;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #2d6749;
            color: white;
        }

        .sidebar-icon {
            width: 22px;
            text-align: center;
            font-size: 17px;
        }

        .logout {
            margin-top: 25px !important;
            border-top: 1px solid rgba(255,255,255,0.15);
            padding-top: 18px !important;
        }

        /* =========================
           MAIN
        ========================= */

        .main {
            margin-left: 250px;
            padding: 30px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .page-title h2 {
            font-size: 28px;
            color: #1c3928;
        }

        .page-title p {
            color: #78847d;
            font-size: 14px;
            margin-top: 6px;
        }

        .admin-name {
            background: white;
            padding: 10px 16px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            font-size: 14px;
        }

        /* =========================
           ALERTS
        ========================= */

        .alert {
            padding: 14px 18px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .success {
            background: #e4f6e9;
            color: #226b38;
            border: 1px solid #bde5c7;
        }

        .error {
            background: #fde8e8;
            color: #a32929;
            border: 1px solid #f4c2c2;
        }

        /* =========================
           STAT CARDS
        ========================= */

        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 22px;
            box-shadow: 0 3px 14px rgba(0,0,0,0.06);
        }

        .stat-card .label {
            color: #77827b;
            font-size: 13px;
            margin-bottom: 8px;
        }

        .stat-card .number {
            font-size: 28px;
            font-weight: bold;
            color: #1c3928;
        }

        /* =========================
           CONTENT CARD
        ========================= */

        .content-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 3px 14px rgba(0,0,0,0.06);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 22px;
            gap: 15px;
        }

        .card-header h3 {
            font-size: 20px;
            color: #263b2d;
        }

        .add-btn {
            background: #286241;
            color: white;
            border: none;
            padding: 11px 18px;
            border-radius: 7px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
        }

        .add-btn:hover {
            background: #1d4e32;
        }

        /* =========================
           SEARCH
        ========================= */

        .search-box {
            display: flex;
            margin-bottom: 22px;
            gap: 10px;
        }

        .search-box input {
            flex: 1;
            padding: 12px 14px;
            border: 1px solid #d7ddd9;
            border-radius: 7px;
            outline: none;
            font-size: 14px;
        }

        .search-box input:focus {
            border-color: #286241;
        }

        .search-btn {
            background: #263d30;
            color: white;
            border: none;
            padding: 0 20px;
            border-radius: 7px;
            cursor: pointer;
        }

        .clear-btn {
            padding: 11px 17px;
            border-radius: 7px;
            text-decoration: none;
            color: #536057;
            background: #edf0ee;
            font-size: 14px;
        }

        /* =========================
           TABLE
        ========================= */

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 900px;
        }

        th {
            background: #f4f7f5;
            color: #536057;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            text-align: left;
            padding: 14px;
        }

        td {
            padding: 15px 14px;
            border-bottom: 1px solid #edf0ee;
            font-size: 14px;
            vertical-align: middle;
        }

        tr:hover td {
            background: #fafcfb;
        }

        .category-image {
            width: 58px;
            height: 58px;
            border-radius: 8px;
            object-fit: cover;
            display: block;
            border: 1px solid #e1e7e3;
            background: #f4f7f5;
        }

        .no-image {
            width: 58px;
            height: 58px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f1f5f2;
            color: #7b887f;
            font-size: 11px;
            text-align: center;
            border: 1px solid #e1e7e3;
        }

        .category-name {
            font-weight: 600;
            color: #244532;
        }

        .description {
            color: #69766e;
            max-width: 330px;
        }

        /* =========================
           STATUS
        ========================= */

        .status {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status.active {
            background: #e1f4e7;
            color: #24703b;
        }

        .status.inactive {
            background: #f1e9e9;
            color: #8b4c4c;
        }

        /* =========================
           ACTIONS
        ========================= */

        .actions {
            display: flex;
            gap: 7px;
            flex-wrap: wrap;
        }

        .action {
            padding: 7px 11px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 12px;
            border: none;
            cursor: pointer;
        }

        .edit {
            background: #e8f0eb;
            color: #286241;
        }

        .toggle {
            background: #f3efe1;
            color: #79672d;
        }

        .delete {
            background: #fbe8e8;
            color: #a33535;
        }

        .action:hover {
            opacity: 0.8;
        }

        /* =========================
           MODAL
        ========================= */

        .modal {
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.55);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
            z-index: 1000;
        }

        .modal.show {
            display: flex;
        }

        .modal-box {
            width: 100%;
            max-width: 520px;
            background: white;
            border-radius: 13px;
            padding: 28px;
            box-shadow: 0 10px 35px rgba(0,0,0,0.2);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 22px;
        }

        .modal-header h3 {
            color: #1c3928;
            font-size: 21px;
        }

        .close {
            text-decoration: none;
            color: #777;
            font-size: 25px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 7px;
            font-size: 13px;
            font-weight: 600;
            color: #445048;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #d7ddd9;
            border-radius: 7px;
            outline: none;
            font-size: 14px;
            font-family: inherit;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            border-color: #286241;
        }

        .modal-buttons {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 22px;
        }

        .cancel-btn {
            padding: 11px 18px;
            border-radius: 7px;
            background: #edf0ee;
            color: #4d5750;
            text-decoration: none;
            font-size: 14px;
        }

        .save-btn {
            border: none;
            background: #286241;
            color: white;
            padding: 11px 20px;
            border-radius: 7px;
            cursor: pointer;
            font-size: 14px;
        }

        .save-btn:hover {
            background: #1d4e32;
        }

        /* =========================
           RESPONSIVE
        ========================= */

        @media (max-width: 900px) {

            .sidebar {
                width: 210px;
            }

            .main {
                margin-left: 210px;
                padding: 20px;
            }

            .stats {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 650px) {

            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }

            .main {
                margin-left: 0;
            }

            .topbar {
                flex-direction: column;
                align-items: flex-start;
            }

            .card-header {
                flex-direction: column;
                align-items: flex-start;
            }
        }

    </style>

</head>

<body>

<!-- =========================
     SIDEBAR
========================= -->

<div class="sidebar">

    <div class="logo">
        <h1>PLANTORA</h1>
        <p>ADMIN PANEL</p>
    </div>

    <div class="menu-title">Main</div>

    <a href="dashboard.php">
        <span class="sidebar-icon">⌂</span>
        Dashboard
    </a>

    <a href="products.php">
        <span class="sidebar-icon">🌿</span>
        Products
    </a>

    <a href="categories.php" class="active">
        <span class="sidebar-icon">▦</span>
        Categories
    </a>

    <div class="menu-title">Management</div>

    <a href="customers.php">
        <span class="sidebar-icon">♙</span>
        Customers
    </a>

    <a href="suppliers.php">
        <span class="sidebar-icon">♧</span>
        Suppliers
    </a>

    <a href="orders.php">
        <span class="sidebar-icon">▤</span>
        Orders
    </a>

    <a href="invoices.php">
        <span class="sidebar-icon">▧</span>
        Invoices
    </a>

    <div class="menu-title">Reports</div>

    <a href="reports.php">
        <span class="sidebar-icon">▥</span>
        Reports
    </a>

    <a href="stock_request.php">
        <span class="sidebar-icon">↗</span>
        Stock Requests
    </a>

    <a href="../logout.php" class="logout">
        <span class="sidebar-icon">⇥</span>
        Logout
    </a>

</div>


<!-- =========================
     MAIN CONTENT
========================= -->

<div class="main">

    <div class="topbar">

        <div class="page-title">
            <h2>Categories</h2>
            <p>Manage your Plantora product categories</p>
        </div>

        <div class="admin-name">
            👤 Admin
        </div>

    </div>


    <!-- ALERT -->

    <?php if ($message !== ""): ?>

        <div class="alert success">
            ✓ <?= htmlspecialchars($message) ?>
        </div>

    <?php endif; ?>


    <?php if ($error !== ""): ?>

        <div class="alert error">
            ✕ <?= htmlspecialchars($error) ?>
        </div>

    <?php endif; ?>


    <!-- =========================
         STATISTICS
    ========================= -->

    <div class="stats">

        <div class="stat-card">
            <div class="label">Total Categories</div>
            <div class="number">
                <?= $total_categories ?>
            </div>
        </div>

        <div class="stat-card">
            <div class="label">Active Categories</div>
            <div class="number">
                <?= $active_categories ?>
            </div>
        </div>

        <div class="stat-card">
            <div class="label">Inactive Categories</div>
            <div class="number">
                <?= $inactive_categories ?>
            </div>
        </div>

    </div>


    <!-- =========================
         CATEGORY TABLE
    ========================= -->

    <div class="content-card">

        <div class="card-header">

            <h3>All Categories</h3>

            <a href="categories.php?add=1" class="add-btn">
                + Add Category
            </a>

        </div>


        <!-- SEARCH -->

        <form method="GET" class="search-box">

            <input
                type="text"
                name="search"
                placeholder="Search category..."
                value="<?= htmlspecialchars($search) ?>"
            >

            <button type="submit" class="search-btn">
                Search
            </button>

            <?php if ($search !== ""): ?>

                <a href="categories.php" class="clear-btn">
                    Clear
                </a>

            <?php endif; ?>

        </form>


        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>ID</th>
                        <th>Image</th>
                        <th>Category</th>
                        <th>Description</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>

                </thead>

                <tbody>

                <?php if ($categories && $categories->num_rows > 0): ?>

                    <?php while ($category = $categories->fetch_assoc()): ?>

                        <tr>

                            <td>
                                #<?= (int)$category["category_id"] ?>
                            </td>

                            <td>
                                <?php if (!empty($category["image"])): ?>
                                    <img
                                        src="<?= $upload_url . htmlspecialchars($category["image"]) ?>"
                                        alt="<?= htmlspecialchars($category["category_name"]) ?>"
                                        class="category-image"
                                    >
                                <?php else: ?>
                                    <div class="no-image">No image</div>
                                <?php endif; ?>
                            </td>

                            <td class="category-name">
                                <?= htmlspecialchars($category["category_name"]) ?>
                            </td>

                            <td class="description">

                                <?php

                                $desc = trim($category["description"] ?? "");

                                if ($desc === "") {
                                    echo "No description";
                                } else {
                                    echo htmlspecialchars($desc);
                                }

                                ?>

                            </td>

                            <td>

                                <?php if ((int)$category["status"] === 1): ?>

                                    <span class="status active">
                                        Active
                                    </span>

                                <?php else: ?>

                                    <span class="status inactive">
                                        Inactive
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>

                                <?= date(
                                    "d M Y",
                                    strtotime($category["created_at"])
                                ) ?>

                            </td>

                            <td>

                                <div class="actions">

                                    <a
                                        href="categories.php?edit=<?= (int)$category["category_id"] ?>"
                                        class="action edit"
                                    >
                                        Edit
                                    </a>

                                    <a
                                        href="categories.php?toggle=<?= (int)$category["category_id"] ?>"
                                        class="action toggle"
                                        onclick="return confirm('Change the status of this category?');"
                                    >
                                        <?= ((int)$category["status"] === 1)
                                            ? "Deactivate"
                                            : "Activate"
                                        ?>
                                    </a>

                                    <a
                                        href="categories.php?delete=<?= (int)$category["category_id"] ?>"
                                        class="action delete"
                                        onclick="return confirm('Are you sure you want to delete this category?');"
                                    >
                                        Delete
                                    </a>

                                </div>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="7"
                            style="text-align:center; padding:40px; color:#7b857f;">

                            No categories found.

                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>


<!-- =========================
     ADD MODAL
========================= -->

<?php if (isset($_GET["add"])): ?>

<div class="modal show">

    <div class="modal-box">

        <div class="modal-header">

            <h3>Add Category</h3>

            <a href="categories.php" class="close">
                ×
            </a>

        </div>

        <form method="POST" enctype="multipart/form-data">

            <div class="form-group">

                <label>Category Name</label>

                <input
                    type="text"
                    name="category_name"
                    placeholder="Enter category name"
                    required
                >

            </div>

            <div class="form-group">

                <label>Description</label>

                <textarea
                    name="description"
                    placeholder="Enter category description"
                ></textarea>

            </div>

            <div class="form-group">

                <label>Category Image</label>

                <input
                    type="file"
                    name="category_image"
                    accept=".jpg,.jpeg,.png,.webp"
                >

                <small style="display:block; margin-top:6px; color:#7b857f;">
                    JPG, JPEG, PNG or WEBP · Maximum 5 MB
                </small>

            </div>

            <div class="form-group">

                <label>Status</label>

                <select name="status">

                    <option value="1">
                        Active
                    </option>

                    <option value="0">
                        Inactive
                    </option>

                </select>

            </div>

            <div class="modal-buttons">

                <a href="categories.php"
                   class="cancel-btn">
                    Cancel
                </a>

                <button
                    type="submit"
                    name="add_category"
                    class="save-btn"
                >
                    Add Category
                </button>

            </div>

        </form>

    </div>

</div>

<?php endif; ?>


<!-- =========================
     EDIT MODAL
========================= -->

<?php if ($edit_category): ?>

<div class="modal show">

    <div class="modal-box">

        <div class="modal-header">

            <h3>Edit Category</h3>

            <a href="categories.php" class="close">
                ×
            </a>

        </div>

        <form method="POST" enctype="multipart/form-data">

            <input
                type="hidden"
                name="category_id"
                value="<?= (int)$edit_category["category_id"] ?>"
            >

            <div class="form-group">

                <label>Category Name</label>

                <input
                    type="text"
                    name="category_name"
                    value="<?= htmlspecialchars($edit_category["category_name"]) ?>"
                    required
                >

            </div>

            <div class="form-group">

                <label>Description</label>

                <textarea
                    name="description"
                ><?= htmlspecialchars($edit_category["description"] ?? "") ?></textarea>

            </div>

            <div class="form-group">

                <label>Category Image</label>

                <?php if (!empty($edit_category["image"])): ?>
                    <div style="margin-bottom:10px;">
                        <img
                            src="<?= $upload_url . htmlspecialchars($edit_category["image"]) ?>"
                            alt="Current category image"
                            class="category-image"
                        >
                    </div>
                <?php endif; ?>

                <input
                    type="file"
                    name="category_image"
                    accept=".jpg,.jpeg,.png,.webp"
                >

                <small style="display:block; margin-top:6px; color:#7b857f;">
                    Leave empty to keep the current image. JPG, JPEG, PNG or WEBP · Maximum 5 MB
                </small>

            </div>

            <div class="form-group">

                <label>Status</label>

                <select name="status">

                    <option
                        value="1"
                        <?= ((int)$edit_category["status"] === 1)
                            ? "selected"
                            : "" ?>
                    >
                        Active
                    </option>

                    <option
                        value="0"
                        <?= ((int)$edit_category["status"] === 0)
                            ? "selected"
                            : "" ?>
                    >
                        Inactive
                    </option>

                </select>

            </div>

            <div class="modal-buttons">

                <a
                    href="categories.php"
                    class="cancel-btn"
                >
                    Cancel
                </a>

                <button
                    type="submit"
                    name="update_category"
                    class="save-btn"
                >
                    Save Changes
                </button>

            </div>

        </form>

    </div>

</div>

<?php endif; ?>


</body>
</html>