<?php
session_start();
include("includes/db.php");

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST["email"] ?? "");
    $new_password = $_POST["new_password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";

    // Check empty fields
    if (empty($email) || empty($new_password) || empty($confirm_password)) {

        $message = "Please fill in all fields.";
        $message_type = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";
        $message_type = "error";

    } elseif (strlen($new_password) < 6) {

        $message = "Password must be at least 6 characters.";
        $message_type = "error";

    } elseif ($new_password !== $confirm_password) {

        $message = "Passwords do not match.";
        $message_type = "error";

    } else {

        // Check whether email exists
        $stmt = $conn->prepare(
            "SELECT user_id, role FROM users WHERE email = ? LIMIT 1"
        );

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows == 0) {

            $message = "Email address is not registered.";
            $message_type = "error";

        } else {

            $user = $result->fetch_assoc();

            $user_id = $user["user_id"];
            $role = $user["role"];

            // Hash new password
            $hashed_password = password_hash(
                $new_password,
                PASSWORD_DEFAULT
            );

            // Update password in users table
            $update = $conn->prepare(
                "UPDATE users SET password = ? WHERE user_id = ?"
            );

            $update->bind_param(
                "si",
                $hashed_password,
                $user_id
            );

            if ($update->execute()) {

                // Also update password in role-specific table
                if ($role === "Customer") {

                    $role_stmt = $conn->prepare(
                        "UPDATE customer_mast SET password = ? WHERE email = ?"
                    );

                    $role_stmt->bind_param(
                        "ss",
                        $hashed_password,
                        $email
                    );

                    $role_stmt->execute();

                } elseif ($role === "Supplier") {

                    $role_stmt = $conn->prepare(
                        "UPDATE supplier_mast SET password = ? WHERE email = ?"
                    );

                    $role_stmt->bind_param(
                        "ss",
                        $hashed_password,
                        $email
                    );

                    $role_stmt->execute();

                } elseif ($role === "Admin") {

                    $role_stmt = $conn->prepare(
                        "UPDATE admin_mast SET password = ? WHERE email = ?"
                    );

                    $role_stmt->bind_param(
                        "ss",
                        $hashed_password,
                        $email
                    );

                    $role_stmt->execute();
                }

                $message = "Password changed successfully! You can now login.";
                $message_type = "success";

            } else {

                $message = "Something went wrong. Please try again.";
                $message_type = "error";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Forgot Password | Plantora</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            background: #f5f8f6;
            font-family: Arial, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .forgot-container {
            width: 420px;
            max-width: 90%;
            background: #ffffff;
            padding: 35px;
            border-radius: 15px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.10);
        }

        .logo {
            text-align: center;
            margin-bottom: 10px;
        }

        .logo a {
            text-decoration: none;
            color: #126b3c;
            font-family: Georgia, "Times New Roman", serif;
            font-size: 30px;
            font-weight: bold;
            letter-spacing: 3px;
        }

        .subtitle {
            text-align: center;
            color: #666;
            font-size: 14px;
            margin-bottom: 25px;
        }

        h2 {
            text-align: center;
            color: #333;
            margin-bottom: 20px;
            font-size: 24px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        label {
            display: block;
            margin-bottom: 7px;
            color: #333;
            font-size: 14px;
            font-weight: 600;
        }

        input {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #ccc;
            border-radius: 7px;
            font-size: 15px;
            outline: none;
            transition: 0.3s;
        }

        input:focus {
            border-color: #126b3c;
            box-shadow: 0 0 0 2px rgba(18,107,60,0.08);
        }

        .btn {
            width: 100%;
            padding: 13px;
            border: none;
            border-radius: 7px;
            background: #126b3c;
            color: white;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s;
        }

        .btn:hover {
            background: #0b4f2b;
        }

        .message {
            padding: 12px;
            margin-bottom: 18px;
            border-radius: 7px;
            text-align: center;
            font-size: 14px;
        }

        .message.success {
            background: #e7f6ed;
            color: #126b3c;
            border: 1px solid #b9e2c8;
        }

        .message.error {
            background: #fdeaea;
            color: #b42318;
            border: 1px solid #f3b5b0;
        }

        .back-login {
            text-align: center;
            margin-top: 20px;
        }

        .back-login a {
            color: #126b3c;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
        }

        .back-login a:hover {
            text-decoration: underline;
        }

        @media (max-width: 500px) {

            .forgot-container {
                padding: 25px;
            }

            .logo a {
                font-size: 26px;
            }

        }

    </style>

</head>

<body>

    <div class="forgot-container">

        <div class="logo">
            <a href="index.php">🌿 PLANTORA</a>
        </div>

        <div class="subtitle">
            Online Nursery Shopping
        </div>

        <h2>Forgot Password?</h2>

        <?php if (!empty($message)): ?>

            <div class="message <?= $message_type ?>">
                <?= htmlspecialchars($message) ?>
            </div>

        <?php endif; ?>

        <form method="POST" action="">

            <div class="form-group">

                <label for="email">
                    Registered Email
                </label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your registered email"
                    value="<?= htmlspecialchars($_POST["email"] ?? "") ?>"
                    required
                >

            </div>

            <div class="form-group">

                <label for="new_password">
                    New Password
                </label>

                <input
                    type="password"
                    id="new_password"
                    name="new_password"
                    placeholder="Enter new password"
                    required
                >

            </div>

            <div class="form-group">

                <label for="confirm_password">
                    Confirm New Password
                </label>

                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    placeholder="Confirm new password"
                    required
                >

            </div>

            <button type="submit" class="btn">
                Reset Password
            </button>

        </form>

        <div class="back-login">
            <a href="login.php">
                ← Back to Login
            </a>
        </div>

    </div>

</body>

</html>