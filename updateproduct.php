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

// Check admin session
if (!isset($_SESSION['admin_email'])) {
    header("Location: login.php");
    exit;
}

// Fetch admin data
$admin_email = $_SESSION['admin_email'];
$query = "SELECT * FROM admin_account WHERE Email = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $admin_email);
$stmt->execute();
$result = $stmt->get_result();
$adminData = $result->fetch_assoc();
$stmt->close();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="updateproduct.css">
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
                <li><a href="dashboardprofile.php"><i class="uil uil-estate"></i><span>Profile</span></a></li>
                <li><a href="dashuserinfo.php"><i class="uil uil-files-landscapes"></i><span>User Information</span></a></li>
                <li><a href="dashtheme.php"><i class="uil uil-files-landscapes"></i><span>Theme</span></a></li>
                <li><a href="dashproducts.php"><i class="uil uil-chart"></i><span>Products</span></a></li>
                <li><a href="dashreports.php"><i class="uil uil-thumbs-up"></i><span>Reports</span></a></li>
                <li><a href="dashinventory.php"><i class="uil uil-comments"></i><span>Inventory</span></a></li>
                <li><a href="dashpayhistory.php"><i class="uil uil-share"></i><span>Payment History</span></a></li>
            </ul>
            <ul class="logout-mode">
                <li><a href="logout.php"><i class="uil uil-signout"></i><span>Logout</span></a></li>
            </ul>
        </div>
    </nav>
    <div class="dashboard">
        <div class="profile-info-container">
            <h2>Products</h2>
            <hr>
            <h1>Update Product</h1>
        </div>
    </div>
</body>
</html>
