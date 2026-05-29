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

// Fetch admin profile data from the database
$admin_email = $_SESSION['admin_email'];
$query = "SELECT * FROM admin_account WHERE Email = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $admin_email);
$stmt->execute();
$result = $stmt->get_result();
$adminData = $result->fetch_assoc();
$stmt->close();

// Handle saving profile info
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_profile'])) {
    // Get updated profile data
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $address = trim($_POST['address']);

    // Update profile info in the database
    $update_query = "UPDATE admin_account SET Fname = ?, Lname = ?, Address = ? WHERE Email = ?";
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param("ssss", $first_name, $last_name, $address, $admin_email);
    $stmt->execute();
    $stmt->close();

    // Refresh the page after saving
    header("Location: dashboardprofile.php");
    exit;
}
$orders_query = "SELECT order_id FROM orders_pos WHERE status = 'processing'";
$orders_result = $conn->query($orders_query);
$collect_orders_query = "SELECT order_id FROM orders_pos WHERE status = 'to_collect'";
$collect_orders_result = $conn->query($collect_orders_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="dashqueue.css">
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
    <!-- Navigation Bar -->
    <nav>
        <div class="logo-name">
            <div class="logo-image">
                 <img src="<?= htmlspecialchars($logo) ?>" alt="logo">
            </div>
            <span class="logo_name">Dashboard</span>
        </div>

        <!-- Profile Section -->
        <div class="profile">
            <div class="profile-image">
                <img src="<?= htmlspecialchars($adminData['image_profile']) ?>" alt="Profile Picture" width="150">
            </div>
            <span class="profile-name"><?= htmlspecialchars($adminData['Fname']) . ' ' . htmlspecialchars($adminData['Lname']) ?></span>
            <div style="padding-top: 10px;"><strong>Admin</strong></div>
        </div>

        <!-- Navigation Menu -->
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
            <h2>Queue</h2>
            <hr>
            <h1>Queueing</h1>
            <div class="large-container-wrapper">
                <!-- Processing Orders Section -->
                <div class="large-container">
                    <h3>Processing Orders</h3>
                    <div class="orders-list">
                        <?php if ($orders_result->num_rows > 0): ?>
                            <?php while ($order = $orders_result->fetch_assoc()): ?>
                            <div class="order-item">
                                <input type="checkbox" id="order-<?= htmlspecialchars($order['order_id']) ?>" name="orders[]" value="<?= htmlspecialchars($order['order_id']) ?>">
                                <label for="order-<?= htmlspecialchars($order['order_id']) ?>">
                                    Order ID: <?= htmlspecialchars($order['order_id']) ?>
                                </label>
                            </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p>No orders are currently processing.</p>
                        <?php endif; ?>
                    </div>
                    <!-- "Ready to Serve" Button -->
                    <button class="order-button">Ready to Serve</button>
                </div>

                <!-- Collect Orders Section -->
                <div class="large-container">
                    <h3>Collect Orders</h3>
                    <div class="orders-list">
                        <?php if ($collect_orders_result->num_rows > 0): ?>
                            <?php while ($order = $collect_orders_result->fetch_assoc()): ?>
                            <div class="order-item">
                                <input type="checkbox" id="collect-order-<?= htmlspecialchars($order['order_id']) ?>" name="collect_orders[]" value="<?= htmlspecialchars($order['order_id']) ?>">
                                <label for="collect-order-<?= htmlspecialchars($order['order_id']) ?>">
                                    Order ID: <?= htmlspecialchars($order['order_id']) ?>
                                </label>
                            </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p>No orders are ready for collection.</p>
                        <?php endif; ?>
                    </div>
                    <!-- "Collected" Button -->
                    <button class="order-button-collected">Collected</button>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript for Handling Button Clicks and AJAX -->
    <script>
        function updateOrderStatus(orderIds, newStatus, targetUrl) {
            const xhr = new XMLHttpRequest();
            xhr.open('POST', targetUrl, true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            
            const data = 'order_ids=' + JSON.stringify(orderIds) + '&status=' + newStatus;
            xhr.send(data);
            
            xhr.onload = function () {
                if (xhr.status === 200) {
                    alert('Order status updated successfully!');
                    location.reload(); 
                } else {
                    alert('Error updating order status.');
                }
            };
        }

        document.querySelector('.order-button').addEventListener('click', function () {
            const selectedOrders = [];
            document.querySelectorAll('input[name="orders[]"]:checked').forEach(function (checkbox) {
                selectedOrders.push(checkbox.value);
            });

            if (selectedOrders.length > 0) {
                updateOrderStatus(selectedOrders, 'to_collect', 'updateorderstatus.php');
            } else {
                alert('Please select at least one order to mark as ready to serve.');
            }
        });

        document.querySelector('.order-button-collected').addEventListener('click', function () {
            const selectedOrders = [];
            document.querySelectorAll('input[name="collect_orders[]"]:checked').forEach(function (checkbox) {
                selectedOrders.push(checkbox.value);
            });

            if (selectedOrders.length > 0) {
                updateOrderStatus(selectedOrders, 'collected', 'updateorderstatus.php');
            } else {
                alert('Please select at least one order to mark as collected.');
            }
        });
    </script>
</body>
</html>
