<?php
session_start();
include('connect.php');


if (!isset($_SESSION['admin_email'])) {
    header("Location: login.php");
    exit;
}

if (isset($_GET['order_id'])) {
    $order_id = $_GET['order_id'];

  
    $order_query = "SELECT order_status FROM orderlist WHERE order_id = ?";
    $stmt = $conn->prepare($order_query);
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $order = $result->fetch_assoc();

    if ($order) {
       
        if ($order['order_status'] === 'pending') {
         
            $reject_query = "UPDATE orderlist SET order_status = 'rejected', rejected_date = NOW() WHERE order_id = ?";
            $reject_stmt = $conn->prepare($reject_query);
            $reject_stmt->bind_param("i", $order_id);
            if ($reject_stmt->execute()) {
            
                header("Location: dashboardorder.php?status=pending&message=Order rejected successfully.");
                exit;
            } else {
            
                echo "Error rejecting the order: " . $conn->error;
            }
        } else {
         
            header("Location: dashboardorder.php?status=pending&message=Order cannot be rejected.");
            exit;
        }
    } else {
  
        header("Location: dashboardorder.php?status=pending&message=Order not found.");
        exit;
    }
} else {
  
    header("Location: dashboardorder.php?status=pending&message=No order ID provided.");
    exit;
}
?>
