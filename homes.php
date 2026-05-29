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
} else {
    $image_profile = 'uploads/noprofile.jpg'; 
    $verify = "No verification data"; 
    $cart_count = 0; // Default to 0 if not logged in
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <title>Caffeine Haven | Home</title>
    <link rel="stylesheet" href="homes.css">
    <style>
        :root {
            --font-color-primary: <?= htmlspecialchars($font_color) ?>; 
            --background-color-primary: <?= htmlspecialchars($bg_color1) ?>;
            --background-color-secondary: <?= htmlspecialchars($bg_color2) ?>;
        }

    </style>
</head>
<body>
    <header>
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



        <div class="main-container">
            <!-- left section -->
            <div class="left-section">
                <h1>Awaken Your Senses with Every Sip</h1>
                <p>
                    Discover the perfect blend of flavor and aroma. Our coffee is crafted from the finest beans, roasted to perfection, and designed to elevate your mornings. Sip, savor, and enjoy the taste of excellence.
                </p>
            </div>
            <!-- right section -->
            <div class="right-section">
                <img src="imagess/homepic.png" alt="Fresh Coffee Beans" />
            </div>
        </div>
    </header>


    <div class="main-container2">
        <div>
            <h1>LOVE STORIES | CAPTURE</h1>
        </div>
        
        <div class="albums">
        <div>
            <img src="imagess/aalbum1.png" alt="">

        </div>
        <div>
            <img src="imagess/aalbum2.png" alt="">

        </div>
        <div>
            <img src="imagess/aalbum3.png" alt="">
        </div>

        </div>
    </div>

    <section class="subscribe__container2">
    <div class="subscribe__content2">
        <h2 class="section__header2">
            Enjoy the Latest Coffee Updates
        </h2>
        <p class="section__description2">
            Learn more about our coffee shop, our story, and what makes us special.
        </p>
        <button class="aboutus">LEARN MORE</button>
    </div>
    <div class="subscribe__image2">
        <img src="imagess/girlpic.png" alt="subscribe" class="grilpic" />
    </div>
</section>

<!-- Services section -->
<section class="services containers" id="services">
    <div class="heading">
        <h2>
            Blending culture, coffee & top <br />
            notch services
        </h2>
    </div>
    <div class="service_content">
        <div class="ser_box">
            <img src="imagess/ser-1.png" alt="images" />
            <p>Equipment</p>
        </div>
        <div class="ser_box">
            <img src="imagess/ser-2.png" alt="images" />
            <p>Type of Coffee</p>
        </div>
        <div class="ser_box">
            <img src="imagess/ser-3.png" alt="images" />
            <p>Take a Way</p>
        </div>
        <div class="ser_box">
            <img src="imagess/ser-4.png" alt="images" />
            <p>Beans Varient</p>
        </div>
        <div class="ser_box">
            <img src="imagess/ser-5.png" alt="images" />
            <p>Pastry</p>
        </div>
    </div>
</section>

<!-- Another subscribe section -->
<section class="subscribe__container">
    <div class="subscribe__image">
        <img src="imagess/COFFEEMAINP.png" alt="subscribe" />
    </div>
    <div class="subscribe__content">
        <h2 class="section__header">
            Enjoy the Latest Coffee Updates
        </h2>
        <p class="section__description">
            Stay connected with our newest coffee blends, exclusive offers,
            and special promotions. Discover the freshest flavors and exciting deals today!
        </p>
        <a href=""><button class="aboutus">SHOP NOW</button></a>
    </div>
</section>

<!-- Footer section -->
<footer class="footer">
    <div class="section__container footer__container">
        <div class="footer__col">
            <div class="footer__logo">
                <a href="#" class="logo">
                    <img src="<?= htmlspecialchars($logo) ?>" alt="logo">
                </a>
            </div>
        </div>
        <div class="footer__col">
            <h4>Our Services</h4>
            <ul class="footer__links">
                <li><a href="#home">Home</a></li>
                <li><a href="#about">About us</a></li>
                <li><a href="#deals">Contact Us</a></li>
                <li><a href="#choose">Menu</a></li>
            </ul>
        </div>
        <div class="footer__col">
            <h4>Menu Category</h4>
            <ul class="footer__links">
                <li><a href="#">Hot Beverages</a></li>
                <li><a href="#">Cold Beverages</a></li>
                <li><a href="#">Pastry</a></li>
            </ul>
        </div>
        <div class="footer__col">
            <h4>Contact</h4>
            <ul class="footer__links">
                <li>
                    <a href="#">09701762197</a>
                </li>
                <li>
                    <a href="#">Encanto, Angat, Bulacan</a>
                </li>
                <li>
                    <a href="#">skye2718418@gmail.com</a>
                </li>
            </ul>
        </div>
    </div>
    <div class="footer__bar">
        Copyright © Cafe Creme. All rights reserved.
    </div>
</footer>

    <script>
        let subMenu = document.getElementById("subMenu");

        function toggleMenu() {
            subMenu.classList.toggle("open-menu");
        }
    </script>
</body>
</html>
