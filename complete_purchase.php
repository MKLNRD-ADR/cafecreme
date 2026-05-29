<?php
session_start();
include('connect.php');

// Check if the user is logged in
if (!isset($_SESSION['user_email'])) {
    header("Location: login.php");
    exit();
}

// Fetch user ID from session
$user_email = $_SESSION['user_email'];
$stmt = $conn->prepare("SELECT user_id FROM user_account WHERE Email = ?");
$stmt->bind_param("s", $user_email);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$user_id = $user['user_id'];

// Retrieve POST data from the form
$base = $_POST['base'] ?? null;
$flavor = $_POST['flavor'] ?? null;
$toppings = $_POST['toppings'] ?? null;
$addons = $_POST['addons'] ?? null;
$cup_size = $_POST['cup_size'] ?? 'Small';
$quantity = $_POST['quantity'] ?? 1;
$total_price = $_POST['total_price'] ?? 0;
$address = $_POST['address'] ?? '';
$payment_method = $_POST['payment_method'] ?? 'Cash on Delivery';
$payment_number = $_POST['payment_number'] ?? '';

// Ensure that total_price is greater than 0 before calculating product_price
if ($total_price > 0 && $quantity > 0) {
    $product_price = $total_price / $quantity; // Calculate product price
} else {
    // If no valid total_price, set product_price to a default value
    $product_price = 100; // You can set your desired default price here
}

// Generate the product name
$product_name = $base . ' ' . $flavor . ' with ' . $toppings . ' and ' . $addons;

// Get current date for order_date
$order_date = date('Y-m-d H:i:s');

// Define default image path for the cart image
$cart_image = 'images/customized.png';

// Handle file upload for receipt (optional)
$receipt_path = null; // Default to null if no file uploaded
if (isset($_FILES['gcash_receipt']) && $_FILES['gcash_receipt']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = 'uploads/receipts/'; // Directory to save uploaded receipts
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true); // Create the directory if it doesn't exist
    }

    // Generate a unique name for the file to avoid conflicts
    $file_name = basename($_FILES['gcash_receipt']['name']);
    $file_extension = pathinfo($file_name, PATHINFO_EXTENSION);
    $unique_file_name = uniqid('receipt_', true) . '.' . $file_extension;

    // Move the uploaded file to the upload directory
    $upload_path = $upload_dir . $unique_file_name;
    if (move_uploaded_file($_FILES['gcash_receipt']['tmp_name'], $upload_path)) {
        $receipt_path = $upload_path; // Save the path to store in the database
    } else {
        echo "<script>alert('Error uploading receipt.'); window.history.back();</script>";
        exit();
    }
}

// Prepare the SQL statement to insert the order into the database
$stmt = $conn->prepare("
    INSERT INTO orderlist 
    (user_id, product_name, base, flavor, toppings, product_price, cart_quantity, cart_total, cart_image, cup_size, addons, address, payment_method, payment_number, total_amount, order_date, order_status, receipt_path)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)
");

$stmt->bind_param(
    "issssdiissssssdss", 
    $user_id, 
    $product_name, 
    $base, 
    $flavor, 
    $toppings, 
    $product_price, 
    $quantity, 
    $total_price, 
    $cart_image, 
    $cup_size, 
    $addons, 
    $address, 
    $payment_method, 
    $payment_number, 
    $total_price, 
    $order_date, 
    $receipt_path
);

// Execute the query
if ($stmt->execute()) {
    echo "<script>alert('Order placed successfully!'); window.location.href='menu.php';</script>";
} else {
    echo "<script>alert('Failed to place the order. Please try again.'); window.location.href='checkoutcustomize.php';</script>";
}

$stmt->close();
$conn->close();
?>
