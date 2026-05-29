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

$image_profile = 'uploads/noprofile.jpg'; 
$verify = "No verification data";

if (isset($_SESSION['user_email'])) {
    $email = $_SESSION['user_email'];

    
    $stmt = $conn->prepare("SELECT user_id, image_profile, verify FROM user_account WHERE Email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $user_id = $user['user_id']; 
        $image_profile = $user['image_profile'];
        $verify = $user['verify'];  

        if (empty($image_profile)) {
            $image_profile = 'uploads/noprofile.jpg'; 
        }
    } else {
        $image_profile = 'uploads/noprofile.jpg'; 
        $verify = "No verification data"; 
    }

    
    $cart_query = "SELECT COUNT(*) AS cart_count FROM cart WHERE user_id = ?";
    $cart_stmt = $conn->prepare($cart_query);
    $cart_stmt->bind_param("i", $user_id);
    $cart_stmt->execute();
    $cart_result = $cart_stmt->get_result();
    $cart_data = $cart_result->fetch_assoc();
    $cart_count = $cart_data['cart_count'] ?? 0; 
} else {
    $image_profile = 'uploads/noprofile.jpg'; 
    $verify = "No verification data"; 
    $cart_count = 0; 
}

if (!isset($_SESSION['user_email'])) {
    header("Location: login.php");
    exit;
}

$email = $_SESSION['user_email'];
$stmt = $conn->prepare("SELECT * FROM user_account WHERE Email = ?");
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
    $profile_image = $user['image_profile'] ?? 'uploads/noprofile.jpg';

    if (empty($profile_image) || !file_exists($profile_image)) {
        $profile_image = 'uploads/noprofile.jpg'; 
    }
} else {
    echo "No user found!";
    exit;
}

$show_security_section = false;
$show_profile_section = true;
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
    if (!isset($_SESSION['user_email']) || $verify == 'notVerified'):
        echo 'javascript:void(0);';
    else: 
        echo 'cart.php';
    endif; ?>" class="cart-link">
    <i class="bx bx-cart cart-icon">
        <?php if ($cart_count > 0) { ?>
            <span class="cart-count"><?= htmlspecialchars($cart_count) ?></span>
        <?php } ?>
    </i>
</a>

       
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
               
                <?php if ($verify == "verified") { ?>
                    <a href="order.php" class="drop-menu-link">
                        <i class="bx bx-cart"></i> 
                        <p>Order</p>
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


<section class="container" style="padding-top: 80px;">
    <div class="profile-container">
        <div class="sidebar">
            <h2>Menu</h2>
            <a href="accountinfo.php"><i class="bx bx-user"></i> Profile</a>
            <a href="passwordinfo.php"><i class="bx bx-lock"></i> Security</a>
            <div class="back-link">
                <a href="homes.php"><i class="bx bx-arrow-back"></i> Back</a>
            </div>
        </div>

        <div class="form-container">
            <h1>Account Information</h1>
            <hr>
            <form method="POST" action="update_user_info.php" enctype="multipart/form-data">
                <div class="header-section">
                    <div class="sep">
                        <div class="profile-image">
                            <div class="circle">
                                <img src="<?= htmlspecialchars($profile_image); ?>" 
                                     onerror="this.src='uploads/noprofile.jpg';" 
                                     alt="Profile Image" id="headerProfilePreview">
                            </div>
                            <div class="camera-icon">
                                <label for="header_profile_image">
                                    <i class="bx bx-camera"></i>
                                </label>
                            </div>
                            <input type="file" name="header_profile_image" id="header_profile_image" class="file-input" onchange="previewHeaderImage(event)">
                        </div>
                        <div class="header-info">
                            <h2><?= htmlspecialchars($fname . ' ' . $lname); ?></h2>
                            <p><?= htmlspecialchars($email); ?></p>
                        </div>
                    </div>
                </div>

                <div id="profileSection" style="display: <?= $show_profile_section ? 'block' : 'none'; ?>;">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="firstname">First Name</label>
                            <input type="text" name="firstname" id="firstname" value="<?= htmlspecialchars($fname); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="lastname">Last Name</label>
                            <input type="text" name="lastname" id="lastname" value="<?= htmlspecialchars($lname); ?>" required>
                        </div>
                    </div>

                    <div class="form-group address-group">
                        <label for="address">Address</label>
                        <input type="text" name="address" id="address" value="<?= htmlspecialchars($address); ?>" required>
                    </div>
                    <div class="form-group address-group">
                        <label for="address2">Address 2 (Optional)</label>
                        <input type="text" name="address2" id="address2" value="<?= htmlspecialchars($address2); ?>">
                    </div>
                    <div class="form-group">
                        <label for="contactno">Contact Number</label>
                        <input type="text" name="contactno" id="contactno" value="<?= htmlspecialchars($contact_no); ?>" required>
                    </div>
                    <input type="submit" value="Save">
                </div>
            </form>
        </div>
    </div>
</section>
<script>
function toggleMenu() {
    var submenu = document.getElementById("subMenu");
    submenu.classList.toggle("open-menu");
}

function previewHeaderImage(event) {
    var output = document.getElementById('headerProfilePreview');
    output.src = URL.createObjectURL(event.target.files[0]);
    output.onload = function () {
        URL.revokeObjectURL(output.src);
    }
}
</script>
</body>
</html>
