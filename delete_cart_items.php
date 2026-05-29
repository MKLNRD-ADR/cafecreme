<?php
session_start();
include('connect.php');

// Check if the user is logged in
if (!isset($_SESSION['user_email'])) {
    header("Location: login.php");
    exit();
}

// Fetch user ID from session
$user_email = $_SESSION['user_email'];
$stmt = $conn->prepare("SELECT user_id FROM user_account WHERE Email = ?");
$stmt->bind_param("s", $user_email);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$user_id = $user['user_id'];

// Handle deletion of selected cart items
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_selected'])) {
    // Ensure the cart_ids are passed from the form
    if (isset($_POST['cart_ids']) && !empty($_POST['cart_ids'])) {
        $cart_ids = $_POST['cart_ids'];

        // Prepare the query to delete selected cart items
        $stmt = $conn->prepare("DELETE FROM cart WHERE cart_id IN (?) AND user_id = ?");
        $stmt->bind_param("si", implode(",", $cart_ids), $user_id);

        if ($stmt->execute()) {
            // Redirect back to the cart page after deletion
            header("Location: cart.php");
            exit();
        } else {
            // Handle failure (optional)
            echo "Error deleting cart items.";
        }
    }
}
?>
