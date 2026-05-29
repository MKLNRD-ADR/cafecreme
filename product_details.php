<?php
session_start();
include('connect.php');

// Fetch theme data with fallback values
$theme_query = "SELECT bg_color1, bg_color2, font_color, logo FROM theme LIMIT 1";
$theme_result = $conn->query($theme_query);
$themeData = $theme_result->fetch_assoc();
$bg_color1 = $themeData['bg_color1'] ?? '#cfc0a8'; 
$bg_color2 = $themeData['bg_color2'] ?? '#e9e2db';
$font_color = $themeData['font_color'] ?? '#391e10'; 
$logo = $themeData['logo'] ?? 'logo/logomike.png';

// Fetch product ID from URL parameter with validation
$product_id = $_GET['id'] ?? '';
if (!$product_id) {
    header("Location: menu.php");
    exit;
}

// Fetch product details from the database
$product_query = "SELECT * FROM products WHERE product_id = ?";
$stmt = $conn->prepare($product_query);
$stmt->bind_param("i", $product_id); 
$stmt->execute();
$product_result = $stmt->get_result();
$product = $product_result->fetch_assoc();
$stmt->close();

// Redirect if product not found
if (!$product) {
    header("Location: menu.php");
    exit;
}

// Fetch base, flavor, and toppings details
$base_id = $product['base_id'] ?? null;
$flavor_id = $product['flavor_id'] ?? null;
$toppings_id = $product['toppings_id'] ?? null;

// Query to get base, flavor, and toppings names
$ingredient_query = "
    SELECT ingred_name 
    FROM ingredients 
    WHERE ingred_id IN (?, ?, ?)
";
$ingredient_stmt = $conn->prepare($ingredient_query);
$ingredient_stmt->bind_param("iii", $base_id, $flavor_id, $toppings_id);
$ingredient_stmt->execute();
$ingredient_result = $ingredient_stmt->get_result();

// Initialize names with default values
$base_name = '';
$flavor_name = '';
$toppings_name = 'No toppings';

if ($ingredient_result->num_rows > 0) {
    $ingredients = $ingredient_result->fetch_all(MYSQLI_ASSOC);
    $base_name = $ingredients[0]['ingred_name'] ?? '';
    $flavor_name = $ingredients[1]['ingred_name'] ?? '';
    $toppings_name = $ingredients[2]['ingred_name'] ?? 'No toppings';
}

// Close statement
$ingredient_stmt->close();

// Fetch user profile data if logged in
$image_profile = 'uploads/noprofile.jpg'; 
$verify = "No verification data"; 
$cart_count = 0; 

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
        $image_profile = $user['image_profile'] ?: $image_profile;
        $verify = $user['verify'];  
    }

    // Get the count of items in the user's cart
    $cart_query = "SELECT COUNT(*) AS cart_count FROM cart WHERE user_id = ?";
    $cart_stmt = $conn->prepare($cart_query);
    $cart_stmt->bind_param("i", $user_id);
    $cart_stmt->execute();
    $cart_result = $cart_stmt->get_result();
    $cart_data = $cart_result->fetch_assoc();
    $cart_count = $cart_data['cart_count'] ?? 0; // Default to 0 if no items in cart
    $cart_stmt->close();
}

$product_description = "This product features a $base_name with a $flavor_name flavor, topped with $toppings_name.";
$selected_size = $product['cup_size'] ?? 'Small'; // Default to Small if no cup size is selected
// Fetch available stock from the database
$available_quantity = $product['quantity'] ?? 0;

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Details | Caffeine Haven</title>
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="menu.css">
    <link rel="stylesheet" href="product_details.css">
    <style>
        :root {
            --font-color-primary: <?= htmlspecialchars($font_color) ?>;
            --background-color-primary: <?= htmlspecialchars($bg_color1) ?>;
            --background-color-secondary: <?= htmlspecialchars($bg_color2) ?>;
        }
    </style>
</head>
<body style="padding-top: 8px;">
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

<div class="product-details">
<div class="close-btn">
    <a href="javascript:void(0);" onclick="window.history.back();"><i class="bx bx-x" style="color: black;"></i></a>
</div>

    <div class="product-image">
        <img src="<?= htmlspecialchars($product['img_path']) ?>" alt="<?= htmlspecialchars($product['product_name']) ?>">
        <p class="description" style="margin-top: 50px;"><?= htmlspecialchars($product_description) ?></p>
    </div>
    <div class="product-info">
    <h1><?= htmlspecialchars($product['product_name']) ?></h1>
    <p class="price">₱<?= htmlspecialchars($product['Price']) ?></p>

    <div class="size-dropdown" id="cupSizeSection">
        <label for="size">Choose Cup Size:</label>
        <select id="size" name="cup_size" onchange="updateTotalPrice()">
            <?php
                $cup_query = "
                    SELECT * 
                    FROM ingredients 
                    WHERE category_id = (
                        SELECT id 
                        FROM ingred_category 
                        WHERE category = 'cup'
                    )
                ";
                $cups_result = $conn->query($cup_query);
                while ($cup = $cups_result->fetch_assoc()) { ?>
                    <option value="<?= htmlspecialchars($cup['ingred_name']) ?>"
                            data-price="<?= htmlspecialchars($cup['ingred_price']) ?>"
                            <?= $cup['ingred_name'] == $selected_size ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cup['ingred_name']) ?>
                    </option>
            <?php } ?>
        </select>
    </div>

    <div class="addon-options" id="addonSection">
        <label>Add-ons:</label>
        <div class="addon-grid">
            <label>
                <input type="radio" class="addon" name="addons" value="none" data-price="0" checked onchange="updateTotalPrice()">
                None
            </label>
            <?php
                $addon_query = "
                    SELECT * 
                    FROM ingredients 
                    WHERE category_id = (
                        SELECT id 
                        FROM ingred_category 
                        WHERE category = 'add-ons'
                    )
                ";
                $addon_result = $conn->query($addon_query);
                while ($addon = $addon_result->fetch_assoc()) { ?>
                    <label>
                        <input type="radio" class="addon" name="addons" value="<?= htmlspecialchars($addon['ingred_id']) ?>"
                               data-price="<?= htmlspecialchars($addon['ingred_price']) ?>" 
                               onchange="updateTotalPrice()">
                        <?= htmlspecialchars($addon['ingred_name']) ?> (₱<?= htmlspecialchars($addon['ingred_price']) ?>)
                    </label>
            <?php } ?>
        </div>
    </div>

    <div class="total-price">
        <label>Total Price:</label>
        <p id="totalPrice">₱<?= htmlspecialchars($product['Price']) ?></p>
    </div>

    <div class="quantity">
    <label>Quantity:</label>
    <button type="button" onclick="changeQuantity(-1)">-</button>
    <input type="number" id="quantity" name="quantity" value="1" min="1" max="<?= htmlspecialchars($available_quantity) ?>" readonly>
    <button type="button" onclick="changeQuantity(1)">+</button>
</div>


    <form action="add_to_cart.php" method="POST" id="addToCartForm">
        <input type="hidden" name="product_id" value="<?= htmlspecialchars($product['product_id']) ?>">
        <input type="hidden" name="product_name" value="<?= htmlspecialchars($product['product_name']) ?>">
        <input type="hidden" name="product_price" value="<?= htmlspecialchars($product['Price']) ?>">
        <input type="hidden" id="totalPriceInput" name="total_price" value="<?= htmlspecialchars($product['Price']) ?>">
        <input type="hidden" name="cup_size" id="cupSizeInput">
        <input type="hidden" name="addons[]" id="addonInput">
        <input type="hidden" name="cart_quantity" id="cartQuantityInput" value="1">
        <button type="submit" class="btn" onclick="syncFormData('addToCartForm')">Add to Cart</button>
    </form>

    <form action="buy_now.php" method="POST" id="buyNowForm">
        <input type="hidden" name="product_id" value="<?= htmlspecialchars($product['product_id']) ?>">
        <input type="hidden" name="product_name" value="<?= htmlspecialchars($product['product_name']) ?>">
        <input type="hidden" name="product_price" value="<?= htmlspecialchars($product['Price']) ?>">
        <input type="hidden" id="totalPriceInputBuyNow" name="total_price" value="<?= htmlspecialchars($product['Price']) ?>">
        <input type="hidden" name="cup_size" id="cupSizeInputBuyNow">
        <input type="hidden" name="addons[]" id="addonInputBuyNow">
        <input type="hidden" name="cart_quantity" id="buyNowQuantity" value="1">
        <button type="submit" class="btn" onclick="syncFormData('buyNowForm')">Buy Now</button>
    </form>
</div>

<script>
let selectedPrice = <?= htmlspecialchars($product['Price']) ?>;
let cupSizePrice = 0;
let addonPrice = 0;
let quantity = 1;

function updateTotalPrice() {
    const basePrice = <?= htmlspecialchars($product['Price']) ?>;
    let totalPrice = basePrice;

    // Get selected size
    const selectedSize = document.querySelector("#size");
    const sizePrice = parseFloat(selectedSize.options[selectedSize.selectedIndex].dataset.price);
    totalPrice += sizePrice;

    // Get selected add-on
    const selectedAddon = document.querySelector(".addon:checked");
    if (selectedAddon) {
        const addonPrice = parseFloat(selectedAddon.dataset.price);
        totalPrice += addonPrice;
    }

    // Update total price display
    document.getElementById("totalPrice").textContent = `₱${totalPrice.toFixed(2)}`;
    document.getElementById("totalPriceInput").value = totalPrice.toFixed(2);
    document.getElementById("totalPriceInputBuyNow").value = totalPrice.toFixed(2);

    // Sync hidden inputs for the cup size and addons
    document.getElementById("cupSizeInput").value = selectedSize.value;
    document.getElementById("cupSizeInputBuyNow").value = selectedSize.value;

    document.getElementById("addonInput").value = selectedAddon ? selectedAddon.value : "none";
    document.getElementById("addonInputBuyNow").value = selectedAddon ? selectedAddon.value : "none";
}

// Function to update the quantity and sync the data
function changeQuantity(amount) {
    const quantityInput = document.getElementById("quantity");
    let quantity = parseInt(quantityInput.value);

    // Get the max quantity from the input's max attribute
    const maxQuantity = parseInt(quantityInput.getAttribute('max'));

    // Update the quantity and ensure it doesn't exceed the max available
    quantity = Math.max(1, Math.min(quantity + amount, maxQuantity));

    quantityInput.value = quantity;

    // Update hidden input for cart quantity
    document.getElementById("cartQuantityInput").value = quantity;
    document.getElementById("buyNowQuantity").value = quantity;
}


// Function to sync the data before submitting either form
function syncFormData(formId) {
    // Trigger update to ensure total price, size, and add-ons are correctly set before submission
    updateTotalPrice();

    if (formId === 'addToCartForm') {
        // Sync hidden fields for "Add to Cart" form
        document.getElementById("totalPriceInput").value = document.getElementById("totalPriceInput").value;
        document.getElementById("cupSizeInput").value = document.getElementById("cupSizeInput").value;
        document.getElementById("addonInput").value = document.getElementById("addonInput").value;
        document.getElementById("cartQuantityInput").value = document.getElementById("cartQuantityInput").value;
    }

    if (formId === 'buyNowForm') {
        // Sync hidden fields for "Buy Now" form
        document.getElementById("totalPriceInputBuyNow").value = document.getElementById("totalPriceInputBuyNow").value;
        document.getElementById("cupSizeInputBuyNow").value = document.getElementById("cupSizeInputBuyNow").value;
        document.getElementById("addonInputBuyNow").value = document.getElementById("addonInputBuyNow").value;
        document.getElementById("buyNowQuantity").value = document.getElementById("buyNowQuantity").value;
    }
}

// Event listener to update price when user selects size or add-on
document.querySelector("#size").addEventListener("change", updateTotalPrice);
document.querySelectorAll(".addon").forEach(addon => {
    addon.addEventListener("change", updateTotalPrice);
});
</script>
<script src="clicknav.js"></script>
