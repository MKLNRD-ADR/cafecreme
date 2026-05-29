<?php
session_start();
include('connect.php');

// Check if admin is logged in
if (!isset($_SESSION['admin_email'])) {
    header("Location: login.php");
    exit;
}

// Handle deletion of selected products
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_ids'])) {
    $product_ids = $_POST['product_ids'];

    if (!empty($product_ids)) {
        // Prepare placeholders for the SQL query
        $placeholders = implode(',', array_fill(0, count($product_ids), '?'));

        // Prepare delete query
        $delete_query = "DELETE FROM products WHERE product_id IN ($placeholders)";
        $stmt = $conn->prepare($delete_query);

        // Dynamically bind the product IDs as parameters
        $stmt->bind_param(str_repeat('i', count($product_ids)), ...$product_ids);

        if ($stmt->execute()) {
            echo "<script>alert('Selected products have been deleted successfully.'); window.location.href = 'dashproducts.php';</script>";
        } else {
            echo "<script>alert('Failed to delete selected products. Please try again.'); window.location.href = 'dashproducts.php';</script>";
        }
        $stmt->close();
    } else {
        echo "<script>alert('No products selected.'); window.location.href = 'dashproducts.php';</script>";
    }
} else {
    // If no product IDs are provided, redirect back to the product page
    header("Location: dashproducts.php");
    exit;
}
?>
