<?php
session_start();
include('connect.php');

// Fetch theme settings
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

// Ensure $adminData is valid before using it
$fname = isset($adminData['Fname']) ? htmlspecialchars($adminData['Fname']) : 'Unknown';
$lname = isset($adminData['Lname']) ? htmlspecialchars($adminData['Lname']) : 'User';
$image_profile = isset($adminData['image_profile']) ? htmlspecialchars($adminData['image_profile']) : 'default-profile.png';

// Initialize alert message
$alert = null;

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current_password = trim($_POST['current_password']);
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);

    // Fetch the current password from the database
    $query = "SELECT Password FROM admin_account WHERE Email = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $admin_email);
    $stmt->execute();
    $result = $stmt->get_result();
    $adminData = $result->fetch_assoc();
    $stmt->close();

    if (!password_verify($current_password, $adminData['Password'])) {
        $alert = "Current password is incorrect.";
    } elseif ($new_password !== $confirm_password) {
        $alert = "New password and confirm password do not match.";
    } else {
        // Update the password
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $update_query = "UPDATE admin_account SET Password = ? WHERE Email = ?";
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param("ss", $hashed_password, $admin_email);

        if ($stmt->execute()) {
            $alert = "Password changed successfully!";
        } else {
            $alert = "Failed to update password.";
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="dashboardprofile.css">
    <style>
        :root {
            --font-color-primary: <?= htmlspecialchars($font_color) ?>; 
            --background-color-primary: <?= htmlspecialchars($bg_color1) ?>;
            --background-color-secondary: <?= htmlspecialchars($bg_color2) ?>;
        }
    </style>
    <link rel="stylesheet" href="https://unicons.iconscout.com/release/v4.0.0/css/line.css">
    <title>Admin Dashboard</title>
    <script>
        // Display alert message only if there is one
        window.onload = function() {
            const alertMessage = <?php echo json_encode($alert); ?>;
            if (alertMessage) {
                alert(alertMessage); // Show the alert
            }
        };
    </script>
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
    <div class="profile">
        <div class="profile-image">
            <img src="<?= $image_profile ?>" alt="Profile Picture" width="150">
        </div>
        <span class="profile-name"><?= $fname . ' ' . $lname ?></span>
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

    <!-- Main Content -->
    <div class="dashboard" style="margin-top: 20px;">
        <div class="profile-info-container">
            <h2>Change Password</h2>
            <hr>
            <form action="dashprofilepassword.php" method="POST" class="change-password-form">
                <div class="form-group">
                    <label for="current-password">Current Password</label>
                    <input type="password" id="current-password" name="current_password" required>
                </div>
                <div class="form-group">
                    <label for="new-password">New Password</label>
                    <input type="password" id="new-password" name="new_password" required>
                </div>
                <div class="form-group">
                    <label for="confirm-password">Confirm Password</label>
                    <input type="password" id="confirm-password" name="confirm_password" required>
                </div>
                <div class="form-group">
                    <button type="submit" name="change_password" class="save-button">Change Password</button>
                    <a href="dashboardprofile.php" class="backs">Back</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
