<?php
session_start();
include('connect.php');

$theme_query = "SELECT bg_color1, bg_color2, font_color, logo FROM theme LIMIT 1";
$theme_result = $conn->query($theme_query);
$themeData = $theme_result->fetch_assoc();
$bg_color1 = $themeData['bg_color1'] ?? '#cfc0a8'; 
$bg_color2 = $themeData['bg_color2'] ?? '#e9e2db';
$font_color = $themeData['font_color'] ?? '#391e10'; 
$logo = $themeData['logo'] ?? 'logo/logomike.png';

// Check if the user is logged in as admin
if (!isset($_SESSION['admin_email'])) {
    header("Location: login.php");
    exit;
}

// Fetch the user ID from the query parameter
if (isset($_GET['user_id'])) {
    $user_id = $_GET['user_id'];

    // Fetch the user details from the database using the user_id
    $query = "SELECT Fname, Lname, Address, image_profile FROM user_account WHERE user_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);  // "i" for integer
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
} else {
    // Redirect to user info page if no user_id is provided
    header("Location: dashuserinfo.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User</title>
    <link rel="stylesheet" href="styles.css"> 
    <style>
        :root {
            --font-color-primary: <?= htmlspecialchars($font_color) ?>; 
            --background-color-primary: <?= htmlspecialchars($bg_color1) ?>;
            --background-color-secondary: <?= htmlspecialchars($bg_color2) ?>;
        }
    </style>
</head>
<body>
    <div class="edit-user-container">
        <h2>Edit User Information</h2>
        
        <!-- Display user image -->
        <div class="user-image">
            <img src="<?= htmlspecialchars($user['image_profile']) ?>" alt="User Profile Image" width="150">
        </div>
        
        <form method="POST" action="update_user.php" enctype="multipart/form-data">
            <input type="hidden" name="user_id" value="<?= $user_id ?>">

            <label for="fname">First Name:</label>
            <input type="text" name="fname" value="<?= htmlspecialchars($user['Fname']) ?>" required>

            <label for="lname">Last Name:</label>
            <input type="text" name="lname" value="<?= htmlspecialchars($user['Lname']) ?>" required>

            <label for="address">Address:</label>
            <input type="text" name="address" value="<?= htmlspecialchars($user['Address']) ?>" required>

            <label for="image_profile">Profile Image (optional):</label>
            <input type="file" name="image_profile">

            <button type="submit" name="updateUser">Update User</button>
        </form>
    </div>
</body>
</html>
