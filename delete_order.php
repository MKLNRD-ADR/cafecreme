<?php
include('connect.php');

if (isset($_POST['delete_order'])) {
    $order_id = $_POST['delete_order'];
    
    // Retrieve the deleted order details to revert the stock changes
    $order_query = "SELECT product_id, cup_size, addons, quantity, total_price FROM orders_pos WHERE order_id = ?";
    $stmt_order = $conn->prepare($order_query);
    $stmt_order->bind_param("i", $order_id);
    $stmt_order->execute();
    $stmt_order->store_result();
    $stmt_order->bind_result($product_id, $cup_size, $addons_name, $quantity, $total_price);
    $stmt_order->fetch();
    $stmt_order->close();

    // Retrieve base_id, flavor_id, and toppings_id from the products table
    $product_query = "SELECT base_id, flavor_id, toppings_id FROM products WHERE product_id = ?";
    $stmt_product = $conn->prepare($product_query);
    $stmt_product->bind_param("i", $product_id);
    $stmt_product->execute();
    $stmt_product->store_result();
    $stmt_product->bind_result($base_id, $flavor_id, $toppings_id);
    $stmt_product->fetch();
    $stmt_product->close();

    // Revert the stock in the ingredients table (cup_size)
    $update_cup_query = "UPDATE ingredients SET ingred_stock = ingred_stock + ? WHERE ingred_name = ?";
    $stmt_update_cup = $conn->prepare($update_cup_query);
    $stmt_update_cup->bind_param("is", $quantity, $cup_size);
    $stmt_update_cup->execute();
    $stmt_update_cup->close();

    // Revert the stock in the ingredients table (addons_name) if not 'none'
    if ($addons_name !== 'none') {
        $update_addon_query = "UPDATE ingredients SET ingred_stock = ingred_stock + ? WHERE ingred_name = ?";
        $stmt_update_addon = $conn->prepare($update_addon_query);
        $stmt_update_addon->bind_param("is", $quantity, $addons_name);
        $stmt_update_addon->execute();
        $stmt_update_addon->close();
    }

    // Revert the stock for base ingredient (based on base_id)
    $base_query = "SELECT ingred_name FROM ingredients WHERE ingred_id = ?";
    $stmt_base = $conn->prepare($base_query);
    $stmt_base->bind_param("i", $base_id);
    $stmt_base->execute();
    $stmt_base->store_result();
    $stmt_base->bind_result($base_ingred_name);
    $stmt_base->fetch();
    $stmt_base->close();

    if ($base_ingred_name) {
        $update_base_query = "UPDATE ingredients SET ingred_stock = ingred_stock + ? WHERE ingred_name = ?";
        $stmt_update_base = $conn->prepare($update_base_query);
        $stmt_update_base->bind_param("is", $quantity, $base_ingred_name);
        $stmt_update_base->execute();
        $stmt_update_base->close();
    }

    // Revert the stock for flavor ingredient (based on flavor_id)
    $flavor_query = "SELECT ingred_name FROM ingredients WHERE ingred_id = ?";
    $stmt_flavor = $conn->prepare($flavor_query);
    $stmt_flavor->bind_param("i", $flavor_id);
    $stmt_flavor->execute();
    $stmt_flavor->store_result();
    $stmt_flavor->bind_result($flavor_ingred_name);
    $stmt_flavor->fetch();
    $stmt_flavor->close();

    if ($flavor_ingred_name) {
        $update_flavor_query = "UPDATE ingredients SET ingred_stock = ingred_stock + ? WHERE ingred_name = ?";
        $stmt_update_flavor = $conn->prepare($update_flavor_query);
        $stmt_update_flavor->bind_param("is", $quantity, $flavor_ingred_name);
        $stmt_update_flavor->execute();
        $stmt_update_flavor->close();
    }

    // Revert the stock for toppings ingredient (based on toppings_id)
    $toppings_query = "SELECT ingred_name FROM ingredients WHERE ingred_id = ?";
    $stmt_toppings = $conn->prepare($toppings_query);
    $stmt_toppings->bind_param("i", $toppings_id);
    $stmt_toppings->execute();
    $stmt_toppings->store_result();
    $stmt_toppings->bind_result($toppings_ingred_name);
    $stmt_toppings->fetch();
    $stmt_toppings->close();

    if ($toppings_ingred_name) {
        $update_toppings_query = "UPDATE ingredients SET ingred_stock = ingred_stock + ? WHERE ingred_name = ?";
        $stmt_update_toppings = $conn->prepare($update_toppings_query);
        $stmt_update_toppings->bind_param("is", $quantity, $toppings_ingred_name);
        $stmt_update_toppings->execute();
        $stmt_update_toppings->close();
    }

    // Now, delete the order from the orders_pos table
    $delete_query = "DELETE FROM orders_pos WHERE order_id = ?";
    $stmt = $conn->prepare($delete_query);
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $stmt->close();

    // Now, calculate the updated grand total for orders with status 'in_list'
    $order_query = "
        SELECT * FROM orders_pos 
        JOIN products ON orders_pos.product_id = products.product_id 
        WHERE orders_pos.status = 'in_list'"; // Ensure you filter by status
    $order_result = $conn->query($order_query);

    // Initialize the new grand total
    $grand_total = 0;

    while ($order = $order_result->fetch_assoc()) {
        $grand_total += $order['total_price'];
    }

    // Return the updated grand total as a response
    echo number_format($grand_total, 2); 
}
?>
