<?php
session_start();
include('connect.php'); // Include your database connection

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_id = $_POST['order_id'];

    if (!empty($order_id)) {
        // Update the order status and set the received_date to the current date
        $query = "UPDATE orderlist SET order_status = 'received', received_date = NOW() WHERE order_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $order_id);

        if ($stmt->execute()) {
            header("Location: order.php?status=received");
            exit;
        } else {
            echo "Failed to update order status.";
        }

        $stmt->close();
    } else {
        echo "Invalid order ID.";
    }
} else {
    echo "Invalid request method.";
}
$conn->close();
?>
