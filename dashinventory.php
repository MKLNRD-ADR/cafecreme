<?php
session_start();
include('connect.php');

// Logout functionality
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit;
}

// Fetch theme data
$theme_query = "SELECT bg_color1, bg_color2, font_color, logo FROM theme LIMIT 1";
$theme_result = $conn->query($theme_query);
$themeData = $theme_result->fetch_assoc();
$bg_color1 = $themeData['bg_color1'] ?? '#cfc0a8';
$bg_color2 = $themeData['bg_color2'] ?? '#e9e2db';
$font_color = $themeData['font_color'] ?? '#391e10';
$logo = $themeData['logo'] ?? 'logo/logomike.png';

// Check admin login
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

// Handle search and filter
$search = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? '';

// Fetch ingredients with category names
$ingredients_query = "
    SELECT 
        i.ingred_id, 
        i.ingred_name, 
        i.ingred_stock, 
        i.ingred_price, 
        i.ingred_image, 
        c.category AS ingred_category
    FROM ingredients i
    LEFT JOIN ingred_category c ON i.category_id = c.id
    WHERE 1=1
";

// Add search condition
if (!empty($search)) {
    $ingredients_query .= " AND i.ingred_name LIKE ?";
}

// Add category filter condition
if (!empty($category_filter)) {
    $ingredients_query .= " AND c.category = ?";
}

$stmt = $conn->prepare($ingredients_query);

// Bind parameters dynamically
$param_types = '';
$params = [];
if (!empty($search)) {
    $param_types .= 's';
    $params[] = '%' . $search . '%';
}
if (!empty($category_filter)) {
    $param_types .= 's';
    $params[] = $category_filter;
}

if ($param_types) {
    $stmt->bind_param($param_types, ...$params);
}

$stmt->execute();
$ingredients_result = $stmt->get_result();

// Fetch distinct categories from the ingred_category table
$categories_query = "SELECT DISTINCT category FROM ingred_category";
$categories_result = $conn->query($categories_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="dashinventory.css">
    <style>
        :root {
            --font-color-primary: <?= htmlspecialchars($font_color) ?>;
            --background-color-primary: <?= htmlspecialchars($bg_color1) ?>;
            --background-color-secondary: <?= htmlspecialchars($bg_color2) ?>;
        }
    </style>
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/@iconscout/unicons/css/line.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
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
            <div style="margin-top: 10px;"><strong>Admin</strong></div>
        </div>
        <div class="menu-items">
            <ul class="nav-links">
                <li><a href="dashboard.php"><i class="uil uil-estate"></i><span>Dashboard</span></a></li>
                <li><a href="dashboardprofile.php"><i class="uil uil-user"></i>Profile</a></li>
                <li><a href="dashuserinfo.php"><i class="uil uil-user-circle"></i>User Information</a></li>
                <li><a href="dashtheme.php"><i class="uil uil-palette"></i>Theme</a></li>
                <li><a href="dashproducts.php"><i class="uil uil-box"></i>Products</a></li>
                <li><a href="dashpos.php"><i class="uil uil-store"></i><span>Point of Sales</span></a></li>
            <li><a href="dashqueue.php"><i class="uil uil-clock"></i><span>Queue</span></a></li>
                <li><a href="dashinventory.php"><i class="uil uil-clipboard-notes"></i>Inventory</a></li>
                <li><a href="dashpayhistory.php"><i class="uil uil-receipt"></i>Payment History</a></li>
                <li><a href="dashboardorder.php"><i class="uil uil-chart"></i><span>Manage Order</span></a></li>
            </ul>
            <ul class="logout-mode">
                <li><a href="?action=logout"><i class="uil uil-signout"></i>Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="dashboard">
        <div class="profile-info-container">
            <h2>Inventory</h2>
            <hr>
            <div class="reports">
        <h1>Manage Ingredients</h1>
        <form action="ingredientsreports.php">
            <input type="submit" value="generate reports">
        </form>

        </div>

            <!-- Filter and Search Section -->
            <div class="top">
                <div class="filter-section">
                    <form method="GET" action="">
                        <input type="text" name="search" placeholder="Search by name" value="<?= htmlspecialchars($search) ?>">
                        <select name="category">
                            <option value="">All Categories</option>
                            <?php
                            // Loop through the fetched categories and populate the dropdown
                            while ($category = $categories_result->fetch_assoc()) {
                                $selected = ($category['category'] === $category_filter) ? 'selected' : '';
                                echo "<option value='" . htmlspecialchars($category['category']) . "' $selected>" . htmlspecialchars($category['category']) . "</option>";
                            }
                            ?>
                        </select>
                        <button type="submit">Apply Filter</button>
                    </form>
                </div>
                <div>
                    <a href="inventoryadd.php"><button>Add Ingredients</button></a>
                    <a href="inventorycategory.php"><button>Add Category</button></a>
                    <button onclick="deleteSelected()">Delete Selected</button>
                </div>
            </div>

            <!-- Select All Button -->
            <div class="select-all-container">
                <button id="selectAllBtn" onclick="toggleSelectAll()">Select All</button>
            </div>

            <!-- Products Grid -->
            <div class="products-grid">
                <?php while ($ingredient = $ingredients_result->fetch_assoc()) { ?>
                    <div style="position: relative;">
                    <div class="product-container">
                        <input type="checkbox" class="product-checkbox" id="checkbox-<?= $ingredient['ingred_id'] ?>" value="<?= $ingredient['ingred_id'] ?>">
                        <img src="<?= htmlspecialchars($ingredient['ingred_image']) ?>" alt="Product Image">
                        <div class="product-info">
                            <h4><?= htmlspecialchars($ingredient['ingred_name']) ?></h4>
                            <p><strong>Stock:</strong> <?= htmlspecialchars($ingredient['ingred_stock']) ?></p>
                            <p><strong>Category:</strong> <?= htmlspecialchars($ingredient['ingred_category']) ?></p>
                            <p class="price"><strong>Price:</strong> ₱<?= htmlspecialchars($ingredient['ingred_price']) ?></p>
                            <div class="product-actions">
                                <a href="changeingredients.php?ingred_id=<?= $ingredient['ingred_id'] ?>"><i class="uil uil-edit"></i></a>
                                <a href="deleteingredients.php?ingred_id=<?= $ingredient['ingred_id'] ?>">
                                <i class="uil uil-trash-alt" style="color: red;"></i>
                            </a>
                            </div>
                        </div>
                    </div>
                    </div>
                <?php } ?>
            </div>
        </div>
    </div>

    <script>
        // Function to toggle select all checkboxes
        function toggleSelectAll() {
            const checkboxes = document.querySelectorAll('.product-checkbox');
            const selectAllBtn = document.getElementById('selectAllBtn');
            const isChecked = document.querySelectorAll('.product-checkbox:checked').length === checkboxes.length;

            checkboxes.forEach((checkbox) => {
                checkbox.checked = !isChecked;
            });

            selectAllBtn.innerText = isChecked ? 'Select All' : 'Deselect All';
        }

        // Handle product update
        function updateIngredient(id) {
            window.location.href = 'update_ingredient.php?id=' + id;
        }

        // Handle product deletion
        function deleteIngredient(id) {
            if (confirm("Are you sure you want to delete this ingredient?")) {
                window.location.href = 'delete_ingredient.php?id=' + id;
            }
        }

        // Handle deleting selected products
        function deleteSelected() {
            const selectedIds = [];
            document.querySelectorAll('.product-checkbox:checked').forEach((checkbox) => {
                selectedIds.push(checkbox.value);
            });

            if (selectedIds.length > 0) {
                if (confirm("Are you sure you want to delete selected ingredients?")) {
                    window.location.href = 'delete_selected_ingredients.php?ids=' + selectedIds.join(',');
                }
            } else {
                alert('Please select at least one ingredient.');
            }
        }
    </script>
</body>
</html>
