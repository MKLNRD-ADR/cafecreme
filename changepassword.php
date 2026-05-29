<?php
session_start();
include('connect.php');

$error_message = '';
$success_message = '';

$theme_query = "SELECT bg_color1, bg_color2, font_color, logo FROM theme LIMIT 1";
$theme_result = $conn->query($theme_query);
$themeData = $theme_result->fetch_assoc();
$bg_color1 = $themeData['bg_color1'] ?? '#cfc0a8'; 
$bg_color2 = $themeData['bg_color2'] ?? '#e9e2db';
$font_color = $themeData['font_color'] ?? '#391e10'; 
$logo = $themeData['logo'] ?? 'logo/logomike.png';

// Check if the form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);
    
    // Check if both fields are filled
    if (empty($new_password) || empty($confirm_password)) {
        $error_message = 'Both new password and confirm password are required.';
    } else {
        
        // Check if the new password matches the confirm password
        if ($new_password === $confirm_password) {
            $email = $_SESSION['user_email']; // Get the email from the session
            
            // Hash the new password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            // Update the password in the database using the email
            $stmt = $conn->prepare("UPDATE user_account SET Password = ? WHERE Email = ?");
            $stmt->bind_param("ss", $hashed_password, $email);
            $stmt->execute();
            
            $success_message = 'Password changed successfully!';

            // Redirect to login page after a successful password change
            header("Location: login.php");
            exit();
        } else {
            $error_message = 'New password and confirm password do not match.';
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
    <style>
        :root {
            --font-color-primary: <?= htmlspecialchars($font_color) ?>; 
            --background-color-primary: <?= htmlspecialchars($bg_color1) ?>;
            --background-color-secondary: <?= htmlspecialchars($bg_color2) ?>;
        }
    </style>
    <title>Change Password</title>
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
            <a href="otpreset.php"><i class="bx bx-x"></i></a>
        </div>

        <div class="form-image">
            <img src="images/girlpicc.png" alt="Password Change Image">
        </div>

        <div class="l-form">
            <form action="changepassword.php" method="POST" class="form__content">
                <h1 class="form__title">Change Your Password</h1>
                <p>Remember your password? <a href="login.php">Login here</a></p>

                <!-- Display error or success message -->
                <?php if ($error_message): ?>
                    <p class="errormess"><?= $error_message ?></p>
                <?php endif; ?>
                <?php if ($success_message): ?>
                    <p style="color: green;"><?= $success_message ?></p>
                <?php endif; ?>

                <div class="form__div">
                    <i class="bx bx-lock form__icon"></i>
                    <input type="password" class="form__input" placeholder=" " id="new_password" name="new_password" required>
                    <label for="new_password" class="form__label">New Password</label>
                </div>

                <div class="form__div">
                    <i class="bx bx-lock form__icon"></i>
                    <input type="password" class="form__input" placeholder=" " id="confirm_password" name="confirm_password" required>
                    <label for="confirm_password" class="form__label">Confirm New Password</label>
                </div>

                <input type="submit" class="form__button" value="Change Password">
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
