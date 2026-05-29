<?php
session_start();
include('connect.php');

// Check if the user is logged in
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

// Fetch user ID from session
$user_email = $_SESSION['user_email'];
$stmt = $conn->prepare("SELECT user_id FROM user_account WHERE Email = ?");
$stmt->bind_param("s", $user_email);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$user_id = $user['user_id'];

// Fetch user's name and contact number
$stmt = $conn->prepare("SELECT Fname, Lname, ContactNo FROM user_account WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_info_result = $stmt->get_result();
$user_info = $user_info_result->fetch_assoc();

$full_name = $user_info['Fname'] . ' ' . $user_info['Lname'];
$contact_no = $user_info['ContactNo'];

// Fetch user addresses from user_account
$stmt = $conn->prepare("SELECT Address, Address2 FROM user_account WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$address_result = $stmt->get_result();
$addresses = $address_result->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Retrieve data from the customization form
    $base = $_POST['base'] ?? null;
    $flavor = $_POST['flavor'] ?? null;
    $toppings = $_POST['toppings'] ?? null;
    $addons = $_POST['addons'] ?? null;
    $cup_size = $_POST['cup_size'] ?? 'Small';
    $quantity = $_POST['quantity'] ?? 1;

    // Fetch ingredient names and prices
    $ingredient_names = [
        'base' => null,
        'flavor' => null,
        'toppings' => null,
        'addons' => null
    ];

    $total_price = 0;
    
    foreach (['base' => $base, 'flavor' => $flavor, 'toppings' => $toppings, 'addons' => $addons] as $type => $id) {
        if ($id) {
            $stmt = $conn->prepare("SELECT ingred_name, ingred_price FROM ingredients WHERE ingred_id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $ingredient_names[$type] = $row['ingred_name'];
                $total_price += $row['ingred_price'];
            }
        }
    }

    // Add cup size price
    $stmt = $conn->prepare("SELECT ingred_price FROM ingredients WHERE ingred_name = ?");
    $stmt->bind_param("s", $cup_size);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $total_price += $row['ingred_price'];
    }

    // Multiply by quantity
    $total_price *= $quantity;
    $product_price = ($quantity > 0) ? $total_price / $quantity : 0;
} else {
    header("Location: customize.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout Customize</title>
    <link rel="stylesheet" href="checkoutss.css">
    <style>
        :root {
            --font-color-primary: <?= htmlspecialchars($font_color) ?>;
            --background-color-primary: <?= htmlspecialchars($bg_color1) ?>;
            --background-color-secondary: <?= htmlspecialchars($bg_color2) ?>;
        }

        .hidden {
            display: none;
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
    <h1>Checkout Summary</h1>
    <div class="account-info">
        <p><strong>Name:</strong> <?= htmlspecialchars($full_name) ?></p>
        <p><strong>Contact Number:</strong> <?= htmlspecialchars($contact_no) ?></p>
    </div>
    <div class="checkout-items">
        <div class="checkout-item">
            <strong>Base:</strong> <?= htmlspecialchars($ingredient_names['base']) ?: 'None' ?>
        </div>
        <div class="checkout-item">
            <strong>Flavor:</strong> <?= htmlspecialchars($ingredient_names['flavor']) ?: 'None' ?>
        </div>
        <div class="checkout-item">
            <strong>Toppings:</strong> <?= htmlspecialchars($ingredient_names['toppings']) ?: 'None' ?>
        </div>
        <div class="checkout-item">
            <strong>Add-ons:</strong> <?= htmlspecialchars($ingredient_names['addons']) ?: 'None' ?>
        </div>
        <div class="checkout-item">
            <strong>Size:</strong> <?= htmlspecialchars($cup_size) ?>
        </div>
        <div class="checkout-item">
            <strong>Product Price:</strong> ₱<?= number_format($product_price, 2) ?>
        </div>
        <div class="checkout-item">
            <strong>Quantity:</strong> <?= htmlspecialchars($quantity) ?>
        </div>
        <div class="checkout-item">
            <strong>Total Price:</strong> ₱<?= number_format($total_price, 2) ?>
        </div>
    </div>
    <form action="complete_purchase.php" method="POST" class="checkout-form" autocomplete="on" enctype="multipart/form-data">
        <input type="hidden" name="base" value="<?= htmlspecialchars($ingredient_names['base']) ?>">
        <input type="hidden" name="flavor" value="<?= htmlspecialchars($ingredient_names['flavor']) ?>">
        <input type="hidden" name="toppings" value="<?= htmlspecialchars($ingredient_names['toppings']) ?>">
        <input type="hidden" name="addons" value="<?= htmlspecialchars($ingredient_names['addons']) ?>">
        <input type="hidden" name="cup_size" value="<?= htmlspecialchars($cup_size) ?>">
        <input type="hidden" name="quantity" value="<?= htmlspecialchars($quantity) ?>">
        <input type="hidden" name="total_price" value="<?= htmlspecialchars($total_price) ?>">


        <div class="checkout-address">
            <label for="address">Select Address</label>
            <select name="address" id="address" required autocomplete="shipping address-line1">
                <option value="">Select an Address</option>
                <?php if ($addresses): ?>
                    <option value="<?= htmlspecialchars($addresses['Address']) ?>"><?= htmlspecialchars($addresses['Address']) ?></option>
                    <option value="<?= htmlspecialchars($addresses['Address2']) ?>"><?= htmlspecialchars($addresses['Address2']) ?></option>
                <?php endif; ?>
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
            <p>Total: ₱<?= number_format($total_price, 2) ?></p>
            <button type="submit" class="checkout-btn">Complete Purchase</button>
        </div>
    </form>
</div>
</body>
</html>
