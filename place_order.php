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

// Retrieve form data
$address = $_POST['address'] ?? null;
$payment_method = $_POST['payment_method'] ?? null;
$payment_number = $_POST['payment_number'] ?? null;
$selected_cart_ids = explode(',', $_POST['selected_cart_ids'] ?? '');

// Validate input
if (!$address || !$payment_method || empty($selected_cart_ids)) {
    echo "<script>alert('All fields are required!'); window.history.back();</script>";
    exit();
}

// Handle file upload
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

// Ensure valid cart IDs and fetch all necessary details
$placeholders = implode(',', array_fill(0, count($selected_cart_ids), '?'));
$cart_check_query = "
    SELECT cart.cart_id, cart.product_id, cart.cart_quantity, cart.cart_total, 
           cart.cup_size, cart.addons, cart.product_price 
    FROM cart 
    WHERE cart.cart_id IN ($placeholders) AND cart.user_id = ?
";
$stmt = $conn->prepare($cart_check_query);
$params = array_merge($selected_cart_ids, [$user_id]);
$stmt->bind_param(str_repeat('i', count($params)), ...$params);
$stmt->execute();
$valid_cart_ids_result = $stmt->get_result();

$valid_cart_data = [];
while ($row = $valid_cart_ids_result->fetch_assoc()) {
    $valid_cart_data[] = $row;
}

// If no valid cart items, abort
if (empty($valid_cart_data)) {
    echo "<script>alert('No valid cart items found.'); window.history.back();</script>";
    exit();
}

// Insert each cart item as an order
$order_query = "
    INSERT INTO orderlist(
        user_id, product_name, cart_quantity, cart_total, cart_image, 
        cup_size, addons, address, payment_method, payment_number, 
        product_price, total_amount, order_date, order_status, 
        base, flavor, toppings, receipt_path
    ) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), 'pending', ?, ?, ?, ?)
";

$all_orders_successful = true;

if ($stmt = $conn->prepare($order_query)) {
    foreach ($valid_cart_data as $cart_item) {
        // Fetch product image and names based on product_id
        $product_id = $cart_item['product_id'];
        $product_query = "SELECT product_name, img_path, base_id, flavor_id, toppings_id FROM products WHERE product_id = ?";
        $product_stmt = $conn->prepare($product_query);
        $product_stmt->bind_param("i", $product_id);
        $product_stmt->execute();
        $product_result = $product_stmt->get_result();
        $product = $product_result->fetch_assoc();

        // Fetch base, flavor, and toppings names
        $base_name = '';
        $flavor_name = '';
        $toppings_name = '';

        // Fetch base name
        $stmt_base = $conn->prepare("SELECT ingred_name FROM ingredients WHERE ingred_id = ?");
        $stmt_base->bind_param("i", $product['base_id']);
        $stmt_base->execute();
        $base_result = $stmt_base->get_result();
        if ($base_result->num_rows > 0) {
            $base_data = $base_result->fetch_assoc();
            $base_name = $base_data['ingred_name'];
        }

        // Fetch flavor name
        $stmt_flavor = $conn->prepare("SELECT ingred_name FROM ingredients WHERE ingred_id = ?");
        $stmt_flavor->bind_param("i", $product['flavor_id']);
        $stmt_flavor->execute();
        $flavor_result = $stmt_flavor->get_result();
        if ($flavor_result->num_rows > 0) {
            $flavor_data = $flavor_result->fetch_assoc();
            $flavor_name = $flavor_data['ingred_name'];
        }

        // Fetch toppings name
        $stmt_toppings = $conn->prepare("SELECT ingred_name FROM ingredients WHERE ingred_id = ?");
        $stmt_toppings->bind_param("i", $product['toppings_id']);
        $stmt_toppings->execute();
        $toppings_result = $stmt_toppings->get_result();
        if ($toppings_result->num_rows > 0) {
            $toppings_data = $toppings_result->fetch_assoc();
            $toppings_name = $toppings_data['ingred_name'];
        }

        // Prepare the parameters for the bind_param
        $cart_quantity = $cart_item['cart_quantity'];
        $cart_total = $cart_item['cart_total'];
        $product_image = $product['img_path'];
        $cup_size = $cart_item['cup_size'];
        $addons = $cart_item['addons'];
        $final_product_price = $cart_item['product_price']; // Save the final product price here

        // Bind parameters and execute the order insertion
        $stmt->bind_param(
            "issdsssssdssssss",
            $user_id,
            $product['product_name'], 
            $cart_quantity,
            $cart_total,
            $product_image,
            $cup_size,
            $addons,
            $address,
            $payment_method,
            $payment_number,
            $final_product_price, 
            $cart_total,          
            $base_name,           
            $flavor_name,         
            $toppings_name,       
            $receipt_path         
        );

        if (!$stmt->execute()) {
            $all_orders_successful = false;
            echo "<script>alert('Error placing order: " . $stmt->error . "');</script>";
            break;
        }
    }
} else {
    echo "<script>alert('MySQL prepare error: " . $conn->error . "');</script>";
    exit();
}

// Delete cart items that were successfully ordered
if ($all_orders_successful) {
    $cart_cleanup_query = "DELETE FROM cart WHERE cart_id IN ($placeholders) AND user_id = ?";
    $stmt = $conn->prepare($cart_cleanup_query);
    $stmt->bind_param(str_repeat('i', count($params)), ...$params);

    if ($stmt->execute()) {
        echo "<script>alert('Order placed successfully!'); window.location.href = 'cart.php';</script>";
    } else {
        echo "<script>alert('Error deleting cart items: " . $stmt->error . "'); window.history.back();</script>";
    }
}
?>
