<?php
session_start();
include('connect.php');

// Theme settings
$theme_query = "SELECT bg_color1, bg_color2, font_color, logo FROM theme LIMIT 1";
$theme_result = $conn->query($theme_query);
if (!$theme_result) {
    die("Error in theme query: " . $conn->error);
}
$themeData = $theme_result->fetch_assoc();
$bg_color1 = $themeData['bg_color1'] ?? '#cfc0a8'; 
$bg_color2 = $themeData['bg_color2'] ?? '#e9e2db';
$font_color = $themeData['font_color'] ?? '#391e10'; 
$logo = $themeData['logo'] ?? 'logo/logomike.png';

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit;
}

if (!isset($_SESSION['admin_email'])) {
    header("Location: login.php");
    exit;
}

$admin_email = $_SESSION['admin_email'];
$query = "SELECT * FROM admin_account WHERE Email = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $admin_email);
$stmt->execute();
$result = $stmt->get_result();
$adminData = $result->fetch_assoc();
$stmt->close();

// Get the selected order status from URL parameter, default to 'pending' if not set
$order_status = $_GET['status'] ?? 'pending';

// Fetch orders from orderlist table
$order_query = "SELECT ol.order_id, ol.order_date, ol.approve_date, ol.cart_quantity, ol.cart_total, 
                ol.order_status, ol.received_date, ol.canceled_date, ol.rejected_date, u.Fname AS customer_fname, 
                u.Lname AS customer_lname, u.ContactNo AS customer_contact, ol.address, ol.cup_size, 
                ol.addons, ol.cart_image, ol.product_name, ol.product_price, ol.payment_method
                FROM orderlist ol
                JOIN user_account u ON ol.user_id = u.user_id";

if ($order_status) {
    $order_query .= " WHERE ol.order_status = ?"; // Add the condition for filtering based on status
}

$order_query .= " ORDER BY ol.order_date DESC";

$stmt = $conn->prepare($order_query);
if ($order_status) {
    $stmt->bind_param("s", $order_status);
}
$stmt->execute();
$order_result = $stmt->get_result();
$stmt->close();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="dashboardorder.css">
    <style>
        :root {
            --font-color-primary: <?= htmlspecialchars($font_color) ?>; 
            --background-color-primary: <?= htmlspecialchars($bg_color1) ?>;
            --background-color-secondary: <?= htmlspecialchars($bg_color2) ?>;
        }
    </style>
    <link rel="stylesheet" href="https://unicons.iconscout.com/release/v4.0.0/css/line.css">
    <title>Admin Dashboard</title>
</head>
<body>
<nav>
        <div class="logo-name">
            <div class="logo-image">
                <img src="<?= htmlspecialchars($logo) ?>" alt="logo">
            </div>
            <span class="logo_name">Dashboard</span>
        </div>
        <div class="profile">
            <div class="profile-image">
                <img src="<?= htmlspecialchars($adminData['image_profile'] ?? 'default-profile.png') ?>" alt="Profile Picture" width="150">
            </div>
            <span class="profile-name"><?= htmlspecialchars($adminData['Fname']) . ' ' . htmlspecialchars($adminData['Lname']) ?></span>
            <div style="padding-top: 10px;"><strong>Admin</strong></div>
        </div>
        <div class="menu-items">
            <ul class="nav-links">
                <li><a href="dashboard.php"><i class="uil uil-estate"></i><span>Dashboard</span></a></li>
                <li><a href="dashboardprofile.php"><i class="uil uil-user"></i><span>Profile</span></a></li>
                <li><a href="dashuserinfo.php"><i class="uil uil-user-circle"></i><span>User Information</span></a></li>
                <li><a href="dashtheme.php"><i class="uil uil-palette"></i><span>Theme</span></a></li>
                <li><a href="dashproducts.php"><i class="uil uil-box"></i><span>Products</span></a></li>
                <li><a href="dashpos.php"><i class="uil uil-store"></i><span>Point of Sales</span></a></li>
            <li><a href="dashqueue.php"><i class="uil uil-clock"></i><span>Queue</span></a></li>
                <li><a href="dashinventory.php"><i class="uil uil-clipboard-notes"></i><span>Inventory</span></a></li>
                <li><a href="dashpayhistory.php"><i class="uil uil-receipt"></i><span>Payment History</span></a></li>
                <li><a href="dashboardorder.php"><i class="uil uil-receipt"></i><span>Manage Order</span></a></li>
            </ul>
            <ul class="logout-mode">
                <li><a href="?action=logout"><i class="uil uil-signout"></i><span>Logout</span></a></li>
            </ul>
        </div>
    </nav>
    <div class="dashboard">
        <div class="profile-info-container">
            <h2>Manage Orders</h2>
            <hr>

            <div class="status-buttons" style="margin-bottom: 50px;">
                <a href="?status=pending"><button class="<?= ($order_status === 'pending' ? 'active' : '') ?>">Pending</button></a>
                <a href="?status=to_receive"><button class="<?= ($order_status === 'to_receive' ? 'active' : '') ?>">To Receive</button></a>
                <a href="?status=received"><button class="<?= ($order_status === 'received' ? 'active' : '') ?>">Received</button></a>
                <a href="?status=canceled"><button class="canceled <?= ($order_status === 'canceled' ? 'active' : '') ?>">Canceled</button></a>
                <a href="?status=rejected"><button class="rejected <?= ($order_status === 'rejected' ? 'active' : '') ?>">Rejected</button></a>
            </div>

            <div class="order-list-container">
                <?php 
                $lastOrderDate = null;
                $lastCustomerId = null;
                $lastOrderStatus = null;

                if ($order_result->num_rows > 0):
                    while ($order = $order_result->fetch_assoc()):
                        $currentOrderDate = $order['order_date'];
                        $currentCustomerId = $order['customer_fname'] . ' ' . $order['customer_lname'];
                        $currentOrderStatus = $order['order_status'];

                        // If the order date, customer, or status changes, display a new order group
                        if ($currentOrderDate !== $lastOrderDate || $currentCustomerId !== $lastCustomerId || $currentOrderStatus !== $lastOrderStatus): 
                            if ($lastOrderDate !== null): ?>
                                </div> <!-- Close previous order container -->
                            <?php endif; ?>

                            <div class="order-container">
                                <div class="product-list-container">
                                    <!-- Display Customer Info once per order group -->
                                    <div class="order-group-header">
                                        <strong>Customer Name:</strong> <?= htmlspecialchars($order['customer_fname'] . ' ' . $order['customer_lname']) ?>
                                        <br>
                                        <strong>Contact Number:</strong> <?= htmlspecialchars($order['customer_contact']) ?>
                                        <br>
                                        <strong>Address:</strong> <?= htmlspecialchars($order['address']) ?>
                                        <br>
                                        <strong>Order Date:</strong> <?= htmlspecialchars($currentOrderDate) ?>
                                        <br>
                                        <strong>Status:</strong> 
                                        <span class="status <?= strtolower($currentOrderStatus) ?>"><?= htmlspecialchars($currentOrderStatus) ?></span>
                                        <br>
                                        <!-- Approve/Reject all orders in this group -->
                                        <div class="forstatus">
    <?php if ($currentOrderStatus === 'pending'): ?>
        <a href="approve_order.php?order_date=<?= urlencode($currentOrderDate) ?>&order_status=<?= urlencode($currentOrderStatus) ?>"><button>Approve All</button></a>
        <a href="reject_order.php?order_date=<?= urlencode($currentOrderDate) ?>&order_status=<?= urlencode($currentOrderStatus) ?>"><button>Reject All</button></a>
    <?php endif; ?>
</div>

                                    </div>

                            <?php 
                            $lastOrderDate = $currentOrderDate;
                            $lastCustomerId = $currentCustomerId;
                            $lastOrderStatus = $currentOrderStatus;
                        endif; ?>

                        <!-- Display individual order details -->
                        <div class="product-container">
                            <div class="product-info">
                                <div><img src="<?= htmlspecialchars($order['cart_image'] ?? 'default-product.png') ?>" alt="Product Image"></div>
                                <div class="right">
                                    <div><strong>Product Name:</strong> <?= htmlspecialchars($order['product_name']) ?></div>
                                    <div><strong>Price:</strong> ₱<?= number_format($order['product_price'], 2) ?></div>
                                    <div><strong>Quantity:</strong> <?= htmlspecialchars($order['cart_quantity']) ?></div>
                                    <?php if (!empty($order['cup_size'])): ?>
                                        <div><strong>Cup Size:</strong> <?= htmlspecialchars($order['cup_size']) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($order['addons'])): ?>
                                        <div><strong>Addons:</strong> <?= htmlspecialchars($order['addons']) ?></div>
                                    <?php endif; ?>
                                    <div><strong>Total Price:</strong> ₱<?= number_format($order['cart_total'], 2) ?></div>
                                    <div><strong>Payment Method:</strong> <?= htmlspecialchars($order['payment_method']) ?></div>
                                </div>
                            </div>
                        </div>

                    <?php endwhile;
                else: ?>
                    <p>No orders found for this status.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
