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

// Fetch categories (using id as the primary key)
$categories_query = "SELECT id, category_name FROM category";
$categories_result = $conn->query($categories_query);

// Handle search and category filter
$search_query = trim($_GET['search'] ?? '');
$selected_category = $_GET['category'] ?? ''; // Default to an empty string if 'category' is not set

$product_query = "SELECT p.*, c.category_name 
                  FROM products p 
                  LEFT JOIN category c ON p.category_id = c.id
                  WHERE p.product_name LIKE ?";
$params = ["%$search_query%"];

if ($selected_category) {
    // Filter by category id
    $product_query .= " AND p.category_id = ?";
    $params[] = $selected_category;
}

$stmt = $conn->prepare($product_query);
$stmt->bind_param(str_repeat('s', count($params)), ...$params);
$stmt->execute();
$product_result = $stmt->get_result();
$stmt->close();

// Fetch base, flavor, and toppings names
$ingredient_query = "SELECT ingred_id, ingred_name FROM ingredients";
$ingredient_result = $conn->query($ingredient_query);
$ingredients = [];
while ($row = $ingredient_result->fetch_assoc()) {
    $ingredients[$row['ingred_id']] = $row['ingred_name'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="dashproducts.css">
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
            <h2>Products</h2>
            <hr>
            <div class="reports">
        <h1>Manage Products</h1>
        <form action="productreports.php">
            <input type="submit" value="generate reports">
        </form>

        </div>
            <div class="starts">
                <form method="get" class="search-bar">
                    <input type="text" name="search" placeholder="Search products..." value="<?= htmlspecialchars($search_query) ?>">
                    <select name="category">
                        <option value="">All Categories</option>
                        <?php while ($category = $categories_result->fetch_assoc()): ?>
                            <option value="<?= htmlspecialchars($category['id']) ?>" <?= $selected_category === $category['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($category['category_name']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                    <button type="submit">Filter</button>
                </form>
                <div class="deletebutton">
                    <button type="button" class="add-btn" onclick="window.location.href='addproduct.php'">Add Product</button>
                    <button type="button" class="cat-btn" onclick="window.location.href='addcategory.php'">Add Category</button>
                    <button type="button" class="delete-btn" id="delete-selected" onclick="confirmDelete()" disabled>Delete Selected</button>
                </div>
            </div>

            <form method="post" action="deleteSelectedProducts.php" id="delete-form">
                <div class="product-actions">
                    <div class="select-all-container">
                        <button type="button" id="select-toggle" onclick="toggleSelectAll()">Select All</button>
                    </div>
                </div>
                <div class="product-grid">
                    <?php while ($product = $product_result->fetch_assoc()): ?>
                        <div class="product-card">
                            <div class="checkbox-container">
                                <input type="checkbox" name="product_ids[]" value="<?= htmlspecialchars($product['product_id']) ?>">
                            </div>
                            <img src="<?= htmlspecialchars($product['img_path']) ?>" alt="Product Image">
                            <div class="product-info">
                                <h3><?= htmlspecialchars($product['product_name']) ?></h3>
                                <p><strong>Category:</strong> <?= htmlspecialchars($product['category_name']) ?></p>
                                <p><strong>Base:</strong> <?= htmlspecialchars($ingredients[$product['base_id']] ?? 'N/A') ?></p>
                                <p><strong>Flavor:</strong> <?= htmlspecialchars($ingredients[$product['flavor_id']] ?? 'N/A') ?></p>
                                <p><strong>Toppings:</strong> <?= htmlspecialchars($ingredients[$product['toppings_id']] ?? 'N/A') ?></p>
                                <p><strong>Price:</strong> ₱<?= htmlspecialchars($product['Price']) ?></p>
                                <div class="product-actions">
                                    <a href="changeproduct.php?id=<?= htmlspecialchars($product['product_id']) ?>">
                                        <i class="uil uil-edit"></i> Edit
                                    </a>
                                    <a href="deleteproduct.php?id=<?= htmlspecialchars($product['product_id']) ?>" onclick="return confirm('Are you sure you want to delete this product?')">
                                        <i class="uil uil-trash-alt" style="color: red;"></i> Delete
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.querySelectorAll('input[name="product_ids[]"]').forEach(checkbox => {
            checkbox.addEventListener('change', toggleDeleteButton);
        });

        function toggleDeleteButton() {
            const selected = document.querySelectorAll('input[name="product_ids[]"]:checked').length;
            document.getElementById('delete-selected').disabled = selected === 0;
        }

        function toggleSelectAll() {
            const isChecked = document.getElementById('select-toggle').innerText === 'Select All';
            const checkboxes = document.querySelectorAll('input[name="product_ids[]"]');
            checkboxes.forEach(checkbox => checkbox.checked = isChecked);
            document.getElementById('select-toggle').innerText = isChecked ? 'Deselect All' : 'Select All';
            toggleDeleteButton();
        }

        function confirmDelete() {
            if (confirm("Are you sure you want to delete the selected products?")) {
                document.getElementById('delete-form').submit();
            }
        }
    </script>
</body>
</html>
