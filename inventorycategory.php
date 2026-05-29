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

// Fetch categories from ingred_category table
$category_query = "SELECT id, category FROM ingred_category";
$category_result = $conn->query($category_query);

// Handle adding new category
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['category_name']) && !isset($_POST['category_id'])) {
    $category_name = trim($_POST['category_name']);
    if (!empty($category_name)) {
        $insert_query = "INSERT INTO ingred_category (category) VALUES (?)";
        $stmt = $conn->prepare($insert_query);
        $stmt->bind_param("s", $category_name);
        $stmt->execute();
        $stmt->close();
        echo "<script>
                alert('Category added successfully!');
                window.location.href = '" . $_SERVER['PHP_SELF'] . "';
              </script>";
        exit;
    }
}

// Handle updating category name
if (isset($_POST['category_id']) && isset($_POST['update_category'])) {
    $category_id = intval($_POST['category_id']);
    $category_name = trim($_POST['category_name']);
    if ($category_id > 0 && !empty($category_name)) {
        $update_query = "UPDATE ingred_category SET category = ? WHERE id = ?";
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param("si", $category_name, $category_id);
        $stmt->execute();
        $stmt->close();
        echo "<script>
                alert('Category successfully updated!');
                window.location.href = '" . $_SERVER['PHP_SELF'] . "';
              </script>";
        exit;
    }
}

// Handle deleting selected categories
if (isset($_POST['delete_selected'])) {
    if (isset($_POST['category_ids']) && is_array($_POST['category_ids'])) {
        $category_ids = implode(",", $_POST['category_ids']);
        $delete_query = "DELETE FROM ingred_category WHERE id IN ($category_ids)";
        $conn->query($delete_query);
        echo "<script>
                alert('Selected categories deleted successfully!');
                window.location.href = '" . $_SERVER['PHP_SELF'] . "';
              </script>";
        exit;
    }
}

// Handle single deletion
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_single'])) {
    $category_id = intval($_POST['delete_single']);
    if ($category_id > 0) {
        $delete_query = "DELETE FROM ingred_category WHERE id = ?";
        $stmt = $conn->prepare($delete_query);
        $stmt->bind_param("i", $category_id);
        $stmt->execute();
        $stmt->close();
        echo "<script>
                alert('Category deleted successfully!');
                window.location.href = '" . $_SERVER['PHP_SELF'] . "';
              </script>";
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="addcategory.css">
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
            <h2>Inventory</h2>
            <hr>
            <h1>Add Category</h1>

            <div class="top">
            <div class="inputs">
                <form method="POST" action="">
                    <div>
                    <label for="category_name">Category Name:</label>
                    <input type="text" id="category_name" name="category_name" required>
                    </div>
                    <div class="addbutton">
                    <button type="submit">Add Category</button>
                    </div>
                </form>
            </div>
            <div>
                <a href="dashinventory.php"><button>Back</button></a>
                <form method="POST" action="">
                <button type="submit" name="delete_selected">Delete Selected</button>
            </div>
           </div>
            <div>
                    <table border="1">
                        <thead>
                            <tr>
                                <th><input type="checkbox" id="select_all" onclick="selectAll()"></th>
                                <th>Category Name</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($category_result->num_rows > 0): ?>
                                <?php while ($category = $category_result->fetch_assoc()): ?>
                                    <tr>
                                        <td><input type="checkbox" name="category_ids[]" value="<?= htmlspecialchars($category['id']) ?>"></td>
                                        <td>
                                            <form method="POST" action="" style="display: inline;">
                                                <input type="text" name="category_name" value="<?= htmlspecialchars($category['category']) ?>" required>
                                                <input type="hidden" name="category_id" value="<?= htmlspecialchars($category['id']) ?>">
                                                <button type="submit" name="update_category">Update</button>
                                            </form>
                                        </td>
                                        <td>
                                            <form method="POST" action="" style="display: inline;">
                                                <input type="hidden" name="delete_single" value="<?= htmlspecialchars($category['id']) ?>">
                                                <button type="submit" style="border: none; background: none; cursor: pointer;">
                                                    <i class="uil uil-trash-alt" style="color: red; font-size: 18px;"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3">No categories found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </form>
            </div>            
        </div>
    </div>
    <script>
        function selectAll() {
            const checkboxes = document.querySelectorAll('input[name="category_ids[]"]');
            const selectAllCheckbox = document.getElementById('select_all');
            checkboxes.forEach(checkbox => checkbox.checked = selectAllCheckbox.checked);
        }
    </script>
</body>
</html>
