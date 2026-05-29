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
    header("Location: login.php"); 
    exit;
}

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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <title>Caffeine Haven | Home</title>
    <link rel="stylesheet" href="aboutus.css">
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


        <div class="main-container">
        <div class="right-section">
                <img src="imagess/aboutmain.png" alt="Fresh Coffee Beans" />
            </div>
            <div class="left-section">
                <h1>About Us</h1>
                <p>
                Our journey started with a passion for coffee and a dream to create a welcoming space for everyone to enjoy. By sourcing the finest beans and perfecting every brew, we have crafted more than just a coffee shop—it is a hub where exceptional coffee brings people together.
                </p>
            </div>
        </div>
    </header>

    <div class="second">
    <div>
        Freshly Roasted
    </div>
    <div>
        Exceptional Brews
    </div>
    <div>
        Warm Atmosphere
    </div>
    <div>
        Community Focus
    </div>

    </div>
    <div class="abtus">
    <section class="section__container about__container" id="about">
  <h2 class="section__header header_white">Our Story</h2>
  <p class="section__description">
    Our coffee shop began as a dream to create a warm and welcoming space where everyone could enjoy a perfect cup of coffee. From sourcing the finest beans to crafting the perfect brews, every detail is inspired by our passion for coffee and community.
  </p>
  <div class="about__grid">
    <div class="about__card">
        <img src="imagess/una.png" alt="">
      <h4>Humble Beginnings</h4>
      <p>
        We started as a small café in the heart of the city, serving freshly brewed coffee to our neighbors and friends.
      </p>
    </div>
    <div class="about__card">
      <img src="imagess/team.png" alt="">
      <h4>Our Team</h4>
      <p>
        Our baristas are not just experts in coffee—they’re storytellers, sharing their love for every cup they make.
      </p>
    </div>
    <div class="about__card">
      <img src="imagess/community.png" alt="">
      <h4>Passion for Community</h4>
      <p>
        We believe that great coffee brings people together, creating connections that last a lifetime.
      </p>
    </div>
  </div>
</section>
</div>

<section class="choose__container" id="choose">
  <div class="choose__image">
    <img src="imagess/bigcoffee.png" alt="coffee shop interior" />
  </div>
  <div class="choose__content">
    <h2 class="section__header">Why Choose Us</h2>
    <p class="section__description">
      Our coffee shop isn’t just a place to grab a drink—it’s a home away from home. Here’s why our customers love us:
    </p>
    <div class="choose__grid">
      <div class="choose__card">
        <span><i class="ri-customer-service-line"></i></span>
        <div>
          <h4>Friendly Service</h4>
          <p>Our team treats every customer like family, ensuring you feel right at home.</p>
        </div>
      </div>
      <div class="choose__card">
        <span><i class="ri-cup-fill"></i></span>
        <div>
          <h4>Specialty Brews</h4>
          <p>
            We craft unique coffee blends and signature drinks you won’t find anywhere else.
          </p>
        </div>
      </div>
      <div class="choose__card">
        <span><i class="ri-plant-fill"></i></span>
        <div>
          <h4>Eco-Friendly</h4>
          <p>
            Our shop is committed to sustainability with reusable cups and locally sourced ingredients.
          </p>
        </div>
      </div>
      <div class="choose__card">
        <span><i class="ri-wifi-fill"></i></span>
        <div>
          <h4>Cozy Ambience</h4>
          <p>
            Relax, work, or meet friends in a warm and inviting environment with free Wi-Fi.
          </p>
        </div>
      </div>
      <div class="choose__card">
        <span><i class="ri-calendar-check-line"></i></span>
        <div>
          <h4>Events & Workshops</h4>
          <p>
            Join us for coffee tastings, art exhibits, and community events that make every visit special.
          </p>
        </div>
      </div>
      <div class="choose__card">
        <span><i class="ri-emotion-happy-line"></i></span>
        <div>
          <h4>Happy Customers</h4>
          <p>
            See why our regulars keep coming back for more than just coffee.
          </p>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="subscribe__container">
  <div class="subscribe__image">
    <img src="imagess/last.png"/>
  </div>
  <div class="subscribe__content">
    <h2 class="section__header">
      Stay Connected with Us
    </h2>
    <p class="section__description">
    Be the first to know about our newest brews, special events, and exclusive offers. Visit us often to discover what’s new and exciting at our coffee shop!
    </p>
  </div>
</section>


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
