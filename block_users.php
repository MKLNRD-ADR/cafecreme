<?php
session_start();
include('connect.php');

if (!isset($_SESSION['admin_email'])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_ids'])) {
    $user_ids = json_decode($_POST['user_ids'], true);
    if (is_array($user_ids) && count($user_ids) > 0) {
        $ids = implode(',', array_map('intval', $user_ids)); 
        $query = "UPDATE user_account 
                  SET statuss = 'Blocked', verify = 'notVerified' 
                  WHERE user_id IN ($ids)";
        
        if ($conn->query($query)) {
            echo "<script>
                    alert('Users blocked and marked as not verified successfully!');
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
