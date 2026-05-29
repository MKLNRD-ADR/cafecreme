<?php
session_start();
include('connect.php');

// Check if the user is logged in as admin
if (!isset($_SESSION['admin_email'])) {
    header("Location: login.php");
    exit;
}

// Check if ids were provided in the query string
if (isset($_GET['ids'])) {
    $ingredient_ids = explode(',', $_GET['ids']);

    // Prepare the query to delete the selected ingredients
    $placeholders = implode(',', array_fill(0, count($ingredient_ids), '?'));
    $query = "DELETE FROM ingredients WHERE ingred_id IN ($placeholders)";

    $stmt = $conn->prepare($query);

    // Bind the IDs dynamically
    $stmt->bind_param(str_repeat('i', count($ingredient_ids)), ...$ingredient_ids);

    // Execute the deletion query
    if ($stmt->execute()) {
        // Redirect with success alert
        echo "<script>
                alert('Ingredients deleted successfully!');
                window.location.href = 'dashinventory.php';
              </script>";
    } else {
        // Error handling if the deletion fails
        echo "<script>
                alert('Error deleting ingredients: " . $stmt->error . "');
                window.location.href = 'dashinventory.php';
              </script>";
    }

    $stmt->close();
} else {
    // If no ingredients are selected
    echo "<script>
            alert('No ingredients selected.');
            window.location.href = 'dashinventory.php';
          </script>";
}

$conn->close();
?>
