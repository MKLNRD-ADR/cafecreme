<?php
session_start();
include('connect.php');

if (!isset($_SESSION['user_email'])) {
    header("Location: login.php");
    exit();
}

try {
    // Fetch user ID from session
    $user_email = $_SESSION['user_email'];
    $stmt = $conn->prepare("SELECT user_id FROM user_account WHERE Email = ?");
    $stmt->bind_param("s", $user_email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        throw new Exception('User not found. Please log in again.');
    }

    $user = $result->fetch_assoc();
    $user_id = $user['user_id'];

    // Retrieve and validate form data
    $address = $_POST['address'] ?? '';
    $payment_method = $_POST['payment_method'] ?? '';
    $payment_number = $_POST['payment_number'] ?? '';
    $product_id = intval($_POST['product_id'] ?? 0);
    $cart_quantity = intval($_POST['cart_quantity'] ?? 1);
    $cup_size = $_POST['cup_size'] ?? '';
    $addons = $_POST['addons'] ?? '';

    if (empty($address) || empty($payment_method) || empty($product_id) || $cart_quantity < 1) {
        throw new Exception('All required fields must be filled!');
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
            throw new Exception('Error uploading receipt.');
        }
    }

    // Retrieve product details (including product_name, base_id, flavor_id, toppings_id)
    $stmt = $conn->prepare("SELECT product_name, Price, img_path, base_id, flavor_id, toppings_id FROM products WHERE product_id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $product_result = $stmt->get_result();

    if ($product_result->num_rows === 0) {
        throw new Exception('Product not found!');
    }

    $product = $product_result->fetch_assoc();
    $product_name = $product['product_name'];
    $base_product_price = floatval($product['Price']);
    $product_image = $product['img_path'];

    // Retrieve base, flavor, and toppings names
    $base_name = '';
    $flavor_name = '';
    $toppings_name = '';

    $stmt = $conn->prepare("SELECT ingred_name FROM ingredients WHERE ingred_id = ?");
    $stmt->bind_param("i", $product['base_id']);
    $stmt->execute();
    $base_result = $stmt->get_result();
    if ($base_result->num_rows > 0) {
        $base_name = $base_result->fetch_assoc()['ingred_name'];
    }

    $stmt->bind_param("i", $product['flavor_id']);
    $stmt->execute();
    $flavor_result = $stmt->get_result();
    if ($flavor_result->num_rows > 0) {
        $flavor_name = $flavor_result->fetch_assoc()['ingred_name'];
    }

    $stmt->bind_param("i", $product['toppings_id']);
    $stmt->execute();
    $toppings_result = $stmt->get_result();
    if ($toppings_result->num_rows > 0) {
        $toppings_name = $toppings_result->fetch_assoc()['ingred_name'];
    }

    // Calculate add-ons total price
    $addon_total_price = 0.0;
    $addon_names = [];
    $addons_array = $addons ? explode(',', $addons) : [];

    if (!empty($addons_array)) {
        $addon_placeholders = implode(',', array_fill(0, count($addons_array), '?'));
        $addon_query = "SELECT ingred_name, ingred_price FROM ingredients WHERE ingred_id IN ($addon_placeholders)";
        $stmt = $conn->prepare($addon_query);
        $stmt->bind_param(str_repeat('i', count($addons_array)), ...$addons_array);
        $stmt->execute();
        $addon_result = $stmt->get_result();

        while ($addon = $addon_result->fetch_assoc()) {
            $addon_total_price += floatval($addon['ingred_price']);
            $addon_names[] = $addon['ingred_name'];
        }
    }

    $addons_str = implode(', ', $addon_names);

    // Retrieve cup size price
    $cup_size_price = 0.0;
    if (!empty($cup_size)) {
        $stmt = $conn->prepare("SELECT ingred_price FROM ingredients WHERE ingred_name = ?");
        $stmt->bind_param("s", $cup_size);
        $stmt->execute();
        $cup_result = $stmt->get_result();
        if ($cup_result->num_rows > 0) {
            $cup_size_price = floatval($cup_result->fetch_assoc()['ingred_price']);
        }
    }

    // Calculate final product price and total price
    $final_product_price = $base_product_price + $addon_total_price + $cup_size_price;
    $cart_total = $final_product_price * $cart_quantity;

    // Insert order into the database
    $order_query = "
        INSERT INTO orderlist(
            user_id, product_name, cart_quantity, cart_total, cart_image, cup_size, addons, 
            address, payment_method, payment_number, product_price, total_amount, order_date, order_status, 
            base, flavor, toppings, receipt_path
        ) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), 'pending', ?, ?, ?, ?)
    ";
    $stmt = $conn->prepare($order_query);
    $stmt->bind_param(
        "issdsssssdssssss",
        $user_id,
        $product_name,
        $cart_quantity,
        $cart_total,
        $product_image,
        $cup_size,
        $addons_str,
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

    if ($stmt->execute()) {
        echo "<script>alert('Order placed successfully!'); window.location.href = 'menu.php';</script>";
    } else {
        throw new Exception('Error placing the order.');
    }
} catch (Exception $e) {
    error_log($e->getMessage());
    echo "<script>alert('{$e->getMessage()}'); window.history.back();</script>";
}
?>
