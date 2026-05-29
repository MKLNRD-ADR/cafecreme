<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

include('connect.php');

if (isset($_POST['order_ids']) && isset($_POST['status'])) {
    $order_ids = json_decode($_POST['order_ids']);
    $status = $_POST['status'];

    // Check if order_ids is an array
    if (!is_array($order_ids)) {
        echo "Error: Invalid order_ids format.";
        exit;
    }

    // Loop through each order ID and update the status
    $update_query = "UPDATE orders_pos SET status = ? WHERE order_id = ?";
    $stmt = $conn->prepare($update_query);
    if (!$stmt) {
        echo "Error: SQL prepare failed.";
        exit;
    }

    foreach ($order_ids as $order_id) {
        $stmt->bind_param("si", $status, $order_id);
        if (!$stmt->execute()) {
            echo "Error: Query failed for order_id " . $order_id;
            exit;
        }
    }

    $stmt->close();
    echo "success";
} else {
    echo "Error: Missing parameters.";
}
?>
