<?php
session_start();
include('connect.php');

// Check if the admin is logged in
if (!isset($_SESSION['admin_email'])) {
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

// Fetch admin data
$admin_email = $_SESSION['admin_email'];
$query = "SELECT * FROM admin_account WHERE Email = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $admin_email);
$stmt->execute();
$result = $stmt->get_result();
$adminData = $result->fetch_assoc();
$stmt->close();

// Fetch categories for combobox
$category_query = "SELECT id, category_name FROM category";
$category_result = $conn->query($category_query);
$categories = $category_result->fetch_all(MYSQLI_ASSOC);

// Fetch the product data for updating
$product_id = $_GET['id'] ?? '';
$product_query = "SELECT * FROM products WHERE product_id = ?";
$stmt = $conn->prepare($product_query);
$stmt->bind_param("s", $product_id);
$stmt->execute();
$product_result = $stmt->get_result();
$product = $product_result->fetch_assoc();
$stmt->close();

// Fetch base, flavor, and toppings
$base_query = "SELECT ingred_id, ingred_name FROM ingredients 
               JOIN ingred_category ON ingredients.category_id = ingred_category.id
               WHERE ingred_category.category IN ('base', 'base2')";
$base_result = $conn->query($base_query);
$all_bases = $base_result->fetch_all(MYSQLI_ASSOC);

$flavor_query = "SELECT ingred_id, ingred_name FROM ingredients 
                 JOIN ingred_category ON ingredients.category_id = ingred_category.id
                 WHERE ingred_category.category IN ('flavor', 'flavor2')";
$flavor_result = $conn->query($flavor_query);
$all_flavors = $flavor_result->fetch_all(MYSQLI_ASSOC);

$toppings_query = "SELECT ingred_id, ingred_name FROM ingredients 
                   JOIN ingred_category ON ingredients.category_id = ingred_category.id
                   WHERE ingred_category.category = 'toppings'";
$toppings_result = $conn->query($toppings_query);
$toppings = $toppings_result->fetch_all(MYSQLI_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="addproduct.css">
    <style>
        :root {
            --font-color-primary: <?= htmlspecialchars($font_color) ?>; 
            --background-color-primary: <?= htmlspecialchars($bg_color1) ?>;
            --background-color-secondary: <?= htmlspecialchars($bg_color2) ?>;
        }
    </style>
    <link rel="stylesheet" href="https://unicons.iconscout.com/release/v4.0.0/css/line.css">
    <title>Update Product</title>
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
            <h1 style="margin-bottom: 130px;">Update Product</h1>
            <form method="post" enctype="multipart/form-data" class="product-form" action="update_product.php">
                <input type="hidden" name="product_id" value="<?= htmlspecialchars($product['product_id']) ?>">
                <div class="product-container">
                    <div class="product-image-container">
                        <div class="image-preview-container">
                            <img id="image_preview" src="<?= htmlspecialchars($product['img_path']) ?>" alt="Image Preview" class="image-preview">
                        </div>
                        <label for="product_image" class="upload-button">Upload</label>
                        <input type="file" name="product_image" id="product_image" accept="image/*" onchange="previewImage(event)" hidden>
                        <input type="hidden" name="existing_image_path" value="<?= htmlspecialchars($product['img_path']) ?>">
                    </div>
                    <div class="product-details">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="product_name">Product Name:</label>
                                <input type="text" name="product_name" id="product_name" value="<?= htmlspecialchars($product['product_name']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="category">Category:</label>
                                <select name="category" id="category" required>
                                    <option value="" disabled>Select a category</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?= htmlspecialchars($category['id']) ?>" <?= $category['id'] == $product['category_id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($category['category_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="base">Base:</label>
                                <select name="base" id="base" required>
                                    <option value="" disabled selected>Select a base</option>
                                    <?php foreach ($all_bases as $base): ?>
                                        <option value="<?= htmlspecialchars($base['ingred_id']) ?>" <?= $base['ingred_id'] == $product['base_id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($base['ingred_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="flavor">Flavor:</label>
                                <select name="flavor" id="flavor" required>
                                    <option value="" disabled selected>Select a flavor</option>
                                    <?php foreach ($all_flavors as $flavor): ?>
                                        <option value="<?= htmlspecialchars($flavor['ingred_id']) ?>" <?= $flavor['ingred_id'] == $product['flavor_id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($flavor['ingred_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="toppings">Toppings:</label>
                                <select name="toppings" id="toppings" required>
                                    <option value="" disabled selected>Select a topping</option>
                                    <?php foreach ($toppings as $topping): ?>
                                        <option value="<?= htmlspecialchars($topping['ingred_id']) ?>" <?= $topping['ingred_id'] == $product['toppings_id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($topping['ingred_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="price">Price:</label>
                                <input type="text" name="price" id="price" value="<?= htmlspecialchars($product['Price']) ?>" required>
                            </div>
                        </div>
                        <div class="button-group">
                            <button type="submit" name="update_product">Update Product</button>
                        </div>
                    </div>
                </div>
            </form>
            <div class="back-button-container">
                <a href="dashproducts.php"><button>Back</button></a>
            </div>  
        </div>
    </div>

    <script>
        function previewImage(event) {
            const reader = new FileReader();
            reader.onload = function () {
                const preview = document.getElementById('image_preview');
                preview.src = reader.result;
            };
            reader.readAsDataURL(event.target.files[0]);
        }
    </script>
</body>
</html>
