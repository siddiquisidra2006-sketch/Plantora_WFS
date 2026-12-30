<?php
session_start();
require_once "includes/db.php";

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";
    $role = trim($_POST["role"] ?? "");

    /* ==============================
       VALIDATION
    ================================= */

    $allowed_roles = ["Customer", "Supplier", "Admin"];

    if (
        empty($name) ||
        empty($email) ||
        empty($phone) ||
        empty($password) ||
        empty($confirm_password) ||
        empty($role)
    ) {

        $message = "Please fill in all the fields.";
        $message_type = "error";

    } elseif (!in_array($role, $allowed_roles, true)) {

        $message = "Please select a valid role.";
        $message_type = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";
        $message_type = "error";

    } elseif (!preg_match("/^[0-9]{10}$/", $phone)) {

        $message = "Please enter a valid 10-digit phone number.";
        $message_type = "error";

    } elseif (strlen($password) < 6) {

        $message = "Password must contain at least 6 characters.";
        $message_type = "error";

    } elseif ($password !== $confirm_password) {

        $message = "Passwords do not match.";
        $message_type = "error";

    } else {

        /* ==============================
           CHECK EXISTING EMAIL
        ================================= */

        $stmt = $conn->prepare("
            SELECT user_id
            FROM users
            WHERE email = ?
        ");

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows > 0) {

            $message = "An account with this email already exists.";
            $message_type = "error";

            $stmt->close();

        } else {

            $stmt->close();

            /* ==============================
               HASH PASSWORD
            ================================= */

            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            /* ==============================
               START TRANSACTION
            ================================= */

            $conn->begin_transaction();

            try {

                /* ==============================
                   INSERT INTO USERS
                ================================= */

                $stmt = $conn->prepare("
                    INSERT INTO users
                    (
                        name,
                        email,
                        phone,
                        password,
                        role,
                        status
                    )
                    VALUES (?, ?, ?, ?, ?, 1)
                ");

                $stmt->bind_param(
                    "sssss",
                    $name,
                    $email,
                    $phone,
                    $hashed_password,
                    $role
                );

                if (!$stmt->execute()) {
                    throw new Exception(
                        "Unable to create user account."
                    );
                }

                $user_id = $stmt->insert_id;

                $stmt->close();


                /* ==============================
                   CUSTOMER
                ================================= */

                if ($role === "Customer") {

                    $address = "";
                    $city = "";
                    $pincode = 0;
                    $mobile = (int)$phone;

                    $stmt = $conn->prepare("
                        INSERT INTO customer_mast
                        (
                            customer_name,
                            address,
                            city,
                            pincode,
                            mobile,
                            email,
                            password
                        )
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");

                    $stmt->bind_param(
                        "sssisss",
                        $name,
                        $address,
                        $city,
                        $pincode,
                        $mobile,
                        $email,
                        $hashed_password
                    );

                    if (!$stmt->execute()) {
                        throw new Exception(
                            "Unable to create customer profile."
                        );
                    }

                    $stmt->close();
                }


                /* ==============================
                   SUPPLIER
                ================================= */

                elseif ($role === "Supplier") {

                    $address = "";
                    $mobile = (int)$phone;

                    $stmt = $conn->prepare("
                        INSERT INTO supplier_mast
                        (
                            supplier_name,
                            address,
                            mobile,
                            email,
                            password,
                            status
                        )
                        VALUES (?, ?, ?, ?, ?, 1)
                    ");

                    $stmt->bind_param(
                        "ssiss",
                        $name,
                        $address,
                        $mobile,
                        $email,
                        $hashed_password
                    );

                    if (!$stmt->execute()) {
                        throw new Exception(
                            "Unable to create supplier profile."
                        );
                    }

                    $stmt->close();
                }


                /* ==============================
                   ADMIN
                ================================= */

                elseif ($role === "Admin") {

                    $username = $email;

                    $stmt = $conn->prepare("
                        INSERT INTO admin_mast
                        (
                            admin_name,
                            username,
                            password,
                            mobile,
                            email
                        )
                        VALUES (?, ?, ?, ?, ?)
                    ");

                    $stmt->bind_param(
                        "sssss",
                        $name,
                        $username,
                        $hashed_password,
                        $phone,
                        $email
                    );

                    if (!$stmt->execute()) {
                        throw new Exception(
                            "Unable to create admin profile."
                        );
                    }

                    $stmt->close();
                }


                /* ==============================
                   COMPLETE REGISTRATION
                ================================= */

                $conn->commit();

                $message = "Account created successfully! You can now login.";
                $message_type = "success";

            } catch (Exception $e) {

                $conn->rollback();

                $message = "Registration failed: " . $e->getMessage();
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

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Create Account | Plantora</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, Helvetica, sans-serif;
    background: #f7f9f7;
    color: #173d29;
}

/* ==============================
   PAGE
================================= */

.register-page {

    min-height: 100vh;

    display: flex;

    align-items: center;

    justify-content: center;

    padding: 40px 20px;
}

/* ==============================
   CARD
================================= */

.register-card {

    width: 100%;

    max-width: 1050px;

    min-height: 650px;

    display: grid;

    grid-template-columns: 42% 58%;

    background: white;

    border: 1px solid #e5ebe6;

    border-radius: 20px;

    overflow: hidden;

    box-shadow:
        0 15px 45px rgba(25,60,40,0.08);
}

/* ==============================
   LEFT
================================= */

.register-info {

    position: relative;

    padding: 55px;

    background: #f0f6f1;

    border-right: 1px solid #e1e9e2;

    overflow: hidden;
}

.brand {

    display: flex;

    align-items: center;

    gap: 10px;

    color: #126b3c;

    font-size: 27px;

    font-weight: 700;

    text-decoration: none;
}

.brand-mark {

    width: 38px;

    height: 38px;

    display: flex;

    align-items: center;

    justify-content: center;

    background: #126b3c;

    color: white;

    border-radius: 10px;

    font-size: 20px;
}

.info-content {

    position: relative;

    z-index: 2;

    margin-top: 105px;
}

.info-content .label {

    font-size: 11px;

    letter-spacing: 2px;

    font-weight: 700;

    color: #5d8068;

    margin-bottom: 18px;
}

.info-content h1 {

    font-family: Georgia,
                 "Times New Roman",
                 serif;

    font-size: 48px;

    line-height: 1.12;

    font-weight: 500;

    color: #183d29;

    margin-bottom: 22px;
}

.info-content h1 span {

    color: #126b3c;
}

.info-content p {

    max-width: 330px;

    color: #66786c;

    font-size: 15px;

    line-height: 1.8;
}

/* ==============================
   FEATURES
================================= */

.features {

    margin-top: 45px;

    display: flex;

    flex-direction: column;

    gap: 20px;
}

.feature {

    display: flex;

    align-items: center;

    gap: 14px;
}

.feature-icon {

    width: 38px;

    height: 38px;

    display: flex;

    align-items: center;

    justify-content: center;

    border-radius: 50%;

    background: white;

    border: 1px solid #dce7de;

    color: #126b3c;

    font-size: 14px;

    font-weight: bold;
}

.feature-text strong {

    display: block;

    font-size: 13px;

    color: #244936;

    margin-bottom: 3px;
}

.feature-text span {

    font-size: 12px;

    color: #7a8a7e;
}

/* ==============================
   RIGHT
================================= */

.register-form-area {

    padding: 55px 70px;

    display: flex;

    flex-direction: column;

    justify-content: center;
}

.form-header {

    margin-bottom: 25px;
}

.form-header h2 {

    font-size: 31px;

    font-weight: 600;

    color: #173d29;

    margin-bottom: 8px;
}

.form-header p {

    font-size: 14px;

    color: #7b8780;
}

/* ==============================
   MESSAGE
================================= */

.message {

    padding: 12px 15px;

    border-radius: 8px;

    margin-bottom: 22px;

    font-size: 13px;

    border: 1px solid;
}

.message.error {

    color: #a52525;

    background: #fff5f5;

    border-color: #f1d1d1;
}

.message.success {

    color: #176b3a;

    background: #f2faf4;

    border-color: #cce6d2;
}

/* ==============================
   ROLE
================================= */

.role-select {

    width: 100%;

    height: 50px;

    padding: 0 15px;

    border: 1px solid #dce4de;

    border-radius: 9px;

    background: white;

    font-size: 14px;

    color: #173d29;

    outline: none;

    cursor: pointer;
}

.role-select:focus {

    border-color: #126b3c;

    box-shadow:
        0 0 0 3px rgba(18,107,60,0.07);
}

/* ==============================
   FORM
================================= */

.form-row {

    display: grid;

    grid-template-columns: 1fr 1fr;

    gap: 18px;
}

.form-group {

    margin-bottom: 20px;
}

.form-group label {

    display: block;

    font-size: 13px;

    font-weight: 600;

    color: #294836;

    margin-bottom: 8px;
}

.input-box {

    width: 100%;

    height: 50px;

    display: flex;

    align-items: center;

    border: 1px solid #dce4de;

    border-radius: 9px;

    background: #ffffff;

    transition: all 0.2s ease;
}

.input-box:focus-within {

    border-color: #126b3c;

    box-shadow:
        0 0 0 3px rgba(18,107,60,0.07);
}

.input-icon {

    width: 43px;

    display: flex;

    align-items: center;

    justify-content: center;

    color: #7b9182;

    font-size: 15px;
}

.input-box input {

    flex: 1;

    height: 100%;

    min-width: 0;

    border: none;

    outline: none;

    background: transparent;

    font-size: 14px;

    color: #173d29;

    padding-right: 12px;
}

.input-box input::placeholder {

    color: #a4ada7;
}

.show-password {

    width: 43px;

    height: 100%;

    border: none;

    background: transparent;

    cursor: pointer;

    color: #7b9182;

    font-size: 14px;
}

.show-password:hover {

    color: #126b3c;
}

/* ==============================
   PASSWORD NOTE
================================= */

.password-note {

    font-size: 11px;

    color: #8b958f;

    margin-top: -10px;

    margin-bottom: 20px;
}

/* ==============================
   TERMS
================================= */

.terms {

    display: flex;

    align-items: flex-start;

    gap: 8px;

    font-size: 12px;

    line-height: 1.5;

    color: #77827b;

    margin-bottom: 22px;
}

.terms input {

    margin-top: 3px;

    accent-color: #126b3c;

    cursor: pointer;
}

.terms a {

    color: #126b3c;

    text-decoration: none;

    font-weight: 600;
}

/* ==============================
   BUTTON
================================= */

.register-button {

    width: 100%;

    height: 52px;

    border: none;

    border-radius: 8px;

    background: #126b3c;

    color: white;

    font-size: 14px;

    font-weight: 700;

    cursor: pointer;

    transition: all 0.2s ease;
}

.register-button:hover {

    background: #0e5b32;

    transform: translateY(-1px);

    box-shadow:
        0 7px 18px rgba(18,107,60,0.18);
}

/* ==============================
   LOGIN LINK
================================= */

.login-link {

    text-align: center;

    margin-top: 22px;

    padding-top: 20px;

    border-top: 1px solid #edf0ed;

    font-size: 13px;

    color: #7b8580;
}

.login-link a {

    color: #126b3c;

    font-weight: 700;

    text-decoration: none;

    margin-left: 4px;
}

.login-link a:hover {

    text-decoration: underline;
}

/* ==============================
   RESPONSIVE
================================= */

@media (max-width: 850px) {

    .register-card {

        grid-template-columns: 1fr;

        max-width: 600px;
    }

    .register-info {

        padding: 35px 40px;

        min-height: 300px;

        border-right: none;

        border-bottom: 1px solid #e1e9e2;
    }

    .info-content {

        margin-top: 55px;
    }

    .info-content h1 {

        font-size: 38px;
    }

    .features {

        display: none;
    }

    .register-form-area {

        padding: 45px 40px;
    }
}

@media (max-width: 550px) {

    .register-page {

        padding: 15px;
    }

    .register-card {

        border-radius: 15px;
    }

    .register-info {

        padding: 30px;

        min-height: 230px;
    }

    .info-content {

        margin-top: 35px;
    }

    .info-content h1 {

        font-size: 31px;
    }

    .register-form-area {

        padding: 35px 25px;
    }

    .form-row {

        grid-template-columns: 1fr;

        gap: 0;
    }

    .form-header h2 {

        font-size: 27px;
    }
}

</style>

</head>

<body>

<div class="register-page">

    <div class="register-card">


        <!-- ==============================
             LEFT INFORMATION
        ================================= -->

        <div class="register-info">

            <a href="index.php"
               class="brand">

                <span class="brand-mark">
                    P
                </span>

                Plantora

            </a>


            <div class="info-content">

                <div class="label">
                    WELCOME TO PLANTORA
                </div>

                <h1>

                    Grow something

                    <span>
                        beautiful.
                    </span>

                </h1>

                <p>

                    Create your account and discover
                    everything you need to bring more
                    greenery into your space.

                </p>


                <div class="features">


                    <div class="feature">

                        <div class="feature-icon">
                            ✓
                        </div>

                        <div class="feature-text">

                            <strong>
                                Easy Shopping
                            </strong>

                            <span>
                                Find everything for your garden.
                            </span>

                        </div>

                    </div>


                    <div class="feature">

                        <div class="feature-icon">
                            ✓
                        </div>

                        <div class="feature-text">

                            <strong>
                                Secure Account
                            </strong>

                            <span>
                                Your information stays protected.
                            </span>

                        </div>

                    </div>


                    <div class="feature">

                        <div class="feature-icon">
                            ✓
                        </div>

                        <div class="feature-text">

                            <strong>
                                Order Tracking
                            </strong>

                            <span>
                                Keep track of every purchase.
                            </span>

                        </div>

                    </div>


                </div>

            </div>

        </div>


        <!-- ==============================
             RIGHT FORM
        ================================= -->

        <div class="register-form-area">


            <div class="form-header">

                <h2>
                    Create your account
                </h2>

                <p>
                    Enter your details to get started with Plantora.
                </p>

            </div>


            <?php if ($message != ""): ?>

                <div class="message
                    <?php echo $message_type; ?>">

                    <?php
                    echo htmlspecialchars($message);
                    ?>

                </div>

            <?php endif; ?>


            <form method="POST"
                  action="">


                <!-- ROLE -->

                <div class="form-group">

                    <label for="role">
                        Register As
                    </label>

                    <select
                        name="role"
                        id="role"
                        class="role-select"
                        required
                    >

                        <option value="">
                            Select your role
                        </option>

                        <option value="Customer"
                            <?php
                            if (
                                isset($_POST["role"]) &&
                                $_POST["role"] == "Customer"
                            ) echo "selected";
                            ?>>
                            Customer
                        </option>

                        <option value="Supplier"
                            <?php
                            if (
                                isset($_POST["role"]) &&
                                $_POST["role"] == "Supplier"
                            ) echo "selected";
                            ?>>
                            Supplier
                        </option>

                        <option value="Admin"
                            <?php
                            if (
                                isset($_POST["role"]) &&
                                $_POST["role"] == "Admin"
                            ) echo "selected";
                            ?>>
                            Admin
                        </option>

                    </select>

                </div>


                <!-- NAME -->

                <div class="form-group">

                    <label for="name">
                        Full Name
                    </label>

                    <div class="input-box">

                        <span class="input-icon">
                            ◯
                        </span>

                        <input
                            type="text"
                            id="name"
                            name="name"
                            placeholder="Enter your full name"
                            value="<?php
                                echo isset($_POST["name"])
                                ? htmlspecialchars($_POST["name"])
                                : "";
                            ?>"
                            required
                        >

                    </div>

                </div>


                <!-- EMAIL + PHONE -->

                <div class="form-row">


                    <div class="form-group">

                        <label for="email">
                            Email Address
                        </label>

                        <div class="input-box">

                            <span class="input-icon">
                                @
                            </span>

                            <input
                                type="email"
                                id="email"
                                name="email"
                                placeholder="Enter your email"
                                value="<?php
                                    echo isset($_POST["email"])
                                    ? htmlspecialchars($_POST["email"])
                                    : "";
                                ?>"
                                required
                            >

                        </div>

                    </div>


                    <div class="form-group">

                        <label for="phone">
                            Phone Number
                        </label>

                        <div class="input-box">

                            <span class="input-icon">
                                #
                            </span>

                            <input
                                type="tel"
                                id="phone"
                                name="phone"
                                placeholder="10-digit number"
                                maxlength="10"
                                value="<?php
                                    echo isset($_POST["phone"])
                                    ? htmlspecialchars($_POST["phone"])
                                    : "";
                                ?>"
                                required
                            >

                        </div>

                    </div>

                </div>


                <!-- PASSWORD -->

                <div class="form-row">


                    <div class="form-group">

                        <label for="password">
                            Password
                        </label>

                        <div class="input-box">

                            <span class="input-icon">
                                •••
                            </span>

                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Enter password"
                                required
                            >

                            <button
                                type="button"
                                class="show-password"
                                onclick="togglePassword(
                                    'password',
                                    this
                                )"
                            >
                                ◉
                            </button>

                        </div>

                    </div>


                    <!-- CONFIRM PASSWORD -->

                    <div class="form-group">

                        <label for="confirm_password">
                            Confirm Password
                        </label>

                        <div class="input-box">

                            <span class="input-icon">
                                •••
                            </span>

                            <input
                                type="password"
                                id="confirm_password"
                                name="confirm_password"
                                placeholder="Confirm password"
                                required
                            >

                            <button
                                type="button"
                                class="show-password"
                                onclick="togglePassword(
                                    'confirm_password',
                                    this
                                )"
                            >
                                ◉
                            </button>

                        </div>

                    </div>

                </div>


                <div class="password-note">

                    Password must contain at least 6 characters.

                </div>


                <!-- TERMS -->

                <label class="terms">

                    <input
                        type="checkbox"
                        required
                    >

                    <span>

                        I agree to Plantora's

                        <a href="#">
                            Terms & Conditions
                        </a>

                        and

                        <a href="#">
                            Privacy Policy
                        </a>.

                    </span>

                </label>


                <!-- BUTTON -->

                <button
                    type="submit"
                    class="register-button"
                >

                    Create Account

                    <span>
                        →
                    </span>

                </button>


            </form>


            <!-- LOGIN -->

            <div class="login-link">

                Already have an account?

                <a href="login.php">
                    Login
                </a>

            </div>


        </div>

    </div>

</div>


<script>

function togglePassword(id, button) {

    const input =
        document.getElementById(id);

    if (input.type === "password") {

        input.type = "text";

        button.textContent = "○";

    } else {

        input.type = "password";

        button.textContent = "◉";

    }

}

</script>

</body>

</html>