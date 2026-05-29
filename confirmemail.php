<?php
session_start();
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../PHPMailer/src/Exception.php';
require '../PHPMailer/src/PHPMailer.php';
require '../PHPMailer/src/SMTP.php';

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

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);

    // Check if email exists and get Fname and Lname
    $stmt = $conn->prepare("SELECT Fname, Lname FROM user_account WHERE Email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $fname = $row['Fname'];
        $lname = $row['Lname'];

        // Generate OTP and store it in session
        $otp = rand(100000, 999999);
        $_SESSION['otp'] = $otp;
        $_SESSION['email'] = $email;

        // Set up PHPMailer
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'skye2718418@gmail.com';
            $mail->Password = 'ftjuptpjqprsocqk'; // App-specific password
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;

            $mail->setFrom('skye2718418@gmail.com', 'Cafe Creme');
            $mail->addAddress($email);

            $mail->isHTML(true);
            $mail->Subject = 'Your OTP Code';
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
                Password Reset OTP
            </div>
            <div class='email-body'>
                <p>Dear $fname $lname,</p>
                <p>You have requested to reset your password. Please use the following One-Time Password (OTP) to complete the process:</p>
                <div class='otp'>$otp</div>
                <p>This OTP is valid for 15 minutes. If you did not request a password reset, please ignore this email or <a href='mailto:support@cafecreme.com'>contact support</a>.</p>
            </div>
            <div class='email-footer'>
                <p>Thank you for using Cafe Creme.</p>
            </div>
        </div>
    </body>
    </html>
";

            $mail->send();

            $success_message = "OTP has been sent to your email.";

            // Redirect to OTP page
            echo "<script>
                alert('OTP has been sent to the email you provided.');
                window.location.href = 'otpreset.php';
            </script>";
            exit;
        } catch (Exception $e) {
            $error_message = "Failed to send OTP. Error: " . $mail->ErrorInfo;
        }
    } else {
        $error_message = "No account found with this email.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/boxicons@2.0.5/css/boxicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="confirmemail.css">
    <title>Confirm Your Email</title>
    <style>
        .errormess {
            color: red;
            margin-bottom: 30px;
        }
        .successmess {
            color: green;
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
            <a href="login.php"><i class="bx bx-x"></i></a>
        </div>

        <div class="form-image">
            <img src="images/girlthnik.png" alt="Confirm Email Image">
        </div>

        <div class="l-form">
            <form action="confirmemail.php" method="POST" class="form__content">
                <h1 class="form__title">Confirm Your Email</h1>
                <p>Please enter your email to confirm.</p>

                <?php if ($error_message): ?>
                    <p class="errormess"><?= $error_message ?></p>
                <?php endif; ?>
                <?php if ($success_message): ?>
                    <p class="successmess"><?= $success_message ?></p>
                <?php endif; ?>

                <div class="form__div">
                    <i class="bx bx-envelope form__icon"></i>
                    <input type="email" class="form__input" placeholder=" " id="email" name="email" required>
                    <label for="email" class="form__label">Email Address</label>
                </div>
                <input type="submit" class="form__button" value="Confirm Email">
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
