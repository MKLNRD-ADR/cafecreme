<?php
session_start();
include('connect.php');

// Fetch theme and logo from the database
$theme_query = "SELECT bg_color1, bg_color2, font_color, logo FROM theme LIMIT 1";
$theme_result = $conn->query($theme_query);
$themeData = $theme_result->fetch_assoc();
$bg_color1 = $themeData['bg_color1'] ?? '#cfc0a8'; 
$bg_color2 = $themeData['bg_color2'] ?? '#e9e2db';
$font_color = $themeData['font_color'] ?? '#391e10'; 
$logo = $themeData['logo'] ?? 'logo/logomike.png';

// Fetch slideshow images from the database
$slideshow_query = "SELECT slideshow_path FROM slideshow";
$slideshow_result = $conn->query($slideshow_query);
$slides = [];
while ($row = $slideshow_result->fetch_assoc()) {
    $slides[] = $row['slideshow_path']; // Store slideshow image paths in an array
}

$categories_query = "SELECT category_name, id FROM category"; // Fetch category name and id
$categories_result = $conn->query($categories_query);

// Handle search and category filter
$search_query = trim($_GET['search'] ?? '');
$selected_category = $_GET['category'] ?? '';

// Fetch category_id for the selected category
if ($selected_category) {
    $category_query = "SELECT id FROM category WHERE category_name = ?";
    $category_stmt = $conn->prepare($category_query);
    $category_stmt->bind_param("s", $selected_category);
    $category_stmt->execute();
    $category_result = $category_stmt->get_result();
    $category_data = $category_result->fetch_assoc();
    $category_id = $category_data['id'] ?? null; // Fetch category_id, if available
} else {
    $category_id = null; // No category selected
}

// Pagination settings
$products_per_page = 6;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $products_per_page;

// Product query
$product_query = "SELECT * FROM products WHERE product_name LIKE ?";
$params = ["%$search_query%"];

if ($category_id) {
    // Use category_id for filtering products
    $product_query .= " AND category_id = ?";
    $params[] = $category_id;
}

// Add pagination LIMIT
$product_query .= " LIMIT ?, ?";
$params[] = $offset;
$params[] = $products_per_page;

$stmt = $conn->prepare($product_query);
$stmt->bind_param(str_repeat('s', count($params) - 2) . 'ii', ...$params);
$stmt->execute();
$product_result = $stmt->get_result();
$stmt->close();

// Calculate the total number of products for pagination
$total_query = "SELECT COUNT(*) AS total FROM products WHERE product_name LIKE ?";
$total_params = ["%$search_query%"];
if ($category_id) {
    $total_query .= " AND category_id = ?";
    $total_params[] = $category_id;
}
$total_stmt = $conn->prepare($total_query);
$total_stmt->bind_param(str_repeat('s', count($total_params)), ...$total_params);
$total_stmt->execute();
$total_result = $total_stmt->get_result();
$total_row = $total_result->fetch_assoc();
$total_products = $total_row['total'];
$total_stmt->close();

$total_pages = ceil($total_products / $products_per_page);  // Calculate total pages

// Logout logic
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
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
$top_sales = isset($_GET['top_sales']) ? true : false;

// Modify the product query based on the selected sort
$product_query = "SELECT * FROM products WHERE product_name LIKE ?";
$params = ["%$search_query%"];

if ($category_id) {
    // Use category_id for filtering products
    $product_query .= " AND category_id = ?";
    $params[] = $category_id;
}

if ($top_sales) {
    // Order by sales count in descending order (Top sales first)
    $product_query .= " ORDER BY sold DESC";
}

// Add pagination LIMIT
$product_query .= " LIMIT ?, ?";
$params[] = $offset;
$params[] = $products_per_page;

$stmt = $conn->prepare($product_query);
$stmt->bind_param(str_repeat('s', count($params) - 2) . 'ii', ...$params);
$stmt->execute();
$product_result = $stmt->get_result();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <title>Caffeine Haven | Home</title>
    <link rel="stylesheet" href="menu.css">
    <style>
        :root {
            --font-color-primary: <?= htmlspecialchars($font_color) ?>; 
            --background-color-primary: <?= htmlspecialchars($bg_color1) ?>;
            --background-color-secondary: <?= htmlspecialchars($bg_color2) ?>;
        }
    </style>
</head>
<body style="padding-top: 110px;">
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

    </header>

    <div class="slideshow-container">
        <?php foreach ($slides as $index => $slide): ?>
            <div class="slide">
                <img src="<?= htmlspecialchars($slide) ?>" alt="Slide <?= $index + 1 ?>">
            </div>
        <?php endforeach; ?>
        <div class="dots">
            <?php foreach ($slides as $index => $slide): ?>
                <span class="dot" onclick="currentSlide(<?= $index + 1 ?>)"></span>
            <?php endforeach; ?>
        </div>
        <a class="prev">&#10094;</a>
        <a class="next">&#10095;</a>
    </div>
    <div class="header">
        <h1>OUR MENU</h1>

    </div>
     <div class="top">
    <div class="category-dropdown">
        <form method="get" class="search-bar">
            <input type="text" name="search" placeholder="Search products..." value="<?= htmlspecialchars($search_query) ?>">
            <select name="category">
                <option value="">All Categories</option>
                <?php while ($category = $categories_result->fetch_assoc()): ?>
                    <option value="<?= htmlspecialchars($category['category_name']) ?>" <?= $selected_category === $category['category_name'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($category['category_name']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
            <button type="submit">Filter</button>
        </form>
    </div>
    <div class="bestselling">
    <form method="get" action="menu.php">
        <input type="hidden" name="top_sales" value="true"> <!-- Add hidden input to indicate sorting -->
        <button type="submit">Top sales</button>
    </form>
    <a href="<?php 
    if (!isset($_SESSION['user_email']) || $verify == 'notVerified'): // Not logged in or not verified
        echo 'javascript:void(0);';
    else: // Logged in and verified
        echo 'customize.php';
    endif; ?>">
    <button <?php if ($verify == 'notVerified') echo 'disabled'; ?>>Customize Your Own Drink</button>
</a>

    
</div>

    </div>

    <div class="product-grid">
    <?php 
    $rank = 1; // Initialize the rank for the products
    while ($product = $product_result->fetch_assoc()): ?>
        <div class="product-card <?= ($product['quantity'] == 0) ? 'sold-out' : ''; ?>">
            <?php if ($product['quantity'] == 0): ?>
                <!-- Display Sold Out message if quantity is 0 -->
                <div class="sold-out-message">Sold Out</div>
            <?php endif; ?>

            <!-- Display Top Sales Rank Circle -->
            <?php if ($top_sales && $rank <= 3): ?>
                <div class="top-rank-circle">
                    Top <?= $rank ?>
                </div>
            <?php endif; ?>

            <!-- Product Link -->
            <a 
                href="<?php 
                    if (!isset($_SESSION['user_email'])): // Not logged in
                        echo 'javascript:void(0);';
                    elseif ($verify == 'notVerified'): // Logged in but not verified
                        echo 'javascript:void(0);';
                    else: // Logged in and verified
                        echo 'product_details.php?id=' . htmlspecialchars($product['product_id']);
                    endif; ?>"
                onclick="<?php 
                    if ($product['quantity'] == 0): ?>
                        alert('This product is sold out.');
                        return false;
                    <?php endif; ?>"
                style="color: var(--font-color-primary);"
                class="<?= ($product['quantity'] == 0) ? 'disabled-link' : ''; ?>"
            >
                <img src="<?= htmlspecialchars($product['img_path']) ?>" alt="Product Image">
                <div class="product-info">
                    <h4><?= htmlspecialchars($product['product_name']) ?></h4>
                    <p>₱<?= htmlspecialchars($product['Price']) ?></p>
                    
                    <!-- Add to Cart Button -->
                    <button <?= ($product['quantity'] == 0) ? 'disabled' : ''; ?>>
                        Check Now
                    </button>
                </div>
            </a>
        </div>
        <?php 
        $rank++; // Increment rank for next product
    endwhile; 
    ?>
</div>




    <!-- Pagination -->
    <div class="pagination">
        <?php for ($page_num = 1; $page_num <= $total_pages; $page_num++): ?>
            <a href="?page=<?= $page_num ?>&search=<?= htmlspecialchars($search_query) ?>&category=<?= htmlspecialchars($selected_category) ?>">
                <?= $page_num ?>
            </a>
        <?php endfor; ?>
    </div>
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

    <script src="menu.js"></script>
</body>
</html>
