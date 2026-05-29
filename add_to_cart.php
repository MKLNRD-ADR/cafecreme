<?php
session_start();
include('connect.php');


if (!isset($_SESSION['user_email'])) {
    header("Location: login.php");
    exit();
}


$product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
$product_name = $_POST['product_name'] ?? '';
$product_price = isset($_POST['product_price']) ? floatval($_POST['product_price']) : 0.0;
$cart_quantity = isset($_POST['cart_quantity']) ? intval($_POST['cart_quantity']) : 1;
$cup_size = $_POST['cup_size'] ?? ''; 
$addons = isset($_POST['addons']) ? (array)$_POST['addons'] : []; 


$user_email = $_SESSION['user_email'];
$stmt = $conn->prepare("SELECT user_id FROM user_account WHERE Email = ?");
$stmt->bind_param("s", $user_email);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    echo "<script>alert('User not found. Please log in again.'); window.location.href = 'login.php';</script>";
    exit();
}

$user_id = intval($user['user_id']);


$addon_prices = 0.0;
$addon_names = [];

if (!empty($addons)) {
    foreach ($addons as $addon_id) {
        $addon_id = intval($addon_id); 
        $stmt = $conn->prepare("SELECT ingred_name, ingred_price FROM ingredients WHERE ingred_id = ?");
        $stmt->bind_param("i", $addon_id);
        $stmt->execute();
        $addon_result = $stmt->get_result();

        if ($addon_data = $addon_result->fetch_assoc()) {
            $addon_prices += floatval($addon_data['ingred_price']);
            $addon_names[] = $addon_data['ingred_name']; 
        }
    }
}


if ($cup_size) {
    $stmt = $conn->prepare("SELECT ingred_name, ingred_price FROM ingredients WHERE ingred_name = ?");
    $stmt->bind_param("s", $cup_size); 
    $stmt->execute();
    $cup_result = $stmt->get_result();
    $cup_data = $cup_result->fetch_assoc();
    $cup_price = isset($cup_data['ingred_price']) ? floatval($cup_data['ingred_price']) : 0.0;
    $cup_name = $cup_data['ingred_name'] ?? ''; 
} else {
    $cup_price = 0.0;
    $cup_name = ''; 
}


$product_price += $addon_prices + $cup_price;


$cart_total = $product_price * $cart_quantity;


$addons_str = implode(', ', $addon_names);


$stmt = $conn->prepare(
    "SELECT cart_id, cart_quantity FROM cart 
    WHERE user_id = ? AND product_id = ? AND cup_size = ? AND addons = ?"
);
$stmt->bind_param("iiss", $user_id, $product_id, $cup_name, $addons_str);
$stmt->execute();
$existing_cart = $stmt->get_result()->fetch_assoc();

if ($existing_cart) {
    $new_quantity = $existing_cart['cart_quantity'] + $cart_quantity;
    $new_total = $new_quantity * $product_price;

    $stmt = $conn->prepare(
        "UPDATE cart SET cart_quantity = ?, cart_total = ? WHERE cart_id = ?"
    );
    $stmt->bind_param("idi", $new_quantity, $new_total, $existing_cart['cart_id']);
    $stmt->execute();

    echo "<script>
            alert('Product quantity updated in cart!');
            window.location.href = 'menu.php';
          </script>";
} else {
    $stmt = $conn->prepare(
        "INSERT INTO cart (user_id, product_id, product_price, cart_quantity, cart_total, cup_size, addons) 
        VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->bind_param("iiidsss", $user_id, $product_id, $product_price, $cart_quantity, $cart_total, $cup_name, $addons_str);
    $stmt->execute();

    echo "<script>
            alert('Product added to cart successfully!');
            window.location.href = 'menu.php';
          </script>";
}

exit();
?>
