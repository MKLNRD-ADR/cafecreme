<?php
session_start();
include('connect.php');

// Fetch theme data
$theme_query = "SELECT bg_color1, bg_color2, font_color, logo FROM theme LIMIT 1";
$theme_result = $conn->query($theme_query);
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

// Check if the user is logged in as admin
if (!isset($_SESSION['admin_email'])) {
    header("Location: login.php");
    exit;
}

// Fetch admin profile data
$admin_email = $_SESSION['admin_email'];
$query = "SELECT * FROM admin_account WHERE Email = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $admin_email);
$stmt->execute();
$result = $stmt->get_result();
$adminData = $result->fetch_assoc();
$stmt->close();

// Count user accounts
$user_count_query = "SELECT COUNT(*) as total_users FROM user_account";
$user_count_result = $conn->query($user_count_query);
$user_count = $user_count_result->fetch_assoc()['total_users'];

// Count total orders
$total_orders_query = "SELECT SUM(sold) as total_orders FROM products";
$total_orders_result = $conn->query($total_orders_query);
$total_orders = $total_orders_result->fetch_assoc()['total_orders'] ?? 0;

// Calculate total sales from orderlist (cart_total) and orders_pos (total_price)
$total_order_sales_query = "SELECT SUM(cart_total) AS total_order_sales FROM orderlist WHERE order_status = 'received'";
$total_pos_sales_query = "SELECT SUM(total_price) AS total_pos_sales FROM orders_pos WHERE status = 'collected'";

$total_order_sales_result = $conn->query($total_order_sales_query);
$total_pos_sales_result = $conn->query($total_pos_sales_query);

// Fetch the results
$total_order_sales = $total_order_sales_result->fetch_assoc()['total_order_sales'] ?? 0;
$total_pos_sales = $total_pos_sales_result->fetch_assoc()['total_pos_sales'] ?? 0;

// Add the two values together
$total_sales = $total_order_sales + $total_pos_sales;

// Fetch product sales data
$product_sales_query = "SELECT product_name, sold FROM products";
$product_sales_result = $conn->query($product_sales_query);

$product_sales = [];

// Fetch all rows into an array
while ($row = $product_sales_result->fetch_assoc()) {
    $product_sales[] = $row;
}

// Sort the array by 'sold' column in descending order
usort($product_sales, function ($a, $b) {
    return $b['sold'] - $a['sold'];
});

// Handle saving profile info
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_profile'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $address = trim($_POST['address']);

    $update_query = "UPDATE admin_account SET Fname = ?, Lname = ?, Address = ? WHERE Email = ?";
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param("ssss", $first_name, $last_name, $address, $admin_email);
    $stmt->execute();
    $stmt->close();

    header("Location: dashboard.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="dashboard.css">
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
                <img src="<?= htmlspecialchars($adminData['image_profile']) ?>" alt="Profile Picture" width="150">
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
            <li><a href="dashboardorder.php"><i class="uil uil-chart"></i><span>Manage Order</span></a></li>
        </ul>
        <ul class="logout-mode">
            <li><a href="?action=logout"><i class="uil uil-signout"></i><span>Logout</span></a></li>
        </ul>
        </div>
    </nav>
    <div class="dashboard">
        <div class="profile-info-container">
            <h2>Dashboard</h2>
            <hr>
            <div class="rectangle-container">
                <div class="rectangle">
                    <div class="rectangle-content">
                        <i class="uil uil-user"></i>
                        <h3>User Accounts:</h3>
                        <h2><?= htmlspecialchars($user_count) ?></h2>
                    </div>
                </div>
                <div class="rectangle">
                    <div class="rectangle-content">
                        <i class="uil uil-shopping-cart"></i>
                        <h2>Total Orders:</h2>
                        <h3><?= htmlspecialchars($total_orders) ?></h3>
                    </div>
                </div>
                <div class="rectangle">
                    <div class="rectangle-content">
                        <i class="uil uil-money-withdraw"></i>
                        <h2>Total Sales:</h2>
                        <h3>P<?= number_format($total_sales, 2) ?></h3>
                    </div>
                </div>
            </div>

            <h3 style="margin-top: 50px;" class="h33">Products Top Sales</h3>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Product Name</th>
                            <th>Sold</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($product_sales as $product): ?>
                            <tr>
                                <td><?= htmlspecialchars($product['product_name']) ?></td>
                                <td><?= htmlspecialchars($product['sold']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
