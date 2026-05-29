<?php
session_start();
include('connect.php');

// Ensure the user is logged in as admin
if (!isset($_SESSION['admin_email'])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_ids'])) {
    $user_ids = json_decode($_POST['user_ids'], true);
    if (is_array($user_ids) && count($user_ids) > 0) {
        $ids = implode(',', array_map('intval', $user_ids)); // Sanitize user IDs
        
        // Update both statuss to 'Active' and reset failed_attempts to 0
        $query = "UPDATE user_account SET statuss = 'Active', failed_attempts = 0 WHERE user_id IN ($ids)";
        
        if ($conn->query($query)) {
            echo "<script>
                    alert('Users unblocked successfully and failed attempts reset!');
                    window.location.href = 'dashuserinfo.php';
                  </script>";
            exit;
        } else {
            echo "<script>
                    alert('Error: " . addslashes($conn->error) . "');
                    window.location.href = 'dashuserinfo.php';
                  </script>";
            exit;
        }
    }
}

echo "<script>
        alert('No users selected!');
        window.location.href = 'dashuserinfo.php';
      </script>";
exit;
?>
