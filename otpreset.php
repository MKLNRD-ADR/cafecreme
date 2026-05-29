<?php
session_start();
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'C:\xampp\htdocs\PHPMailer\src\Exception.php';
require 'C:\xampp\htdocs\PHPMailer\src\PHPMailer.php';
require 'C:\xampp\htdocs\PHPMailer\src\SMTP.php';

$error_message = '';
$success_message = '';

$theme_query = "SELECT bg_color1, bg_color2, font_color, logo FROM theme LIMIT 1";
$theme_result = $conn->query($theme_query);
$themeData = $theme_result->fetch_assoc();
$bg_color1 = $themeData['bg_color1'] ?? '#cfc0a8'; 
$bg_color2 = $themeData['bg_color2'] ?? '#e9e2db';
$font_color = $themeData['font_color'] ?? '#391e10'; 
$logo = $themeData['logo'] ?? 'logo/logomike.png';

if (!isset($_SESSION['otp']) || !isset($_SESSION['email'])) {
    $error_message = "Session expired. Please request a new OTP.";
} else {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Concatenate all OTP digits into one string
        $entered_otp = implode('', array_map('trim', $_POST['otp']));

        // Ensure the OTP is stored as a string
        $stored_otp = (string)$_SESSION['otp']; 

        // Compare the entered OTP with the stored OTP
        if ($entered_otp === $stored_otp) {
            $_SESSION['temp_user'] = $_SESSION['email'];
            header("Location: changepassword.php");
            exit;
        } else {
            $error_message = "Incorrect OTP. Please try again.";
        }
    }

    // Handle OTP resend
    if (isset($_GET['resend'])) {
        $new_otp = rand(100000, 999999);
        $_SESSION['otp'] = (string)$new_otp;  // Store as string to prevent type mismatch

        // Send the new OTP via email
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'skye2718418@gmail.com';
            $mail->Password = 'ftjuptpjqprsocqk';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;

            $mail->setFrom('skye2718418@gmail.com', 'Cafe Creme');
            $mail->addAddress($_SESSION['email']);

            $mail->isHTML(true);
            $mail->Subject = 'Your New OTP Code';
            $mail->Body = "
    <html>
    <head>
        <style>
            body {
                font-family: Arial, sans-serif;
                background-color: #cfc0a8;
                margin: 0;
                padding: 0;
            }
            .email-container {
                width: 100%;
                max-width: 600px;
                margin: 0 auto;
                background-color: #e9e2db;
                padding: 20px;
                border-radius: 8px;
                box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            }
            .email-header {
                background-color: #e9e2db;
                color: #391e10;
                padding: 10px 0;
                text-align: center;
                border: 1px solid #391e10;
                font-size: 24px;
            }
            .email-body {
                padding: 20px;
                font-size: 16px;
                color: #391e10;
                line-height: 1.6;
            }
            .otp {
                font-size: 28px;
                font-weight: bold;
                color: #391e10;
                text-align: center;
                margin: 20px 0;
                padding: 15px;
                background-color: #e9e2db;
                border: 1px solid #391e10;
            }
            .email-footer {
                text-align: center;
                font-size: 14px;
                color: #391e10;
                margin-top: 20px;
            }
            .email-footer a {
                color: #391e10;
                text-decoration: none;
            }
        </style>
    </head>
    <body>
        <div class='email-container'>
            <div class='email-header'>
                New OTP Code
            </div>
            <div class='email-body'>
                <p>Hello,</p>
                <p>You have requested a new One-Time Password (OTP). Please use the following OTP to continue the process:</p>
                <div class='otp'>" . $_SESSION['otp'] . "</div>
                <p>This OTP replaces the previous one and is valid for 15 minutes. Please enter it on the OTP verification page.</p>
            </div>
            <div class='email-footer'>
                <p>If you did not request this, please ignore this email or <a href='mailto:support@cafecreme.com'>contact support</a>.</p>
            </div>
        </div>
    </body>
    </html>
";


            $mail->send();
            $success_message = "A new OTP has been sent to your email.";
        } catch (Exception $e) {
            $error_message = "Failed to resend OTP. Try again later.";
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
    <link rel="stylesheet" href="otpemail.css">
    <style>
        :root {
            --font-color-primary: <?= htmlspecialchars($font_color) ?>; 
            --background-color-primary: <?= htmlspecialchars($bg_color1) ?>;
            --background-color-secondary: <?= htmlspecialchars($bg_color2) ?>;
        }
    </style>
    <title>OTP Form</title>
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
            <a href="confirmemail.php"><i class="bx bx-x"></i></a>
        </div>
        <div class="form-image">
            <img src="images/otpgirl.png" alt="OTP Image">
        </div>
        <div class="l-form">
            <form action="otpreset.php" method="POST" class="form__content">
                <h1 class="form__title">Enter OTP</h1>
                <p>Enter the OTP sent to your email</p>

                <?php if ($error_message): ?>
                    <p style="color: red;"><?= $error_message ?></p>
                <?php endif; ?>
                <?php if ($success_message): ?>
                    <p style="color: green;"><?= $success_message ?></p>
                <?php endif; ?>

                <div class="otp-container">
                    <input type="text" maxlength="1" class="otp-input" name="otp[]" required>
                    <input type="text" maxlength="1" class="otp-input" name="otp[]" required>
                    <input type="text" maxlength="1" class="otp-input" name="otp[]" required>
                    <input type="text" maxlength="1" class="otp-input" name="otp[]" required>
                    <input type="text" maxlength="1" class="otp-input" name="otp[]" required>
                    <input type="text" maxlength="1" class="otp-input" name="otp[]" required>
                </div>

                <a href="otpreset.php?resend=true" class="form__forgot">Resend OTP</a>
                <input type="submit" class="form__button" value="Verify OTP">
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
