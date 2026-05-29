<?php
session_start();
include('connect.php');

if (!isset($_SESSION['admin_email'])) {
    header("Location: login.php");
    exit;
}

// Get the product ID from URL
$product_id = $_GET['id'] ?? '';

if ($product_id) {
    // Prepare SQL to delete product
    $delete_query = "DELETE FROM products WHERE product_id = ?";
    $stmt = $conn->prepare($delete_query);
    $stmt->bind_param('i', $product_id);
    if ($stmt->execute()) {
        $message = "Product deleted successfully";
    } else {
        $message = "Failed to delete product. Please try again.";
    }
    $stmt->close();
} else {
    $message = "Invalid product ID.";
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Product</title>
</head>
<body>

    <!-- Alert Message -->
    <script>
        alert("<?php echo htmlspecialchars($message); ?>");
        window.location.href = "dashproducts.php"; // Redirect back to the products page after alert
    </script>

</body>
</html>
