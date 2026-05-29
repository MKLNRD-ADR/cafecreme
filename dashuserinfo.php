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

// Handle logout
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

// Fetch user data from the user_account table
$search_query = "";
if (isset($_POST['search'])) {
    $search_query = trim($_POST['search_query']);
    $user_query = "SELECT user_id, Fname, Lname, Address, Address2, Email, statuss, verify, image_profile, failed_attempts 
                   FROM user_account 
                   WHERE Fname LIKE ? OR Lname LIKE ? OR Email LIKE ? OR Address LIKE ? OR statuss LIKE ?";
    $search_term = "%" . $search_query . "%";
    $stmt = $conn->prepare($user_query);
    $stmt->bind_param("sssss", $search_term, $search_term, $search_term, $search_term, $search_term);
} else {
    $user_query = "SELECT user_id, Fname, Lname, Address, Address2, Email, statuss, verify, image_profile, failed_attempts FROM user_account";
    $stmt = $conn->prepare($user_query);
}
$stmt->execute();
$user_result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="dashuserinfo.css">
    <style>
        :root {
            --font-color-primary: <?= htmlspecialchars($font_color) ?>; 
            --background-color-primary: <?= htmlspecialchars($bg_color1) ?>;
            --background-color-secondary: <?= htmlspecialchars($bg_color2) ?>;
        }
    </style>
    <link rel="stylesheet" href="https://unicons.iconscout.com/release/v4.0.0/css/line.css">
    <title>Admin Dashboard</title>
    <link rel="icon" href="images/favicon.ico" type="image/x-icon">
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
        <h2>User Information</h2>
        <hr>
        <div class="reports">
        <h1>Manage Users</h1>
        <form action="userreports.php">
            <input type="submit" value="generate reports">
        </form>

        </div>
        <div class="top">
            <div class="search">
            <form method="POST" action="" style="text-align: center; margin-bottom: 20px;">
            <input type="text" name="search_query" placeholder="Search" value="<?= htmlspecialchars($search_query) ?>">
            <button type="submit" name="search">Search</button>
        </form>
            </div>
            <div>
            <form method="POST" action="delete_users.php" id="deleteForm">
            <input type="hidden" name="user_ids" id="delete_user_ids">
        </form>
        <form method="POST" action="block_users.php" id="blockForm">
            <input type="hidden" name="user_ids" id="block_user_ids">
        </form>
        <form method="POST" action="unblock_users.php" id="unblockForm">
            <input type="hidden" name="user_ids" id="unblock_user_ids">
        </form>
        <button onclick="submitForm('deleteForm')">Delete Selected</button>
        <button onclick="submitForm('blockForm')">Block Selected</button>
        <button onclick="submitForm('unblockForm')">Unblock Selected</button>

            </div>
        </div>
        <table border="1" cellpadding="10" cellspacing="0" style="width: 100%; text-align: left;">
            <thead>
                <tr>
                    <th><input type="checkbox" id="selectAll" onclick="toggleSelectAll()"></th>
                    <th>User ID</th>
                    <th>Full Name</th>
                    <th>Address</th>
                    <th>Address 2</th>
                    <th>Email</th>
                    <th>Status</th>
                    <th>Verified</th>
                    <th>Failed Attempts</th> <!-- New Column -->
                    <th>Profile Image</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($user = $user_result->fetch_assoc()): ?>
                    <tr>
                        <td><input type="checkbox" class="userCheckbox" value="<?= $user['user_id'] ?>"></td>
                        <td><?= htmlspecialchars($user['user_id']) ?></td>
                        <td><?= htmlspecialchars($user['Fname'] . ' ' . $user['Lname']) ?></td>
                        <td><?= htmlspecialchars($user['Address']) ?></td>
                        <td><?= htmlspecialchars($user['Address2']) ?></td>
                        <td><?= htmlspecialchars($user['Email']) ?></td>
                        <td><?= htmlspecialchars($user['statuss']) ?></td>
                        <td><?= htmlspecialchars($user['verify']) ?></td>
                        <td><?= htmlspecialchars($user['failed_attempts']) ?></td> <!-- Display failed attempts -->
                        <td>
                            <?php if (!empty($user['image_profile'])): ?>
                                <img src="<?= htmlspecialchars($user['image_profile']) ?>" alt="User Profile" width="50" height="50">
                            <?php else: ?>
                                No Image
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

    </div>
</div>
<script>
    function submitForm(formId) {
        const checkboxes = document.querySelectorAll('.userCheckbox:checked');
        const userIds = Array.from(checkboxes).map(cb => cb.value);
        document.getElementById(formId).querySelector('input[type="hidden"]').value = JSON.stringify(userIds);
        document.getElementById(formId).submit();
    }

    function toggleSelectAll() {
        const checkboxes = document.querySelectorAll('.userCheckbox');
        const selectAll = document.getElementById('selectAll').checked;
        checkboxes.forEach(checkbox => checkbox.checked = selectAll);
    }
</script>

</body>
</html>
