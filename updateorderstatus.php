<?php
include('connect.php');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $order_ids = json_decode($_POST['order_ids']);
    $status = $_POST['status'];

    if (!empty($order_ids)) {
        // Update the order status
        $query = "UPDATE orders_pos SET status = ? WHERE order_id IN (" . implode(",", array_fill(0, count($order_ids), "?")) . ")";
        $stmt = $conn->prepare($query);
        $stmt->bind_param(str_repeat('s', count($order_ids) + 1), $status, ...$order_ids);

        if ($stmt->execute()) {
            echo "Order status updated successfully!";
        } else {
            echo "Error updating order status.";
        }
        $stmt->close();

        // If the status is "collected," update the `sold` column in the `products` table
        if ($status === 'collected') {
            foreach ($order_ids as $order_id) {
                // Fetch product_id and quantity for each order in `orders_pos`
                $order_items_query = "
                    SELECT product_id, quantity 
                    FROM orders_pos 
                    WHERE order_id = ?";
                $stmt = $conn->prepare($order_items_query);
                $stmt->bind_param("s", $order_id);
                $stmt->execute();
                $result = $stmt->get_result();

                while ($order = $result->fetch_assoc()) {
                    $product_id = $order['product_id'];
                    $quantity = $order['quantity'];

                    // Update the `sold` column for the product
                    $update_sold_query = "
                        UPDATE products 
                        SET sold = sold + ? 
                        WHERE product_id = ?";
                    $update_stmt = $conn->prepare($update_sold_query);
                    $update_stmt->bind_param("is", $quantity, $product_id);
                    $update_stmt->execute();
                    $update_stmt->close();
                }

                $stmt->close();
            }
        }
    } else {
        echo "No orders selected.";
    }
}
?>
