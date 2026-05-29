<?php
include('connect.php');

if (isset($_GET['order_date'])) {
    $order_date = $_GET['order_date'];

    // Update all orders with the same order_date to 'approved'
    $query = "UPDATE orderlist SET order_status = 'rejected' WHERE order_date = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $order_date);
    $stmt->execute();
    $stmt->close();

    // Redirect back to the orders page
    header("Location: dashboardorder.php?status=pending");
    exit;
}
