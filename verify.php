<?php
session_start();
include('connect.php');

$theme_query = "SELECT bg_color1, bg_color2, font_color, logo FROM theme LIMIT 1";
$theme_result = $conn->query($theme_query);
$themeData = $theme_result->fetch_assoc();
$bg_color1 = $themeData['bg_color1'] ?? '#cfc0a8'; 
$bg_color2 = $themeData['bg_color2'] ?? '#e9e2db';
$font_color = $themeData['font_color'] ?? '#391e10'; 
$logo = $themeData['logo'] ?? 'logo/logomike.png';


if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    session_regenerate_id(true);
    header("Location: login.php");
    exit;
}


if (isset($_SESSION['user_email'])) {
    $email = $_SESSION['user_email'];

   
    $stmt = $conn->prepare("SELECT Fname, Lname, image_profile, verify FROM user_account WHERE Email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $Fname = $user['Fname'];
        $Lname = $user['Lname'];
        $image_profile = $user['image_profile'];
        $verify = $user['verify'];

        if (empty($image_profile)) {
            $image_profile = 'uploads/noprofile.jpg'; 
        }
    } else {
        $Fname = "Guest";
        $Lname = "";
        $image_profile = 'uploads/noprofile.jpg';
        $verify = "No verification data";
    }
} else {
    header("Location: login.php");
    exit();
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../PHPMailer/src/Exception.php';
require '../PHPMailer/src/PHPMailer.php';
require '../PHPMailer/src/SMTP.php';

$error_message = '';
$success_message = '';


$query = $conn->prepare("SELECT verify FROM user_account WHERE Email = ?");
$query->bind_param("s", $email);
$query->execute();
$query->bind_result($verify_status);
$query->fetch();
$query->close();


if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['verify_now'])) {
    $otp = mt_rand(100000, 999999);
    $_SESSION['otp'] = $otp;
    $_SESSION['temp_user'] = ['Email' => $email];

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'skye2718418@gmail.com';
        $mail->Password = 'ftjuptpjqprsocqk'; 
        $mail->SMTPSecure = 'ssl';
        $mail->Port = 465;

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
                    <div class='email-header'>Your OTP Code</div>
                    <div class='email-body'>
                        <p>Hello <strong>$Fname $Lname</strong>,</p>
                        <p>Use the following One-Time Password (OTP) to verify your account:</p>
                        <div class='otp'>$otp</div>
                        <p>The OTP is valid for 15 minutes.</p>
                    </div>
                    <div class='email-footer'>
                        <p>If you did not request this, please ignore this email.</p>
                    </div>
                </div>
            </body>
            </html>
        ";

        $mail->send();
        $success_message = "An OTP has been sent to your email. Please check your inbox.";
        header("Location: otp.php");
        exit();
    } catch (Exception $e) {
        $error_message = "Failed to send OTP. Please try again.";
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/boxicons@2.0.5/css/boxicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="verify.css">
    <style>
         :root {
            --font-color-primary: <?= htmlspecialchars($font_color) ?>; 
            --background-color-primary: <?= htmlspecialchars($bg_color1) ?>;
            --background-color-secondary: <?= htmlspecialchars($bg_color2) ?>;
        }
    </style>
    <title>Account Verification</title>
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
                <img src="<?php echo htmlspecialchars($image_profile); ?>" alt="user" class="user" onclick="toggleMenu()">
            </div>
            <div class="drop-down" id="subMenu">
                <div class="drop-menu">
                    <div class="useraccount">
                        <img src="<?php echo htmlspecialchars($image_profile); ?>" alt="user" class="user">
                        <div class="userinfo">
                            <h3>
                                <?php
                                if (isset($_SESSION['user_email'])) {
                                    echo htmlspecialchars($_SESSION['user_email']); 
                                } else {
                                    echo "Not Signed-in"; 
                                }
                                ?>
                            </h3>
                            <?php if (isset($_SESSION['user_email'])) { ?>
                                <p><?php echo htmlspecialchars($verify); ?></p> 
                            <?php } ?>
                        </div>
                    </div>
                    <hr>
                    <?php if (isset($_SESSION['user_email'])) { ?>
                        <a href="accountinfo.php" class="drop-menu-link">
                            <i class="bx bx-user"></i> 
                            <p>Profile</p>
                            <span>></span>
                        </a>
                        <?php if ($verify == "notVerified") { ?>
                          
                            <a href="verify.php" class="drop-menu-link">
                                <i class="bx bx-check"></i> 
                                <p>Verify Now</p>
                                <span>></span>
                            </a>
                        <?php } ?>
                        <a href="homes.php?logout=true" class="drop-menu-link">
                            <i class="bx bx-log-out"></i>
                            <p>Log Out</p>
                            <span>></span>
                        </a>
                    <?php } else { ?>
                        <a href="login.php" class="drop-menu-link">
                            <i class="bx bx-log-in"></i> 
                            <p>Log-in</p>
                            <span>></span>
                        </a>
                    <?php } ?>
                </div>
            </div>
        </nav>
    <div class="form-container">
        <div class="close-btn">
            <a href="homes.php"><i class="bx bx-x"></i></a>
        </div>

        <div class="form-image">
            <img src="images/girlthnik.png" alt="Verification">
        </div>

        <div class="l-form">
            <h1 class="form__title">Account Verification</h1>

            <?php if ($success_message): ?>
                <p class="successmess"><?= htmlspecialchars($success_message) ?></p>
            <?php endif; ?>
            <?php if ($error_message): ?>
                <p class="errormess"><?= htmlspecialchars($error_message) ?></p>
            <?php endif; ?>

            <p><strong>Email:</strong> <?= htmlspecialchars($email) ?></p>
            <p><strong>Status:</strong> 
                <?= $verify_status === 'Verified' ? '<span class="verified">Verified</span>' : '<span class="not-verified">Not Verified</span>' ?>
            </p>

            <?php if ($verify_status !== 'Verified'): ?>
                <form action="verify.php" method="POST">
                    <input type="submit" name="verify_now" value="Verify Now" class="verify-btn">
                </form>
            <?php else: ?>
                <p class="already-verified">Your account is already verified!</p>
            <?php endif; ?>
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
