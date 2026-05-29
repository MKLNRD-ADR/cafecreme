<?php
session_start();
include('connect.php');


if (isset($_GET['order_date'])) {
    $order_date = $_GET['order_date'];

 
    $order_query = "SELECT order_id, product_name, base, flavor, toppings, cup_size, addons, cart_quantity
                    FROM orderlist WHERE order_date = ? AND order_status != 'to_receive'";
    $stmt = $conn->prepare($order_query);
    $stmt->bind_param("s", $order_date);
    $stmt->execute();
    $order_result = $stmt->get_result();

  
    while ($order_data = $order_result->fetch_assoc()) {
        $order_id = $order_data['order_id'];
        $out_of_stock = [];

     
        $ingredients = [
            'base' => $order_data['base'],
            'flavor' => $order_data['flavor'],
            'toppings' => $order_data['toppings'],
            'cup_size' => $order_data['cup_size'],
            'addons' => $order_data['addons']
        ];

        
        foreach ($ingredients as $ingredient_type => $ingredient_name) {
            if (!empty($ingredient_name)) {
               
                $check_ingredient_query = "SELECT ingred_name, ingred_stock FROM ingredients WHERE ingred_name = ?";
                $stmt = $conn->prepare($check_ingredient_query);
                $stmt->bind_param("s", $ingredient_name);
                $stmt->execute();
                $ingredient_result = $stmt->get_result();
                $ingredient_data = $ingredient_result->fetch_assoc();
                $stmt->close();

                if ($ingredient_data) {
                 
                    if ($ingredient_data['ingred_stock'] < $order_data['cart_quantity']) {
                        $out_of_stock[] = $ingredient_name;
                    }
                } else {
                    
                    $out_of_stock[] = $ingredient_name;
                }
            }
        }

    
        if (!empty($out_of_stock)) {
            $out_of_stock_list = implode(', ', $out_of_stock);
            echo "<script>alert('Out of stock for: $out_of_stock_list'); window.location.href='dashboardorder.php?status=pending';</script>";
            exit;
        }

       
        foreach ($ingredients as $ingredient_type => $ingredient_name) {
            if (!empty($ingredient_name)) {
                $check_ingredient_query = "SELECT ingred_name, ingred_stock FROM ingredients WHERE ingred_name = ?";
                $stmt = $conn->prepare($check_ingredient_query);
                $stmt->bind_param("s", $ingredient_name);
                $stmt->execute();
                $ingredient_result = $stmt->get_result();
                $ingredient_data = $ingredient_result->fetch_assoc();
                $stmt->close();

                if ($ingredient_data) {
                  
                    $new_stock = $ingredient_data['ingred_stock'] - $order_data['cart_quantity'];
                    $update_stock_query = "UPDATE ingredients SET ingred_stock = ? WHERE ingred_name = ?";
                    $stmt = $conn->prepare($update_stock_query);
                    $stmt->bind_param("is", $new_stock, $ingredient_name);
                    $stmt->execute();
                    $stmt->close();
                }
            }
        }

        
        $product_name = $order_data['product_name'];
        $cart_quantity = $order_data['cart_quantity'];
        $update_sold_query = "UPDATE products SET sold = sold + ? WHERE product_name = ?";
        $stmt = $conn->prepare($update_sold_query);
        $stmt->bind_param("is", $cart_quantity, $product_name);
        $stmt->execute();
        $stmt->close();

  
        $approved_date = date('Y-m-d H:i:s');

   
        $update_order_status_query = "UPDATE orderlist SET order_status = 'to_receive', approve_date = ? WHERE order_id = ?";
        $stmt = $conn->prepare($update_order_status_query);
        $stmt->bind_param("si", $approved_date, $order_id);
        $stmt->execute();
        $stmt->close();
    }


    header("Location: dashboardorder.php?status=pending");
    exit;
} else {
    
    header("Location: dashboardorder.php?status=pending");
    exit;
}
?>
