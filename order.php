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

// Logout logic
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location: login.php"); 
    exit;
}

if (isset($_SESSION['user_email'])) {
    $email = $_SESSION['user_email'];

    // Get user account details
    $stmt = $conn->prepare("SELECT user_id, image_profile, verify FROM user_account WHERE Email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $user_id = $user['user_id'];
        $image_profile = $user['image_profile'] ?: 'uploads/noprofile.jpg';
        $verify = $user['verify'];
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
    $cart_count = $cart_data['cart_count'] ?? 0;
} else {
    $image_profile = 'uploads/noprofile.jpg'; 
    $verify = "No verification data"; 
    $cart_count = 0;
}

// Set default status to 'pending'
$order_status = $_GET['status'] ?? 'pending'; // Default to 'pending' if no status is provided

// Modify the order query to include the status filter
$order_query = "SELECT ol.order_id, ol.order_date, ol.approve_date, ol.cart_quantity, ol.cart_total, 
                ol.order_status, ol.received_date, ol.canceled_date, ol.rejected_date, u.Fname AS customer_fname, 
                u.Lname AS customer_lname, u.ContactNo AS customer_contact, ol.address, ol.cup_size, 
                ol.addons, ol.cart_image, ol.product_name, ol.product_price, ol.payment_method
                FROM orderlist ol
                JOIN user_account u ON ol.user_id = u.user_id
                WHERE ol.user_id = ? AND ol.order_status = ?";  // Added filter for order_status

// Modify the statement to bind the logged-in user's user_id and the status filter
$stmt = $conn->prepare($order_query);
$stmt->bind_param("is", $user_id, $order_status); // Bind the user_id and status filter
$stmt->execute();
$order_result = $stmt->get_result();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Page</title>
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="order.css">
    <style>
        :root {
            --font-color-primary: <?= htmlspecialchars($font_color) ?>; 
            --background-color-primary: <?= htmlspecialchars($bg_color1) ?>;
            --background-color-secondary: <?= htmlspecialchars($bg_color2) ?>;
        }
        .btn.active {
            background-color: #391e10; /* Dark brown for active state */
            color: white;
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

<div class="content-container">
    <div class="content-header">
        <div class="left-content">
            <h1>Orders</h1>
        </div>
        <div class="right-content">
            <div class="button-container">
                <button class="btn approve-btn <?= $order_status === 'pending' ? 'active' : '' ?>" onclick="filterOrders('pending')">Approve</button>
                <button class="btn receive-btn <?= $order_status === 'to_receive' ? 'active' : '' ?>" onclick="filterOrders('to_receive')">To Receive</button>
                <button class="btn received-btn <?= $order_status === 'received' ? 'active' : '' ?>" onclick="filterOrders('received')">Received</button>
                <button class="btn canceled-btn <?= $order_status === 'canceled' ? 'active' : '' ?>" onclick="filterOrders('canceled')">Canceled</button>
                <button class="btn rejected-btn <?= $order_status === 'rejected' ? 'active' : '' ?>" onclick="filterOrders('rejected')">Rejected</button>
            </div>
        </div>
    </div>
    <div class="orders-list">
    <?php if ($order_result->num_rows > 0) { ?>
        <?php while ($order = $order_result->fetch_assoc()) { ?>
            <div class="order-item">
                <div class="order">
                    <div class="order-image">
                        <img src="<?= htmlspecialchars($order['cart_image'] ?? 'default-product.png') ?>" alt="Product Image">
                    </div>
                    <div>
                        <p><?= htmlspecialchars($order['product_name']) ?></p>
                        <p>₱<?= number_format($order['product_price'], 2) ?></p> <!-- Display product price from orders table -->
                        <p>Size: <?= htmlspecialchars($order['cup_size'] ?? 'N/A') ?></p>
                        <?php if (!empty($order['addons'])) { ?>
                            <p>Add-ons: <?= htmlspecialchars($order['addons']) ?></p>
                        <?php } ?>
                    </div>
                </div>
                <div class="order-details">
                    <p class="quantity">Quantity: <?= htmlspecialchars($order['cart_quantity']) ?></p>
                    <p class="price">Total: ₱<?= number_format($order['cart_total'], 2) ?></p> <!-- Total cost as cart_total -->
                    <p>Status: <?= htmlspecialchars($order['order_status']) ?></p>
                    <p>Payment Method: <?= htmlspecialchars($order['payment_method'] ?? 'N/A') ?></p>
                    <p>Order Date: <?= htmlspecialchars($order['order_date']) ?></p>

                    <?php if ($order['order_status'] === 'to_receive') { ?>
                        <p>Approved Date: <?= htmlspecialchars($order['approve_date'] ?? 'N/A') ?></p>
                        <form action="toreceived.php" method="POST" style="display: inline;">
                            <input type="hidden" name="order_id" value="<?= $order['order_id'] ?>">
                            <button type="submit" class="btn received-btn">Received</button>
                        </form>
                    <?php } elseif ($order['order_status'] === 'received') { ?>
                        <p>Approved Date: <?= htmlspecialchars($order['approve_date'] ?? 'N/A') ?></p>
                        <p>Received Date: <?= htmlspecialchars($order['received_date'] ?? 'N/A') ?></p>
                    <?php } elseif ($order['order_status'] === 'canceled') { ?>
                        <p>Canceled Date: <?= htmlspecialchars($order['canceled_date'] ?? 'N/A') ?></p>
                    <?php } elseif ($order['order_status'] === 'pending') { ?>
                        <form action="cancel.php" method="POST" style="display: inline;">
                            <input type="hidden" name="order_id" value="<?= $order['order_id'] ?>">
                            <button type="submit" class="btn cancel-btn">Cancel</button>
                        </form>
                    <?php } elseif ($order['order_status'] === 'rejected') { ?>
                        <p>Rejected Date: <?= htmlspecialchars($order['rejected_date'] ?? 'N/A') ?></p>
                    <?php } ?>
                </div>
            </div>
        <?php } ?>
    <?php } else { ?>
        <div class="no-orders">
            <p>No orders available.</p>
        </div>
    <?php } ?>
</div>

</div>
<script>
    let subMenu = document.getElementById("subMenu");

function toggleMenu() {
    subMenu.classList.toggle("open-menu");
}

function filterOrders(status) {
    window.location.href = `order.php?status=${status}`;
}
</script>
</body>
</html>
