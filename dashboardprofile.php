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
</head>
<body>
    <!-- Navigation Bar -->
    <<nav>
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
            <li><a href="dashboardorder.php"><i class="uil uil-receipt"></i><span>Manage Order</span></a></li>
        </ul>
        <ul class="logout-mode">
            <li><a href="?action=logout"><i class="uil uil-signout"></i><span>Logout</span></a></li>
        </ul>
        </div>
    </nav>

    <!-- Main Content (Profile Information) -->
    <div class="dashboard">
        <div class="profile-info-container">
            <!-- Section Title -->
            <h2>Profile</h2>
            <hr>
            
            <!-- Profile Info Section -->
            <form action="save_changes.php" method="POST" enctype="multipart/form-data" class="profile-info-form">
                <div class="profile-section">
                    <div class="profile-info-row">
                        <div class="profile-image-container">
                            <img src="<?= htmlspecialchars($adminData['image_profile']) ?>" alt="Profile Picture">
                            <label for="image" class="image-upload-btn">
                                <i class="uil uil-camera"></i>
                            </label>
                            <input type="file" name="image" id="image" style="display:none;">
                            <!-- Hidden input to retain existing image -->
                            <input type="hidden" name="existing_image" value="<?= htmlspecialchars($adminData['image_profile']) ?>">
                        </div>
                        <div class="profile-details">
                            <span class="profile-name"><?= htmlspecialchars($adminData['Fname']) . ' ' . htmlspecialchars($adminData['Lname']) ?></span>
                            <span class="profile-email"><?= htmlspecialchars($adminData['Email']) ?></span>
                            <span class="profile-role">Admin</span>
                        </div>
                    </div>
                    <div>
                        <a href="dashprofilepassword.php" class="changepass">Change password</a>
                    </div>
                </div>
    <div class="form-group">
        <label for="first-name">First Name</label>
        <input type="text" id="first-name" name="first_name" value="<?= htmlspecialchars($adminData['Fname']) ?>" required>
    </div>
    <div class="form-group">
        <label for="last-name">Last Name</label>
        <input type="text" id="last-name" name="last_name" value="<?= htmlspecialchars($adminData['Lname']) ?>" required>
    </div>
    <div class="form-group">
        <label for="address">Address</label>
        <input type="text" id="address" name="address" value="<?= htmlspecialchars($adminData['Address']) ?>" required>
    </div>
    <div class="form-group">
        <label for="address2">Address 2 (Optional)</label>
        <input type="text" id="address2" name="address2" value="<?= htmlspecialchars($adminData['Address2']) ?>" required>
    </div>
    <div class="form-group">
        <label for="contact-no">Contact Number</label>
        <input type="text" id="contact-no" name="contact_no" value="<?= htmlspecialchars($adminData['ContactNo']) ?>" required>
    </div>
    <div class="form-group">
        <button type="submit" name="save_profile" class="save-button">Save Changes</button>
    </div>
</form>

        </div>
    </div>
    <script>
    document.getElementById('image').addEventListener('change', function(event) {
        var reader = new FileReader();
        
        reader.onload = function() {
            var output = document.querySelector('.profile-image-container img');
            output.src = reader.result; // Update the image source to the selected file
        }
        
        if (event.target.files[0]) {
            reader.readAsDataURL(event.target.files[0]);
        }
    });
</script>

</body>
</html>
