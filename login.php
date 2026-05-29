<?php
session_start();
include('connect.php');

$error_message = '';
$success_message = '';

// Retrieve theme settings from the database regardless of login attempt
$theme_query = "SELECT bg_color1, bg_color2, font_color, logo FROM theme LIMIT 1";
$theme_result = $conn->query($theme_query);
$themeData = $theme_result->fetch_assoc();
$bg_color1 = $themeData['bg_color1'] ?? '#cfc0a8'; 
$bg_color2 = $themeData['bg_color2'] ?? '#e9e2db';
$font_color = $themeData['font_color'] ?? '#391e10'; 
$logo = $themeData['logo'] ?? 'logo/logomike.png';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (empty($email) || empty($password)) {
        $error_message = 'Both email and password are required.';
    } else {
        // Check in user account table
        $stmt = $conn->prepare("SELECT * FROM user_account WHERE Email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();

            // Check if account is blocked
            if ($user['statuss'] == 'Blocked') {
                $error_message = 'This account is blocked due to multiple failed login attempts.';
                // Change the verification status to notVerified
                $stmt = $conn->prepare("UPDATE user_account SET statuss = 'Blocked', verify = 'notVerified' WHERE Email = ?");
                $stmt->bind_param("s", $email);
                $stmt->execute();
            } else {
                // Check for failed attempts and block account if necessary
                if ($user['failed_attempts'] >= 4) {
                    $stmt = $conn->prepare("UPDATE user_account SET statuss = 'Blocked', verify = 'notVerified' WHERE Email = ?");
                    $stmt->bind_param("s", $email);
                    $stmt->execute();
                    $error_message = 'Your account has been blocked due to multiple failed login attempts.';
                } else {
                    // Verify password
                    if (password_verify($password, $user['Password'])) {
                        // Reset failed attempts on successful login
                        $stmt = $conn->prepare("UPDATE user_account SET failed_attempts = 0 WHERE Email = ?");
                        $stmt->bind_param("s", $email);
                        $stmt->execute();

                        $_SESSION['user_id'] = $user['id']; 
                        $_SESSION['user_email'] = $user['Email'];
                        $_SESSION['user_name'] = $user['Fname'] . ' ' . $user['Lname'];

                        header("Location: homes.php");
                        exit;
                    } else {
                        // Increment failed attempts
                        $stmt = $conn->prepare("UPDATE user_account SET failed_attempts = failed_attempts + 1 WHERE Email = ?");
                        $stmt->bind_param("s", $email);
                        $stmt->execute();

                        $error_message = 'Incorrect password. Please try again.';
                    }
                }
            }
        } else {
            // Check in admin account table (No failed attempts logic)
            $stmt = $conn->prepare("SELECT * FROM admin_account WHERE Email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $admin = $result->fetch_assoc();

                // Verify password
                if (password_verify($password, $admin['Password'])) {
                    $_SESSION['admin_id'] = $admin['id'];  
                    $_SESSION['admin_email'] = $admin['Email'];
                    $_SESSION['admin_name'] = $admin['Fname'] . ' ' . $admin['Lname'];

                    header("Location: dashboard.php");
                    exit;
                } else {
                    $error_message = 'Incorrect password. Please try again.';
                }
            } else {
                $error_message = 'No account found with this email address.';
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
    <link href="https://cdn.jsdelivr.net/npm/boxicons@2.0.5/css/boxicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="login.css">
    <title>Login Form Responsive</title>
    <style>
        .errormess {
            color: red;
            margin-bottom: 30px;
        }

        :root {
            --font-color-primary: <?= htmlspecialchars($font_color) ?>; 
            --background-color-primary: <?= htmlspecialchars($bg_color1) ?>;
            --background-color-secondary: <?= htmlspecialchars($bg_color2) ?>;
        }
    </style>
</head>
<body>
<nav class="navbar">
    <div class="navbar__logo">
        <a href="homes.php">
            <img src="<?= htmlspecialchars($logo) ?>" alt="logo">
        </a>
    </div>
    <div class="navbar__btn">
        <ul id="navbar__menu">
            <li><a href="homes.php">HOME</a></li>
            <li><a href="aboutus.php">ABOUT US</a></li>
            <li><a href="menu.php">MENU</a></li>
            <li><a href="contactus.php">CONTACT US</a></li>
        </ul>
    </div>
    <div class="user">
        <i class="bx bx-cart cart-icon"></i>
        <!-- Profile Image -->
        <img src="uploads/noprofile.jpg" alt="user" class="user" onclick="toggleMenu()">
    </div>
    <div class="drop-down" id="subMenu">
        <div class="drop-menu">
            <div class="useraccount">
                <img src="uploads/noprofile.jpg" alt="user" class="user">
                <div class="userinfo">
                    <h3>Not Signed-in
                    </h3>
                </div>
            </div>
            <hr>
        </div>
    </div>
</nav>

<div class="form-container">
    <div class="close-btn">
        <a href="homes.php"><i class="bx bx-x"></i></a>
    </div>

    <div class="form-image">
        <img src="images/girlpicc.png" alt="Login Image">
    </div>

    <div class="l-form">
        <form action="login.php" method="POST" class="form__content">
            <h1 class="form__title">Login here</h1>
            <p>Don't have an account? <a href="reg.php">Create one here</a></p>

            <!-- Display the error message if set -->
            <?php if ($error_message): ?>
                <p class="errormess"><?= $error_message ?></p>
            <?php endif; ?>

            <div class="form__div pad">
                <i class="bx bx-user-circle form__icon"></i>
                <input type="email" class="form__input" placeholder=" " id="email" name="email" value="<?= isset($email) ? htmlspecialchars($email) : '' ?>" required>
                <label for="email" class="form__label">Email</label>
            </div>

            <div class="form__div">
                <i class="bx bx-lock-alt form__icon"></i>
                <input type="password" class="form__input" placeholder=" " id="password" name="password" required>
                <label for="password" class="form__label">Password</label>
            </div>

            <a href="confirmemail.php" class="form__forgot">Forgot Password?</a>

            <button type="submit" class="form__button">Login</button>
        </form>
    </div>
</div>
<script>
        let subMenu = document.getElementById("subMenu");

        function toggleMenu() {
            subMenu.classList.toggle("open-menu");
        }
    </script>

</body>
</html>
