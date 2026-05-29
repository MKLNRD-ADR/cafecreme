<?php
session_start();
include('connect.php');  

// Get the current theme settings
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

if (!isset($_SESSION['user_email'])) {
    header("Location: login.php");
    exit;
}

// Get user details
$email = $_SESSION['user_email'];

// Get user account details (image, verify status)
$stmt = $conn->prepare("SELECT user_id, image_profile, verify FROM user_account WHERE Email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    $user_id = $user['user_id']; // Store user_id for cart query
    $image_profile = $user['image_profile'];
    $verify = $user['verify'];  

    if (empty($image_profile)) {
        $image_profile = 'uploads/noprofile.jpg'; 
    }
} else {
    $image_profile = 'uploads/noprofile.jpg'; 
    $verify = "No verification data"; 
}

// Get the count of items in the user's cart
$cart_query = "SELECT COUNT(*) AS cart_count FROM cart WHERE user_id = ?";
$cart_stmt = $conn->prepare($cart_query);
$cart_stmt->bind_param("i", $user_id);
$cart_stmt->execute();
$cart_result = $cart_stmt->get_result();
$cart_data = $cart_result->fetch_assoc();
$cart_count = $cart_data['cart_count'] ?? 0; // Default to 0 if no items in cart

// Get additional user details
$stmt = $conn->prepare("SELECT Fname, Lname, Address, Address2, ContactNo, image_profile FROM user_account WHERE Email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    $fname = $user['Fname'];
    $lname = $user['Lname'];
    $address = $user['Address'];
    $address2 = $user['Address2'] ?? ''; 
    $contact_no = $user['ContactNo'];
    $profile_image = $user['image_profile'];
} else {
    echo "No user found!";
    exit;
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile Page</title>
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="accountinfo.css">
    <style>
        :root {
            --font-color-primary: <?= htmlspecialchars($font_color) ?>; 
            --background-color-primary: <?= htmlspecialchars($bg_color1) ?>;
            --background-color-secondary: <?= htmlspecialchars($bg_color2) ?>;
        }

        .error-message {
            color: red;
            font-size: 12px;
            margin-top: 5px;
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
    <a href="<?php 
    if (!isset($_SESSION['user_email']) || $verify == 'notVerified'): // Not logged in or not verified
        echo 'javascript:void(0);';
    else: // Logged in and verified
        echo 'cart.php';
    endif; ?>" class="cart-link">
    <i class="bx bx-cart cart-icon">
        <?php if ($cart_count > 0) { ?>
            <span class="cart-count"><?= htmlspecialchars($cart_count) ?></span>
        <?php } ?>
    </i>
</a>

        <!-- Profile Image -->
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
                            echo htmlspecialchars($_SESSION['user_email']);  // Show logged-in email
                        } else {
                            echo "Not Signed-in";  // Default when not logged in
                        }
                        ?>
                    </h3>
                    <?php if (isset($_SESSION['user_email'])) { ?>
                        <p><?php echo htmlspecialchars($verify); ?></p> <!-- Show the 'verify' column data -->
                    <?php } ?>
                </div>
            </div>
            <hr>
            <?php if (isset($_SESSION['user_email'])) { ?>
                <!-- Logged-in: Show Profile and Log Out -->
                <a href="accountinfo.php" class="drop-menu-link">
                    <i class="bx bx-user"></i> <!-- Boxicon for Profile -->
                    <p>Profile</p>
                    <span>></span>
                </a>
                <?php if ($verify == "notVerified") { ?>
                    <!-- If the user is not verified, show the 'Verify Now' button -->
                    <a href="verify.php" class="drop-menu-link">
                        <i class="bx bx-check"></i> <!-- Boxicon for Verify -->
                        <p>Verify Now</p>
                        <span>></span>
                    </a>
                <?php } ?>
                <!-- Show 'Order' if the user is verified -->
                <?php if ($verify == "verified") { ?>
                    <a href="order.php" class="drop-menu-link">
                        <i class="bx bx-cart"></i> <!-- Boxicon for Order -->
                        <p>Order</p>
                        <span>></span>
                    </a>
                <?php } ?>
                <a href="homes.php?logout=true" class="drop-menu-link">
                    <i class="bx bx-log-out"></i> <!-- Boxicon for Log-out -->
                    <p>Log Out</p>
                    <span>></span>
                </a>
            <?php } else { ?>
                <!-- Not logged in: Show Log-in -->
                <a href="login.php" class="drop-menu-link">
                    <i class="bx bx-log-in"></i> <!-- Boxicon for Log-in -->
                    <p>Log-in</p>
                    <span>></span>
                </a>
            <?php } ?>
        </div>
    </div>
</nav>


<section class="container" style="padding-top: 80px;">
<div class="profile-container">
        <div class="sidebar">
    <h2>Menu</h2>
    <a href="accountinfo.php">
        <i class="bx bx-user"></i> Profile
    </a>
    <a href="passwordinfo.php">
        <i class="bx bx-lock"></i> Security
    </a>
    <div class="back-link">
        <a href="homes.php">
            <i class="bx bx-arrow-back"></i> Back
        </a>
    </div>
</div>

        <div class="form-container">
            <h1>Security</h1>
            <hr>
            <form method="POST" action="change_password.php" id="changePasswordForm">
                    <div class="form-group">
                        <label for="current_password">Current Password</label>
                        <input type="password" name="current_password" id="current_password" required>
                        <div id="currentPasswordError" class="error-message"></div> <!-- Error message for current password -->
                    </div>

                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input type="password" name="new_password" id="new_password" required>
                        <div id="newPasswordError" class="error-message"></div> <!-- Error message for new password -->
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password</label>
                        <input type="password" name="confirm_password" id="confirm_password" required>
                        <div id="confirmPasswordError" class="error-message"></div> <!-- Error message for confirm password -->
                    </div>
                    <button type="submit">Change Password</button>
            </form>
        </div>
    </div>
</section>

<script>
    function toggleMenu() {
    var submenu = document.getElementById("subMenu");
    submenu.classList.toggle("open-menu");
}
    document.addEventListener("DOMContentLoaded", function() {
        const form = document.getElementById('changePasswordForm');
        
        // Display errors if any
        const errors = <?php echo json_encode($_SESSION['errors'] ?? []); ?>;

        if (errors) {
            if (errors['current_password']) {
                document.getElementById('currentPasswordError').textContent = errors['current_password'];
            }
            if (errors['new_password']) {
                document.getElementById('newPasswordError').textContent = errors['new_password'];
            }
            if (errors['confirm_password']) {
                document.getElementById('confirmPasswordError').textContent = errors['confirm_password'];
            }
            
            // Clear errors after 5 seconds
            setTimeout(() => {
                document.getElementById('currentPasswordError').textContent = '';
                document.getElementById('newPasswordError').textContent = '';
                document.getElementById('confirmPasswordError').textContent = '';
                <?php unset($_SESSION['errors']); ?> // Clear the session errors
            }, 5000);
        }
    });
</script>

</body>
</html>
