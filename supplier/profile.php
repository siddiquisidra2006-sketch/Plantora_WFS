<?php
session_start();
require_once "../includes/db.php";

/* Supplier login protection */
if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] !== "Supplier") {
    header("Location: ../login.php");
    exit();
}

$message = "";
$message_type = "";

$user_email = $_SESSION["user_email"];

/* Get supplier details */
$stmt = $conn->prepare("
    SELECT supplier_id, supplier_name, address, mobile, email, username, status
    FROM supplier_mast
    WHERE email = ?
    LIMIT 1
");

$stmt->bind_param("s", $user_email);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    die("Supplier profile not found.");
}

$supplier = $result->fetch_assoc();
$stmt->close();


/* Update profile */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_profile"])) {

    $supplier_name = trim($_POST["supplier_name"]);
    $address = trim($_POST["address"]);
    $mobile = trim($_POST["mobile"]);

    if ($supplier_name === "" || $address === "" || $mobile === "") {

        $message = "Please fill all required fields.";
        $message_type = "error";

    } elseif (!preg_match("/^[0-9]{10,15}$/", $mobile)) {

        $message = "Please enter a valid mobile number.";
        $message_type = "error";

    } else {

        $stmt = $conn->prepare("
            UPDATE supplier_mast
            SET supplier_name = ?, address = ?, mobile = ?
            WHERE supplier_id = ?
        ");

        $stmt->bind_param(
            "sssi",
            $supplier_name,
            $address,
            $mobile,
            $supplier["supplier_id"]
        );

        if ($stmt->execute()) {

            $message = "Profile updated successfully.";
            $message_type = "success";

            /* Update session name */
            $_SESSION["user_name"] = $supplier_name;

            /* Refresh supplier data */
            $supplier["supplier_name"] = $supplier_name;
            $supplier["address"] = $address;
            $supplier["mobile"] = $mobile;

        } else {

            $message = "Unable to update profile.";
            $message_type = "error";
        }

        $stmt->close();
    }
}


/* Change password */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["change_password"])) {

    $current_password = $_POST["current_password"];
    $new_password = $_POST["new_password"];
    $confirm_password = $_POST["confirm_password"];

    /* Get current password from users table */
    $stmt = $conn->prepare("
        SELECT password
        FROM users
        WHERE user_id = ?
        LIMIT 1
    ");

    $stmt->bind_param("i", $_SESSION["user_id"]);
    $stmt->execute();

    $password_result = $stmt->get_result();

    if ($password_result->num_rows !== 1) {

        $message = "User account not found.";
        $message_type = "error";

    } else {

        $user_data = $password_result->fetch_assoc();

        if (!password_verify($current_password, $user_data["password"])) {

            $message = "Current password is incorrect.";
            $message_type = "error";

        } elseif (strlen($new_password) < 6) {

            $message = "New password must contain at least 6 characters.";
            $message_type = "error";

        } elseif ($new_password !== $confirm_password) {

            $message = "New password and confirm password do not match.";
            $message_type = "error";

        } else {

            $hashed_password = password_hash(
                $new_password,
                PASSWORD_DEFAULT
            );

            $conn->begin_transaction();

            try {

                /* Update main login password */
                $stmt2 = $conn->prepare("
                    UPDATE users
                    SET password = ?
                    WHERE user_id = ?
                ");

                $stmt2->bind_param(
                    "si",
                    $hashed_password,
                    $_SESSION["user_id"]
                );

                if (!$stmt2->execute()) {
                    throw new Exception("Failed to update login password.");
                }

                $stmt2->close();


                /* Update supplier profile password */
                $stmt3 = $conn->prepare("
                    UPDATE supplier_mast
                    SET password = ?
                    WHERE supplier_id = ?
                ");

                $stmt3->bind_param(
                    "si",
                    $hashed_password,
                    $supplier["supplier_id"]
                );

                if (!$stmt3->execute()) {
                    throw new Exception("Failed to update supplier password.");
                }

                $stmt3->close();

                $conn->commit();

                $message = "Password changed successfully.";
                $message_type = "success";

            } catch (Exception $e) {

                $conn->rollback();

                $message = "Password change failed.";
                $message_type = "error";
            }
        }
    }

    $stmt->close();
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile | Plantora</title>

    <link rel="stylesheet" href="../CSS/style.css">

    <style>
        body {
            background: #f5f8f5;
        }

        .profile-page {
            width: 92%;
            max-width: 1000px;
            margin: 40px auto;
        }

        .profile-header {
            background: white;
            padding: 28px;
            border-radius: 16px;
            margin-bottom: 25px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }

        .profile-header h1 {
            margin: 0 0 8px;
            color: #126b3c;
        }

        .profile-header p {
            margin: 0;
            color: #777;
        }

        .message-success {
            background: #e8f7ed;
            color: #176b38;
            border: 1px solid #b9e5c7;
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .message-error {
            background: #fdecec;
            color: #a12626;
            border: 1px solid #f1bcbc;
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .profile-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
        }

        .profile-card {
            background: white;
            padding: 28px;
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }

        .profile-card h2 {
            margin-top: 0;
            color: #126b3c;
            font-size: 22px;
            border-bottom: 1px solid #eee;
            padding-bottom: 12px;
        }

        .form-group {
            margin-bottom: 17px;
        }

        .form-group label {
            display: block;
            margin-bottom: 7px;
            font-weight: 600;
            color: #444;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            box-sizing: border-box;
            padding: 12px;
            border: 1px solid #d5d5d5;
            border-radius: 8px;
            outline: none;
            font-size: 14px;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            border-color: #126b3c;
        }

        .form-group textarea {
            height: 90px;
            resize: vertical;
        }

        .readonly {
            background: #f3f3f3;
            color: #777;
        }

        .btn {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 8px;
            background: #126b3c;
            color: white;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
        }

        .btn:hover {
            background: #0d542f;
        }

        .profile-info {
            background: #f7faf7;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
            color: #555;
            font-size: 14px;
        }

        .required {
            color: #c62828;
        }

        @media (max-width: 750px) {

            .profile-grid {
                grid-template-columns: 1fr;
            }

            .profile-page {
                width: 95%;
            }

        }

        .stock-request-header {
            width: 100%;
            height: 75px;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            border-bottom: 1px solid #e5e5e5;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.06);
            margin-bottom: 25px;
        }

        .stock-request-header a {
            color: #126b3c;
            text-decoration: none;
            font-family: Georgia, "Times New Roman", serif;
            font-size: 32px;
            font-weight: bold;
            letter-spacing: 4px;
        }

  
    </style>

</head>

<body>
<div class="stock-request-header">
    <a href="../index.php">PLANTORA</a>
</div>
    <main class="profile-page">

        <div class="profile-header">

            <h1>👤 My Supplier Profile</h1>

            <p>
                View and manage your supplier account information.
            </p>

        </div>


        <?php if ($message !== ""): ?>

            <?php if ($message_type === "success"): ?>

                <div class="message-success">
                    ✅ <?php echo htmlspecialchars($message); ?>
                </div>

            <?php else: ?>

                <div class="message-error">
                    ⚠️ <?php echo htmlspecialchars($message); ?>
                </div>

            <?php endif; ?>

        <?php endif; ?>


        <div class="profile-grid">


            <!-- Profile Information -->

            <div class="profile-card">

                <h2>📋 Account Information</h2>

                <div class="profile-info">
                    Your email address is used for supplier login and cannot be changed here.
                </div>


                <form method="POST">

                    <div class="form-group">

                        <label>
                            Supplier Name <span class="required">*</span>
                        </label>

                        <input type="text" name="supplier_name"
                            value="<?php echo htmlspecialchars($supplier["supplier_name"]); ?>" required>

                    </div>


                    <div class="form-group">

                        <label>Email</label>

                        <input type="email" value="<?php echo htmlspecialchars($supplier["email"]); ?>" class="readonly"
                            readonly>

                    </div>


                    <div class="form-group">

                        <label>Username</label>

                        <input type="text" value="<?php echo htmlspecialchars($supplier["username"] ?? ""); ?>"
                            class="readonly" readonly>

                    </div>


                    <div class="form-group">

                        <label>
                            Mobile Number <span class="required">*</span>
                        </label>

                        <input type="text" name="mobile" value="<?php echo htmlspecialchars($supplier["mobile"]); ?>"
                            maxlength="15" required>

                    </div>


                    <div class="form-group">

                        <label>
                            Address <span class="required">*</span>
                        </label>

                        <textarea name="address"
                            required><?php echo htmlspecialchars($supplier["address"]); ?></textarea>

                    </div>


                    <button type="submit" name="update_profile" class="btn">
                        💾 Update Profile
                    </button>

                </form>

            </div>


            <!-- Change Password -->

            <div class="profile-card">

                <h2>🔐 Change Password</h2>

                <div class="profile-info">
                    Change your supplier login password securely.
                </div>


                <form method="POST">

                    <div class="form-group">

                        <label>
                            Current Password
                        </label>

                        <input type="password" name="current_password" required>

                    </div>


                    <div class="form-group">

                        <label>
                            New Password
                        </label>

                        <input type="password" name="new_password" minlength="6" required>

                    </div>


                    <div class="form-group">

                        <label>
                            Confirm New Password
                        </label>

                        <input type="password" name="confirm_password" minlength="6" required>

                    </div>


                    <button type="submit" name="change_password" class="btn">
                        🔒 Change Password
                    </button>

                </form>

            </div>

        </div>

    </main>

</body>

</html>