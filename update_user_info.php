<?php
session_start();
include('connect.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['user_email'])) {
        echo "<script>alert('Please log in to continue.'); window.location.href = 'login.php';</script>";
        exit;
    }

    $email = $_SESSION['user_email'];
    $targetDir = "uploads/";
    $profileImage = $_FILES['header_profile_image'];
    $fname = $_POST['firstname'] ?? '';
    $lname = $_POST['lastname'] ?? '';
    $address = $_POST['address'] ?? '';
    $address2 = $_POST['address2'] ?? '';
    $contactNo = $_POST['contactno'] ?? '';

    if (!file_exists($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    $updateProfileImage = false;
    $uploadedFilePath = '';

    if (!empty($profileImage['name'])) {
        $fileName = basename($profileImage['name']);
        $uploadedFilePath = $targetDir . $fileName;
        $fileType = strtolower(pathinfo($uploadedFilePath, PATHINFO_EXTENSION));

        $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];

        if (in_array($fileType, $allowedTypes)) {
            if (move_uploaded_file($profileImage['tmp_name'], $uploadedFilePath)) {
                $updateProfileImage = true;
            } else {
                echo "<script>alert('Error uploading the image. Please try again.'); window.location.href = 'accountinfo.php';</script>";
                exit;
            }
        } else {
            echo "<script>alert('Invalid file type. Only JPG, JPEG, PNG, and GIF are allowed.'); window.location.href = 'accountinfo.php';</script>";
            exit;
        }
    }

    $query = "UPDATE user_account SET Fname = ?, Lname = ?, Address = ?, Address2 = ?, ContactNo = ?";
    $params = [$fname, $lname, $address, $address2, $contactNo];

    if ($updateProfileImage) {
        $query .= ", image_profile = ?";
        $params[] = $uploadedFilePath;
    }

    $query .= " WHERE Email = ?";
    $params[] = $email;

    $stmt = $conn->prepare($query);
    $types = str_repeat('s', count($params));
    $stmt->bind_param($types, ...$params);

    if ($stmt->execute()) {
        echo "<script>alert('Profile updated successfully!'); window.location.href = 'accountinfo.php';</script>";
    } else {
        echo "<script>alert('Failed to update profile. Please try again.'); window.location.href = 'accountinfo.php';</script>";
    }

    $stmt->close();
    $conn->close();
    exit;
} else {
    echo "<script>alert('Invalid request method.'); window.location.href = 'accountinfo.php';</script>";
    exit;
}
?>
