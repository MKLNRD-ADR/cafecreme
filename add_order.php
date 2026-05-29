<?php

session_start();
include('connect.php');


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $product_id = isset($_POST['product_id']) ? (int) $_POST['product_id'] : null;
    $cup_size = isset($_POST['cup_size']) ? $_POST['cup_size'] : null;
    $addons_name = isset($_POST['addons_name']) ? $_POST['addons_name'] : 'none'; 
    $quantity = isset($_POST['quantity']) ? (int) $_POST['quantity'] : 1;
    $total_price = isset($_POST['total_price']) ? (float) $_POST['total_price'] : 0;

    
    if (!$product_id || $quantity < 1 || $total_price <= 0) {
        echo "Invalid order details. Please try again.";
        exit;
    }

    
    $product_query = "SELECT base_id, flavor_id, toppings_id FROM products WHERE product_id = ?";
    $stmt_product = $conn->prepare($product_query);
    $stmt_product->bind_param("i", $product_id);
    $stmt_product->execute();
    $stmt_product->store_result();
    $stmt_product->bind_result($base_id, $flavor_id, $toppings_id);
    $stmt_product->fetch();
    $stmt_product->close();


    $error_messages = [];

   
    $ingredient_query = "SELECT ingred_stock FROM ingredients WHERE ingred_name = ?";
    $stmt_ingredient = $conn->prepare($ingredient_query);
    $stmt_ingredient->bind_param("s", $cup_size);
    $stmt_ingredient->execute();
    $stmt_ingredient->store_result();
    $stmt_ingredient->bind_result($cup_stock);
    $stmt_ingredient->fetch();
    $stmt_ingredient->close();

    if ($cup_stock < $quantity) {
        $error_messages[] = "Not enough stock for the selected cup size ($cup_size). Available stock: $cup_stock.";
    }

   
    if ($addons_name !== 'none') {
        $addon_query = "SELECT ingred_stock FROM ingredients WHERE ingred_name = ?";
        $stmt_addon = $conn->prepare($addon_query);
        $stmt_addon->bind_param("s", $addons_name);
        $stmt_addon->execute();
        $stmt_addon->store_result();
        $stmt_addon->bind_result($addon_stock);
        $stmt_addon->fetch();
        $stmt_addon->close();

        if ($addon_stock < $quantity) {
            $error_messages[] = "Not enough stock for the selected add-on ($addons_name). Available stock: $addon_stock.";
        }
    }

   
    $flavor_query = "SELECT ingred_name, ingred_stock FROM ingredients WHERE ingred_id = ?";
    $stmt_flavor = $conn->prepare($flavor_query);
    $stmt_flavor->bind_param("i", $flavor_id);
    $stmt_flavor->execute();
    $stmt_flavor->store_result();
    $stmt_flavor->bind_result($flavor_name, $flavor_stock);
    $stmt_flavor->fetch();
    $stmt_flavor->close();

    if ($flavor_stock < $quantity) {
        $error_messages[] = "Not enough stock for the selected flavor ($flavor_name). Available stock: $flavor_stock.";
    }

 
    $toppings_query = "SELECT ingred_name, ingred_stock FROM ingredients WHERE ingred_id = ?";
    $stmt_toppings = $conn->prepare($toppings_query);
    $stmt_toppings->bind_param("i", $toppings_id);
    $stmt_toppings->execute();
    $stmt_toppings->store_result();
    $stmt_toppings->bind_result($topping_name, $topping_stock);
    $stmt_toppings->fetch();
    $stmt_toppings->close();

    if ($topping_stock < $quantity) {
        $error_messages[] = "Not enough stock for the selected topping ($topping_name). Available stock: $topping_stock.";
    }

  
    $base_query = "SELECT ingred_name, ingred_stock FROM ingredients WHERE ingred_id = ?";
    $stmt_base = $conn->prepare($base_query);
    $stmt_base->bind_param("i", $base_id);
    $stmt_base->execute();
    $stmt_base->store_result();
    $stmt_base->bind_result($base_name, $base_stock);
    $stmt_base->fetch();
    $stmt_base->close();

    if ($base_stock < $quantity) {
        $error_messages[] = "Not enough stock for the selected base ($base_name). Available stock: $base_stock.";
    }

   
    if (!empty($error_messages)) {
        echo implode("<br>", $error_messages);
        exit;
    }

  
    $query = "INSERT INTO orders_pos (product_id, cup_size, addons, quantity, total_price, status) 
              VALUES (?, ?, ?, ?, ?, 'in_list')";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sssid", $product_id, $cup_size, $addons_name, $quantity, $total_price);

    if ($stmt->execute()) {
      
        $update_cup_query = "UPDATE ingredients SET ingred_stock = ingred_stock - ? WHERE ingred_name = ?";
        $stmt_update_cup = $conn->prepare($update_cup_query);
        $stmt_update_cup->bind_param("is", $quantity, $cup_size);
        $stmt_update_cup->execute();
        $stmt_update_cup->close();

       
        if ($addons_name !== 'none') {
            $update_addon_query = "UPDATE ingredients SET ingred_stock = ingred_stock - ? WHERE ingred_name = ?";
            $stmt_update_addon = $conn->prepare($update_addon_query);
            $stmt_update_addon->bind_param("is", $quantity, $addons_name);
            $stmt_update_addon->execute();
            $stmt_update_addon->close();
        }

    
        $update_flavor_query = "UPDATE ingredients SET ingred_stock = ingred_stock - ? WHERE ingred_name = ?";
        $stmt_update_flavor = $conn->prepare($update_flavor_query);
        $stmt_update_flavor->bind_param("is", $quantity, $flavor_name);
        $stmt_update_flavor->execute();
        $stmt_update_flavor->close();

      
        $update_toppings_query = "UPDATE ingredients SET ingred_stock = ingred_stock - ? WHERE ingred_name = ?";
        $stmt_update_toppings = $conn->prepare($update_toppings_query);
        $stmt_update_toppings->bind_param("is", $quantity, $topping_name);
        $stmt_update_toppings->execute();
        $stmt_update_toppings->close();

     
        $update_base_query = "UPDATE ingredients SET ingred_stock = ingred_stock - ? WHERE ingred_name = ?";
        $stmt_update_base = $conn->prepare($update_base_query);
        $stmt_update_base->bind_param("is", $quantity, $base_name);
        $stmt_update_base->execute();
        $stmt_update_base->close();

        echo "Order added successfully! Stock has been updated.";
    } else {
        echo "Error: " . $stmt->error;
    }

    $stmt->close();
    $conn->close();
} else {
    echo "Invalid request method.";
    exit;
}
?>
