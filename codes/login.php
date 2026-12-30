```php
<?php
session_start();
require_once "includes/db.php";

$message = "";

/* ==============================
   LOGIN PROCESS
================================= */

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST["email"]);
    $password = $_POST["password"];
    $role = trim($_POST["role"]);

    /* Validate role */
    $allowed_roles = ["Customer", "Supplier", "Admin"];

    if (!in_array($role, $allowed_roles)) {

        $message = "Please select a valid role.";

    } else {

        /* Find user */
        $stmt = $conn->prepare(
            "SELECT user_id, name, email, phone, password, role, status
             FROM users
             WHERE email = ? AND role = ?"
        );

        $stmt->bind_param("ss", $email, $role);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows == 1) {

            $user = $result->fetch_assoc();

            /* Check account status */
            if ($user["status"] != 1) {

                $message = "Your account is inactive.";

            } else {

                /* Check password */
                if (password_verify($password, $user["password"])) {

                    /* Store session */
                    $_SESSION["user_id"] = $user["user_id"];
                    $_SESSION["user_name"] = $user["name"];
                    $_SESSION["user_email"] = $user["email"];
                    $_SESSION["user_role"] = $user["role"];

                    /* ==============================
                       ROLE BASED REDIRECT
                    ================================= */

                    if ($user["role"] == "Admin") {

                        header("Location: admin/dashboard.php");
                        exit();

                    } elseif ($user["role"] == "Supplier") {

                        header("Location: supplier/dashboard.php");
                        exit();

                    } else {

                        header("Location: index.php");
                        exit();
                    }

                } else {

                    $message = "Incorrect password.";
                }
            }

        } else {

            $message = "No account found for the selected role.";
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

    <title>Login | Plantora</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            color: #183b29;
        }

        /* ==============================
           PAGE
        ================================= */

        .login-page {
            min-height: 100vh;
            width: 100%;

            display: flex;
            align-items: center;
            justify-content: center;

            padding: 40px 20px;

            background:
                radial-gradient(circle at 10% 10%,
                    rgba(190, 220, 195, 0.45),
                    transparent 30%),
                radial-gradient(circle at 90% 90%,
                    rgba(205, 228, 207, 0.5),
                    transparent 30%),
                #f5f9f5;
        }

        /* ==============================
           CARD
        ================================= */

        .login-card {
            width: 100%;
            max-width: 1050px;
            min-height: 620px;

            display: flex;

            background: rgba(255, 255, 255, 0.97);

            border-radius: 28px;
            overflow: hidden;

            box-shadow:
                0 25px 70px rgba(29, 78, 48, 0.12),
                0 5px 20px rgba(29, 78, 48, 0.06);
        }

        /* ==============================
           LEFT SIDE
        ================================= */

        .login-left {
            width: 46%;

            position: relative;

            padding: 55px;

            overflow: hidden;

            display: flex;
            flex-direction: column;

            background:
                linear-gradient(145deg,
                    #e4f2e6,
                    #cfe7d3);
        }

        .brand {
            display: flex;
            align-items: center;

            gap: 10px;

            color: #126b3c;

            font-size: 29px;
            font-weight: 700;
        }

        .brand-icon {
            font-size: 31px;
        }

        .welcome-content {
            margin-top: 95px;

            max-width: 390px;

            position: relative;
            z-index: 2;
        }

        .small-heading {
            display: inline-block;

            font-size: 12px;
            font-weight: 700;

            letter-spacing: 2px;

            color: #4c805f;

            margin-bottom: 16px;
        }

        .welcome-content h1 {
            font-size: 48px;

            line-height: 1.1;

            color: #153d28;

            margin-bottom: 20px;

            letter-spacing: -1.5px;
        }

        .welcome-content h1 span {
            display: block;
            color: #126b3c;
        }

        .welcome-content p {
            color: #54705e;

            font-size: 16px;

            line-height: 1.7;

            max-width: 350px;
        }

        /* Decorative plant */

        .plant-decoration {
            position: absolute;

            width: 250px;
            height: 300px;

            right: 20px;
            bottom: -40px;
        }

        .stem {
            position: absolute;

            width: 5px;
            height: 240px;

            background: #548b62;

            left: 125px;
            bottom: 0;

            border-radius: 10px;

            transform: rotate(7deg);
        }

        .leaf-shape {
            position: absolute;

            width: 95px;
            height: 45px;

            background: #77ad82;

            border-radius: 100% 0 100% 0;
        }

        .leaf-left {
            left: 32px;
            top: 100px;

            transform: rotate(-30deg);
        }

        .leaf-right {
            right: 15px;
            top: 65px;

            transform: rotate(25deg);
        }

        .leaf-left-two {
            left: 20px;
            top: 165px;

            transform: rotate(-35deg);

            background: #659d72;
        }

        .leaf-right-two {
            right: 5px;
            top: 135px;

            transform: rotate(28deg);

            background: #659d72;
        }

        /* ==============================
           RIGHT SIDE
        ================================= */

        .login-right {
            width: 54%;

            padding: 70px 80px;

            display: flex;
            flex-direction: column;

            justify-content: center;
        }

        .login-heading {
            margin-bottom: 30px;
        }

        .login-heading h2 {
            font-size: 34px;

            color: #173d29;

            margin-bottom: 9px;
        }

        .login-heading p {
            color: #718078;

            font-size: 15px;
        }

        /* ==============================
           MESSAGE
        ================================= */

        .error-message {
            width: 100%;

            display: flex;
            align-items: center;

            gap: 10px;

            padding: 13px 15px;

            margin-bottom: 22px;

            border-radius: 10px;

            background: #fff0f0;

            border: 1px solid #ffd0d0;

            color: #b42318;

            font-size: 14px;
        }

        .error-icon {
            width: 20px;
            height: 20px;

            display: flex;
            align-items: center;
            justify-content: center;

            border-radius: 50%;

            background: #d92d20;

            color: white;

            font-size: 12px;
            font-weight: bold;
        }

        /* ==============================
           FORM
        ================================= */

        .login-form {
            width: 100%;
        }

        .form-group {
            margin-bottom: 21px;
        }

        .form-group label {
            display: block;

            font-size: 14px;

            font-weight: 600;

            color: #294836;

            margin-bottom: 9px;
        }

        /* Role select */

        .role-select {
            width: 100%;

            height: 52px;

            padding: 0 15px;

            border: 1px solid #d9e2dc;

            border-radius: 12px;

            background: #fbfdfb;

            font-size: 15px;

            color: #193a27;

            outline: none;

            cursor: pointer;
        }

        .role-select:focus {
            border-color: #318451;

            box-shadow:
                0 0 0 4px rgba(49, 132, 81, 0.09);
        }

        /* Input */

        .input-box {
            width: 100%;

            height: 52px;

            display: flex;
            align-items: center;

            border: 1px solid #d9e2dc;

            border-radius: 12px;

            background: #fbfdfb;

            transition: all 0.25s ease;
        }

        .input-box:focus-within {
            border-color: #318451;

            background: white;

            box-shadow:
                0 0 0 4px rgba(49, 132, 81, 0.09);
        }

        .input-icon {
            width: 48px;

            display: flex;
            justify-content: center;

            font-size: 17px;

            opacity: 0.7;
        }

        .input-box input {
            flex: 1;

            height: 100%;

            border: none;

            outline: none;

            background: transparent;

            font-size: 15px;

            color: #193a27;

            padding-right: 12px;
        }

        .input-box input::placeholder {
            color: #a0aaa4;
        }

        .show-password {
            width: 48px;
            height: 100%;

            border: none;

            background: transparent;

            cursor: pointer;

            font-size: 17px;

            opacity: 0.65;
        }

        .show-password:hover {
            opacity: 1;
        }

        /* ==============================
           OPTIONS
        ================================= */

        .form-options {
            display: flex;

            justify-content: space-between;

            align-items: center;

            margin-top: 5px;
            margin-bottom: 25px;

            font-size: 13px;

            width: 100%;
        }

        .remember {
            display: flex;
            align-items: center;

            gap: 7px;

            color: #64736a;

            cursor: pointer;
        }

        .remember input {
            width: 15px;
            height: 15px;

            accent-color: #126b3c;

            cursor: pointer;
        }

        /* Forgot Password */

        .Forgot-password {
            color: #126b3c;

            text-decoration: none;

            font-weight: 600;

            font-size: 13px;
        }

        .Forgot-password:hover {
            color: #0b4f2b;

            text-decoration: underline;
        }

        /* ==============================
           BUTTON
        ================================= */

        .login-button {
            width: 100%;

            height: 54px;

            border: none;

            border-radius: 12px;

            background:
                linear-gradient(135deg,
                    #126b3c,
                    #19804a);

            color: white;

            font-size: 15px;

            font-weight: 700;

            cursor: pointer;

            display: flex;
            align-items: center;
            justify-content: center;

            gap: 14px;

            box-shadow:
                0 8px 20px rgba(18, 107, 60, 0.20);

            transition: all 0.25s ease;
        }

        .login-button:hover {
            transform: translateY(-2px);

            box-shadow:
                0 12px 25px rgba(18, 107, 60, 0.28);
        }

        .arrow {
            font-size: 20px;
        }

        /* ==============================
           REGISTER
        ================================= */

        .register-section {
            text-align: center;

            margin-top: 28px;

            color: #7a867e;

            font-size: 14px;
        }

        .register-section a {
            color: #126b3c;

            font-weight: 700;

            text-decoration: none;

            margin-left: 5px;
        }

        .register-section a:hover {
            text-decoration: underline;
        }

        /* ==============================
           RESPONSIVE
        ================================= */

        @media (max-width: 850px) {

            .login-card {
                max-width: 600px;

                flex-direction: column;
            }

            .login-left {
                width: 100%;

                min-height: 270px;

                padding: 35px 40px;
            }

            .welcome-content {
                margin-top: 40px;
            }

            .welcome-content h1 {
                font-size: 36px;
            }

            .welcome-content p {
                display: none;
            }

            .plant-decoration {
                transform: scale(0.7);

                right: -15px;
                bottom: -90px;
            }

            .login-right {
                width: 100%;

                padding: 45px 40px;
            }
        }

        @media (max-width: 500px) {

            .login-page {
                padding: 15px;
            }

            .login-card {
                border-radius: 20px;
            }

            .login-left {
                min-height: 220px;

                padding: 28px;
            }

            .brand {
                font-size: 25px;
            }

            .welcome-content {
                margin-top: 28px;
            }

            .welcome-content h1 {
                font-size: 30px;
            }

            .login-right {
                padding: 35px 25px;
            }

            .login-heading h2 {
                font-size: 28px;
            }

            .form-options {
                font-size: 12px;
            }

            .Forgot-password {
                font-size: 12px;
            }
        }

    </style>

</head>

<body>

    <div class="login-page">

        <div class="login-card">

            <!-- LEFT -->

            <div class="login-left">

                <div class="brand">

                    <span class="brand-icon">🌿</span>

                    <span>Plantora</span>

                </div>

                <div class="welcome-content">

                    <span class="small-heading">
                        WELCOME BACK
                    </span>

                    <h1>
                        Grow your
                        <span>green world.</span>
                    </h1>

                    <p>
                        Login to your Plantora account and
                        continue your journey towards a
                        greener and happier space.
                    </p>

                </div>

                <div class="plant-decoration">

                    <div class="stem"></div>

                    <div class="leaf-shape leaf-left"></div>

                    <div class="leaf-shape leaf-right"></div>

                    <div class="leaf-shape leaf-left-two"></div>

                    <div class="leaf-shape leaf-right-two"></div>

                </div>

            </div>


            <!-- RIGHT -->

            <div class="login-right">

                <div class="login-heading">

                    <h2>
                        Welcome back!
                    </h2>

                    <p>
                        Please enter your details to login.
                    </p>

                </div>


                <?php if ($message != ""): ?>

                    <div class="error-message">

                        <span class="error-icon">
                            !
                        </span>

                        <span>
                            <?php
                            echo htmlspecialchars($message);
                            ?>
                        </span>

                    </div>

                <?php endif; ?>


                <form method="POST" action="" class="login-form">


                    <!-- ROLE -->

                    <div class="form-group">

                        <label for="role">
                            Login As
                        </label>

                        <select name="role" id="role" class="role-select" required>

                            <option value="">
                                Select your role
                            </option>

                            <option value="Customer"
                                <?php
                                if (
                                    isset($_POST["role"]) &&
                                    $_POST["role"] == "Customer"
                                ) {
                                    echo "selected";
                                }
                                ?>>
                                Customer
                            </option>

                            <option value="Supplier"
                                <?php
                                if (
                                    isset($_POST["role"]) &&
                                    $_POST["role"] == "Supplier"
                                ) {
                                    echo "selected";
                                }
                                ?>>
                                Supplier
                            </option>

                            <option value="Admin"
                                <?php
                                if (
                                    isset($_POST["role"]) &&
                                    $_POST["role"] == "Admin"
                                ) {
                                    echo "selected";
                                }
                                ?>>
                                Admin
                            </option>

                        </select>

                    </div>


                    <!-- EMAIL -->

                    <div class="form-group">

                        <label for="email">
                            Email Address
                        </label>

                        <div class="input-box">

                            <span class="input-icon">
                                ✉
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


                    <!-- PASSWORD -->

                    <div class="form-group">

                        <label for="password">
                            Password
                        </label>

                        <div class="input-box">

                            <span class="input-icon">
                                🔒
                            </span>

                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Enter your password"
                                required
                            >

                            <button
                                type="button"
                                class="show-password"
                                onclick="togglePassword()"
                            >
                                👁
                            </button>

                        </div>

                    </div>


                    <!-- OPTIONS -->

                    <div class="form-options">

                        <label class="remember">

                            <input
                                type="checkbox"
                                name="remember"
                            >

                            <span>
                                Remember me
                            </span>

                        </label>

                        <a
                            href="forgot_password.php"
                            class="Forgot-password"
                        >
                            Forgot Password?
                        </a>

                    </div>


                    <!-- LOGIN BUTTON -->

                    <button
                        type="submit"
                        class="login-button"
                    >

                        <span>
                            Login to Plantora
                        </span>

                        <span class="arrow">
                            →
                        </span>

                    </button>

                </form>


                <!-- REGISTER -->

                <div class="register-section">

                    <span>
                        Don't have an account?
                    </span>

                    <a href="register.php">
                        Create an account
                    </a>

                </div>

            </div>

        </div>

    </div>


    <script>

        function togglePassword() {

            const password =
                document.getElementById("password");

            const button =
                document.querySelector(".show-password");

            if (password.type === "password") {

                password.type = "text";

                button.textContent = "🙈";

            } else {

                password.type = "password";

                button.textContent = "👁";
            }
        }

    </script>

</body>

</html>
```
s