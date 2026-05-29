<?php
session_start(); // Ensure session is started
include('connect.php');


use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../PHPMailer/src/Exception.php';
require '../PHPMailer/src/PHPMailer.php';
require '../PHPMailer/src/SMTP.php';

$error_message = '';
$success_message = '';

$theme_query = "SELECT bg_color1, bg_color2, font_color, logo FROM theme LIMIT 1";
$theme_result = $conn->query($theme_query);
$themeData = $theme_result->fetch_assoc();
$bg_color1 = $themeData['bg_color1'] ?? '#cfc0a8'; 
$bg_color2 = $themeData['bg_color2'] ?? '#e9e2db';
$font_color = $themeData['font_color'] ?? '#391e10'; 
$logo = $themeData['logo'] ?? 'logo/logomike.png';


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
// Check if the session exists (i.e., user has submitted email for verification)
if (!isset($_SESSION['temp_user'])) {
    $error_message = "Session expired or not started. Please start the verification process again.";
} else {
    // OTP verification logic
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['otp'])) {
        $entered_otp = implode('', $_POST['otp']);
        $entered_otp = trim($entered_otp);

        if ($entered_otp == $_SESSION['otp']) {
            include('connect.php');
            $user_email = $_SESSION['temp_user']['Email'];

            // Update the verification status in the database
            $stmt = $conn->prepare("UPDATE user_account SET verify = 'verified' WHERE Email = ?");
            $stmt->bind_param("s", $user_email);

            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    $success_message = "Your account has been successfully verified!";
                    unset($_SESSION['otp'], $_SESSION['temp_user']);
                    // Redirect to profile page
                    echo "<script>
                            alert('Your account has been successfully verified!');
                            window.location.href = 'homes.php';
                          </script>";
                    exit;
                } else {
                    $error_message = "Verification failed. It seems the account was already verified or no matching record found.";
                }
            } else {
                $error_message = "Failed to update verification status. Please try again.";
            }
        } else {
            $error_message = "Incorrect OTP. Please try again.";
        }
    }

    // Resend OTP logic (for when the user requests a new OTP)
    if (isset($_GET['resend'])) {
        if (isset($_SESSION['temp_user'])) {
            $new_otp = mt_rand(100000, 999999);
            $_SESSION['otp'] = $new_otp;

            // Send new OTP email (same PHPMailer logic)
            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'skye2718418@gmail.com'; // Your email
                $mail->Password = 'ftjuptpjqprsocqk'; // Your app-specific password
                $mail->SMTPSecure = 'ssl';
                $mail->Port = 465;

                $mail->setFrom('skye2718418@gmail.com', 'Cafe Creme');
                $mail->addAddress($_SESSION['temp_user']['Email']);

                $mail->isHTML(true);
                $mail->Subject = 'Your New OTP Code';
                $mail->Body = "
    <html>
    <head>
        <style>
            body {
                font-family: Arial, sans-serif;
                background-color: #f9f9f9;
                margin: 0;
                padding: 0;
            }
            .email-container {
                width: 100%;
                max-width: 600px;
                margin: 0 auto;
                background-color: #ffffff;
                padding: 20px;
                border-radius: 8px;
                box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            }
            .email-header {
                background-color: #f2f2f2;
                color: #4CAF50;
                padding: 15px 0;
                text-align: center;
                font-size: 24px;
                font-weight: bold;
                border-radius: 8px 8px 0 0;
            }
            .email-body {
                padding: 20px;
                font-size: 16px;
                color: #333;
                line-height: 1.6;
            }
            .otp {
                font-size: 30px;
                font-weight: bold;
                color: #4CAF50;
                background-color: #f2f2f2;
                padding: 15px;
                text-align: center;
                border-radius: 8px;
                border: 1px solid #4CAF50;
                margin: 20px 0;
            }
            .email-footer {
                text-align: center;
                font-size: 14px;
                color: #888;
                margin-top: 20px;
            }
            .email-footer a {
                color: #4CAF50;
                text-decoration: none;
            }
        </style>
    </head>
    <body>
        <div class='email-container'>
            <div class='email-header'>Your OTP Code</div>
            <div class='email-body'>
                <p>Hello,</p>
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
                $success_message = "A new OTP has been sent to your email.";
            } catch (Exception $e) {
                $error_message = "Failed to resend OTP. Error: " . $mail->ErrorInfo;
            }
        } else {
            $error_message = "No user session found. Please restart the registration process.";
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
    <link rel="stylesheet" href="otp.css">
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
            <a href="verify.php"><i class="bx bx-x"></i></a>
        </div>

        <div class="form-image">
            <img src="images/girlthnik.png" alt="OTP Image">
        </div>

        <div class="l-form">
            <form action="otp.php" method="POST" class="form__content">
                <h1 class="form__title">Enter OTP</h1>
                <p style="margin-bottom: 20px;">Enter the OTP sent to your email</p>

                <?php if ($error_message): ?>
                    <p style="color: red;"><?= $error_message ?></p>
                <?php endif; ?>
                <?php if ($success_message): ?>
                    <p style="color: green;"><?= $success_message ?></p>
                <?php endif; ?>

                <div class="otp-container">
                    <input type="text" maxlength="1" class="otp-input" id="otp1" name="otp[]">
                    <input type="text" maxlength="1" class="otp-input" id="otp2" name="otp[]">
                    <input type="text" maxlength="1" class="otp-input" id="otp3" name="otp[]">
                    <input type="text" maxlength="1" class="otp-input" id="otp4" name="otp[]">
                    <input type="text" maxlength="1" class="otp-input" id="otp5" name="otp[]">
                    <input type="text" maxlength="1" class="otp-input" id="otp6" name="otp[]">
                </div>

                <a href="otp.php?resend=true" class="form__forgot">Resend OTP</a>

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
