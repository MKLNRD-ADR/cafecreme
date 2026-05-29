<?php
session_start();
include('connect.php');


if (!isset($_SESSION['user_email'])) {
    header("Location: login.php");
    exit();
}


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


$user_email = $_SESSION['user_email'];
$stmt = $conn->prepare("SELECT user_id, Fname, Lname, ContactNo, Address, Address2 FROM user_account WHERE Email = ?");
$stmt->bind_param("s", $user_email);
$stmt->execute();
$user_info = $stmt->get_result()->fetch_assoc();

if (!$user_info) {
    echo "<script>alert('User not found. Please log in again.'); window.location.href = 'login.php';</script>";
    exit();
}

$user_id = $user_info['user_id'];
$full_name = $user_info['Fname'] . ' ' . $user_info['Lname'];
$contact_no = $user_info['ContactNo'];
$addresses = array_filter([$user_info['Address'], $user_info['Address2']]);


$product_id = intval($_POST['product_id'] ?? 0);
$cart_quantity = max(1, intval($_POST['cart_quantity'] ?? 1));
$cup_size = $_POST['cup_size'] ?? 'small';
$addons = isset($_POST['addons']) ? array_map('intval', (array)$_POST['addons']) : [];


$stmt = $conn->prepare("SELECT product_name, img_path, price FROM products WHERE product_id = ?");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

if (!$product) {
    echo "<script>alert('Product not found.'); window.location.href = 'products.php';</script>";
    exit();
}

$product_name = $product['product_name'];
$cart_image = $product['img_path'];
$product_price = floatval($product['price']);


$stmt = $conn->prepare("SELECT ingred_name, ingred_price FROM ingredients WHERE ingred_name = ?");
$stmt->bind_param("s", $cup_size);
$stmt->execute();
$cup_data = $stmt->get_result()->fetch_assoc();


if (!$cup_data) {
    $cup_price = 0.0;  
} else {
    $cup_price = floatval($cup_data['ingred_price']);
}



$addon_prices = 0.0;
$addon_names = [];
foreach ($addons as $addon_id) {
    $stmt = $conn->prepare("SELECT ingred_name, ingred_price FROM ingredients WHERE ingred_id = ?");
    $stmt->bind_param("i", $addon_id);
    $stmt->execute();
    $addon_data = $stmt->get_result()->fetch_assoc();

    if ($addon_data) {
        $addon_prices += floatval($addon_data['ingred_price']);
        $addon_names[] = $addon_data['ingred_name'];
    }
}


$total_product_price = $product_price + $cup_price + $addon_prices;
$cart_total = $total_product_price * $cart_quantity;
$addons_str = implode(', ', $addon_names);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout | Caffeine Haven</title>
    <link rel="stylesheet" href="checkout.css">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    
    <style>
        :root {
            --font-color-primary: <?= htmlspecialchars($font_color) ?>;
            --background-color-primary: <?= htmlspecialchars($bg_color1) ?>;
            --background-color-secondary: <?= htmlspecialchars($bg_color2) ?>;
        }
    </style>
    <script>
        function togglePaymentInput() {
        const paymentMethod = document.getElementById("payment-method").value;
        const paymentInput = document.getElementById("payment-input");
        const uploadReceipt = document.getElementById("upload-receipt");

        if (paymentMethod === "gcash") {
            paymentInput.style.display = "block";
            uploadReceipt.style.display = "block";
            document.getElementById("payment-number").required = true;
            document.getElementById("gcash-receipt").required = true;
        } else if (paymentMethod === "paymaya") {
            paymentInput.style.display = "block";
            uploadReceipt.style.display = "none";
            document.getElementById("payment-number").required = true;
            document.getElementById("gcash-receipt").required = false;
        } else {
            paymentInput.style.display = "none";
            uploadReceipt.style.display = "none";
            document.getElementById("payment-number").required = false;
            document.getElementById("gcash-receipt").required = false;
        }
    }
    </script>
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
        <a href="cart.php">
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
    <div class="drop-menu" style="background-color: var(--background-color-secondary);">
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

<div class="checkout-container" style="margin-top: 140px;">
    <h1>Checkout</h1>
    <div>
        <h2>Account Information</h2>
        <div class="account-info">
            <p><strong>Name:</strong> <?= htmlspecialchars($full_name) ?></p>
            <p><strong>Contact Number:</strong> <?= htmlspecialchars($contact_no) ?></p>
        </div>
    </div>

    <div class="checkout-items">
        <div class="checkout-item">
            <img src="<?= htmlspecialchars($cart_image) ?>" alt="<?= htmlspecialchars($product_name) ?>">
            <div class="checkout-item-details">
                <strong><?= htmlspecialchars($product_name) ?></strong>
                <p>Cup Size: <?= htmlspecialchars($cup_size) ?></p>
                <p>Price: ₱<?= number_format($total_product_price, 2) ?></p>
                <?php if ($addons_str): ?>
                    <p><strong>Add-ons:</strong> <?= htmlspecialchars($addons_str) ?></p>
                <?php endif; ?>
            </div>
            <div class="price">
                <p>Quantity: <?= htmlspecialchars($cart_quantity) ?></p>
                <p>Total: ₱<?= number_format($cart_total, 2) ?></p>
            </div>
        </div>
    </div>

    <form action="place_buyorder.php" method="POST" class="checkout-form" autocomplete="on" enctype="multipart/form-data">
        <div class="checkout-address">
            <label for="address">Select Address</label>
            <select name="address" id="address" required>
                <option value="">Select an Address</option>
                <?php foreach ($addresses as $address): ?>
                    <option value="<?= htmlspecialchars($address) ?>"><?= htmlspecialchars($address) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="checkout-payment">
    <label for="payment-method">Select Payment Method</label>
    <select name="payment_method" id="payment-method" onchange="togglePaymentInput()" required autocomplete="off">
        <option value="">Select Payment Method</option>
        <option value="gcash">GCash</option>
        <option value="paymaya">PayMaya</option>
        <option value="cash_on_delivery">Cash on Delivery</option>
    </select>
</div>

<div class="payment-input" id="payment-input" style="display: none;">
    <label for="payment-number">Enter Your GCash/PayMaya Number</label>
    <input type="number" name="payment_number" id="payment-number" placeholder="Enter number" autocomplete="tel" min="0" step="1" />
</div>

<div class="upload-receipt" id="upload-receipt" style="display: none;">
    <label for="gcash-receipt">Upload GCash Receipt</label>
    <input type="file" name="gcash_receipt" id="gcash-receipt" accept=".jpg,.jpeg,.png,.pdf" />
</div>

        <div class="checkout-summary">
            <p>Total: ₱<?= number_format($cart_total, 2) ?></p>
            <input type="hidden" name="product_id" value="<?= htmlspecialchars($product_id) ?>">
            <input type="hidden" name="cart_quantity" value="<?= htmlspecialchars($cart_quantity) ?>">
            <input type="hidden" name="cup_size" value="<?= htmlspecialchars($cup_size) ?>">
            <input type="hidden" name="addons" value="<?= htmlspecialchars(implode(',', $addons)) ?>">
            <button type="submit" class="checkout-btn">Place Order</button>
        </div>
    </form>
</div>
<script src="clicknav.js"></script>

</body>
</html>
