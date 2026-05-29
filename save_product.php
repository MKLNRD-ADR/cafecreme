<?php
session_start();
include('connect.php');

// Ensure the admin is logged in
if (!isset($_SESSION['admin_email'])) {
    header("Location: login.php");
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_name = $_POST['product_name'];
    $category_id = $_POST['category']; // Use category_id instead of category name
    $base_id = $_POST['base']; // Using base_id
    $flavor_id = $_POST['flavor']; // Using flavor_id
    $toppings_id = $_POST['toppings']; // Using toppings_id
    $price = $_POST['price']; // Remove quantity, only keeping price

    // Handle file upload
    $upload_dir = 'products/';
    $file_name = basename($_FILES['product_image']['name']);
    $target_file = $upload_dir . $file_name;
    $image_file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

    // Validate image
    $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
    if (!in_array($image_file_type, $allowed_types)) {
        die('Invalid file type. Please upload an image (JPG, JPEG, PNG, GIF).');
    }

    // Move the uploaded image to the target directory
    if (move_uploaded_file($_FILES['product_image']['tmp_name'], $target_file)) {
        // Insert product into the database
        $query = "INSERT INTO products (product_name, category_id, base_id, flavor_id, toppings_id, price, img_path) 
                  VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("sssssss", $product_name, $category_id, $base_id, $flavor_id, $toppings_id, $price, $target_file);

        if ($stmt->execute()) {
            echo "<script>alert('Product added successfully!'); window.location.href = 'dashproducts.php';</script>";
        } else {
            echo "<script>alert('Error adding product: " . $conn->error . "'); history.back();</script>";
        }

        $stmt->close();
    } else {
        echo "<script>alert('Error uploading image. Please try again.'); history.back();</script>";
    }
} else {
    echo "<script>alert('Invalid request.'); window.location.href = 'dashproducts.php';</script>";
}
?>
