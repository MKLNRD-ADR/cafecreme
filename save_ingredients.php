<?php
session_start();
include('connect.php');

// Check if the form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get the form values
    $product_name = $_POST['product_name'];
    $category_id = $_POST['category']; // Updated to match category_id
    $quantity = $_POST['quantity'];
    $price = $_POST['price'];

    // Handle the image upload
    $image = $_FILES['product_image'];
    $image_name = $image['name'];
    $image_tmp = $image['tmp_name'];
    $image_path = 'products/' . basename($image_name);

    if (move_uploaded_file($image_tmp, $image_path)) {
        // Prepare the query with correct column names
        $query = "INSERT INTO ingredients (ingred_name, category_id, ingred_stock, ingred_price, ingred_image) 
                  VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("siids", $product_name, $category_id, $quantity, $price, $image_path);

        if ($stmt->execute()) {
            // Success alert and redirect
            echo "<script>alert('Ingredient successfully added!'); window.location.href='dashinventory.php';</script>";
        } else {
            // Handle query execution failure
            echo "Error: " . $stmt->error;
        }
        $stmt->close();
    } else {
        // Handle image upload failure
        echo "Error uploading the image.";
    }
}
?>
