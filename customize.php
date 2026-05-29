<?php
session_start();
include('connect.php'); // Include your database connection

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

$category_query = "SELECT id, category_name FROM category";
$category_result = $conn->query($category_query);
$categories = $category_result->fetch_all(MYSQLI_ASSOC);

$base_query = "SELECT ingred_id, ingred_name, ingred_image, ingred_price FROM ingredients 
               JOIN ingred_category ON ingredients.category_id = ingred_category.id
               WHERE ingred_category.category IN ('base')";

$base_result = $conn->query($base_query);
$all_bases = $base_result->fetch_all(MYSQLI_ASSOC);

$flavor_query = "SELECT ingred_id, ingred_name, ingred_image, ingred_price FROM ingredients 
                 JOIN ingred_category ON ingredients.category_id = ingred_category.id
                 WHERE ingred_category.category IN ('flavor')";

$flavor_result = $conn->query($flavor_query);
$all_flavors = $flavor_result->fetch_all(MYSQLI_ASSOC);

$toppings_query = "SELECT ingred_id, ingred_name, ingred_image, ingred_price FROM ingredients 
                   JOIN ingred_category ON ingredients.category_id = ingred_category.id
                   WHERE ingred_category.category = 'toppings'";

$toppings_result = $conn->query($toppings_query);
$toppings = $toppings_result->fetch_all(MYSQLI_ASSOC);

$addons_query = "SELECT ingred_id, ingred_name, ingred_image, ingred_price FROM ingredients 
                   JOIN ingred_category ON ingredients.category_id = ingred_category.id
                   WHERE ingred_category.category = 'add-ons'";

$addons_result = $conn->query($addons_query);
$addons = $addons_result->fetch_all(MYSQLI_ASSOC);
$selected_size = $product['cup_size'] ?? 'Small';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customization Layout</title>
    <link rel="stylesheet" href="customize.css">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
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
    <div class="container" style="margin-top: 120px;">
        <div class="left-panel">
            <h2>Select Parts to Customize</h2>
            <div class="iceorcold">
                <a href="customize.php"><button style="background-color: var(--font-color-primary); color:white">Hot Coffee</button></a>
                <a href="customize copy.php"><button style="background-color: var(--background-color-secondary); color:black">Iced Coffee</button></a>
            </div>
            <form action="checkoutcustomize.php" method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label for="base">Base:</label>
                        <select name="base" id="base" required>
                            <option value="" disabled selected>Select a base</option>
                            <?php foreach ($all_bases as $base): ?>
                                <option value="<?= htmlspecialchars($base['ingred_id']) ?>" data-img="<?= htmlspecialchars($base['ingred_image']) ?>" data-price="<?= htmlspecialchars($base['ingred_price']) ?>">
    <?= htmlspecialchars($base['ingred_name']) ?> - ₱<?= htmlspecialchars($base['ingred_price']) ?>
</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="flavor">Flavor:</label>
                        <select name="flavor" id="flavor" required>
                            <option value="" disabled selected>Select a flavor</option>
                            <?php foreach ($all_flavors as $flavor): ?>
                                <option value="<?= htmlspecialchars($flavor['ingred_id']) ?>" data-img="<?= htmlspecialchars($flavor['ingred_image']) ?>" data-price="<?= htmlspecialchars($flavor['ingred_price']) ?>">
    <?= htmlspecialchars($flavor['ingred_name']) ?> - ₱<?= htmlspecialchars($flavor['ingred_price']) ?>
</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="toppings">Toppings:</label>
                        <select name="toppings" id="toppings" required>
                            <option value="" disabled selected>Select toppings</option>
                            <?php foreach ($toppings as $topping): ?>
                                <option value="<?= htmlspecialchars($topping['ingred_id']) ?>" data-img="<?= htmlspecialchars($topping['ingred_image']) ?>" data-price="<?= htmlspecialchars($topping['ingred_price']) ?>">
    <?= htmlspecialchars($topping['ingred_name']) ?> - ₱<?= htmlspecialchars($topping['ingred_price']) ?>
</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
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
                    <div class="form-group">
    <label for="addons">Add-ons:</label>
    <select name="addons" id="addons">
        <option value="" disabled selected>Select Add-ons</option>
        <?php foreach ($addons as $addon): ?>
            <option value="<?= htmlspecialchars($addon['ingred_id']) ?>" data-img="<?= htmlspecialchars($addon['ingred_image']) ?>" data-price="<?= htmlspecialchars($addon['ingred_price']) ?>">
    <?= htmlspecialchars($addon['ingred_name']) ?> - ₱<?= htmlspecialchars($addon['ingred_price']) ?>
</option>
        <?php endforeach; ?>
    </select>
</div>
<div class="form-row">
    <div class="form-group">
        <p id="total-price">Total: ₱0.00</p>
    </div>
</div>
<div class="form-row">
    <div class="form-group">
        <label for="quantity">Quantity:</label>
        <div class="quantity-controls">
            <button type="button" id="decrease-quantity">-</button>
            <input type="number" id="quantity" name="quantity" value="1" min="1" required>
            <button type="button" id="increase-quantity">+</button>
        </div>
    </div>
</div>

<div class="form-row">
    <div class="form-group">
        <button type="submit" class="proceed-to-checkout" id="proceed-to-checkout">Proceed to Checkout</button>
    </div>
</div>


                </div>
            </form>
        </div>
        
        <div class="right-panel">
            <div id="customized-image-container">
                <img id="base-image" src="https://via.placeholder.com/300x300">
                <img id="flavor-image" src="https://via.placeholder.com/300x300">
                <img id="topping-image" src="https://via.placeholder.com/300x300">
                <img id="addons-image" src="https://via.placeholder.com/300x300">
            </div>
        </div>
    </div>

    <script>
    let totalPrice = 0;
    const selectedItems = {
        base: null,
        flavor: null,
        toppings: null,
        addons: null
    };

    // JavaScript to update the image on selecting an ingredient
    document.querySelectorAll('select').forEach(function(select) {
        select.addEventListener('change', function() {
            var selectedOption = select.options[select.selectedIndex];
            var imgPath = selectedOption.getAttribute('data-img');
            var price = parseFloat(selectedOption.getAttribute('data-price')) || 0;
            var category = select.id;

            // Only update price and image if a new ingredient is selected for the category
            if (selectedItems[category] !== selectedOption.value) {
                // If there was a previously selected ingredient in this category, subtract its price
                if (selectedItems[category] !== null) {
                    var previousSelectedOption = document.querySelector(`#${category} option[value="${selectedItems[category]}"]`);
                    var previousPrice = parseFloat(previousSelectedOption.getAttribute('data-price')) || 0;
                    totalPrice -= previousPrice; // Subtract previous price
                }

                // Update the selected item for the category
                selectedItems[category] = selectedOption.value;

                // Update images for base, flavor, and topping
                if (category === 'base' && imgPath) {
                    document.getElementById('base-image').src = imgPath;
                    document.getElementById('base-image').style.top = "200px";  // Set position
                    document.getElementById('base-image').style.left = "100px"; // Adjust as needed
                }
                if (category === 'flavor' && imgPath) {
                    document.getElementById('flavor-image').src = imgPath;
                    document.getElementById('flavor-image').style.top = "30px"; // Set position
                    document.getElementById('flavor-image').style.left = "80px"; // Adjust as needed
                }
                if (category === 'toppings' && imgPath) {
                    document.getElementById('topping-image').src = imgPath;
                    document.getElementById('topping-image').style.top = "0px"; // Set position
                    document.getElementById('topping-image').style.left = "100px"; // Adjust as needed
                }
                if (category === 'addons' && imgPath) {
                    document.getElementById('addons-image').src = imgPath;
                    document.getElementById('addons-image').style.top = "0px"; // Set position
                    document.getElementById('addons-image').style.left = "90px"; // Adjust as needed
                }

                // Add the price for the selected ingredient
                totalPrice += price;

                // Display the total price
                document.getElementById('total-price').textContent = "Total: ₱" + totalPrice.toFixed(2);
            }
        });
    });
    let quantity = 1;

// Update total price when quantity changes
document.getElementById('increase-quantity').addEventListener('click', function() {
    quantity++;
    document.getElementById('quantity').value = quantity;
    updateTotalPrice();
});

document.getElementById('decrease-quantity').addEventListener('click', function() {
    if (quantity > 1) {
        quantity--;
        document.getElementById('quantity').value = quantity;
        updateTotalPrice();
    }
});

// Update the total price including quantity
let selectedCupSizePrice = 0; // To track the selected cup size price

// Update total price when cup size changes
document.getElementById('size').addEventListener('change', function() {
    let selectedCupSizeOption = this.options[this.selectedIndex];
    selectedCupSizePrice = parseFloat(selectedCupSizeOption.getAttribute('data-price')) || 0;
    updateTotalPrice();
});

// Update the total price including cup size and quantity
function updateTotalPrice() {
    let total = 0;

    // Calculate the total price for selected items, taking quantity into account
    for (let category in selectedItems) {
        if (selectedItems[category] !== null) {
            let selectedOption = document.querySelector(`#${category} option[value="${selectedItems[category]}"]`);
            let price = parseFloat(selectedOption.getAttribute('data-price')) || 0;
            total += price;
        }
    }

    // Add the selected cup size price
    total += selectedCupSizePrice;

    totalPrice = total * quantity; // Multiply by quantity
    document.getElementById('total-price').textContent = "Total: ₱" + totalPrice.toFixed(2);
}

</script>
<script src="clicknav.js"></script>

</body>
</html>

