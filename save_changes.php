<?php
session_start();
include('connect.php');

// Ensure the user is logged in as admin
if (!isset($_SESSION['admin_email'])) {
    header("Location: login.php");
    exit;
}

// Fetch admin email from session
$admin_email = $_SESSION['admin_email'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $address = trim($_POST['address']);
    $address2 = trim($_POST['address2']);
    $contact_no = trim($_POST['contact_no']);
    $image_path = $_POST['existing_image']; // Use the existing image by default

    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $image = $_FILES['image'];
        $upload_dir = 'uploads/';
        $file_name = uniqid() . '_' . basename($image['name']);
        $file_path = $upload_dir . $file_name;

        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        if (in_array($image['type'], $allowed_types)) {
            if (move_uploaded_file($image['tmp_name'], $file_path)) {
                $image_path = $file_path; // Update to the new image path
            } else {
                echo "<script>
                        alert('Failed to upload the image.');
                        window.location.href = 'dashboardprofile.php';
                      </script>";
                exit;
            }
        } else {
            echo "<script>
                    alert('Invalid image type. Only JPG, PNG, and GIF are allowed.');
                    window.location.href = 'dashboardprofile.php';
                  </script>";
            exit;
        }
    }

    $update_query = "UPDATE admin_account SET Fname = ?, Lname = ?, Address = ?, Address2 = ?, ContactNo = ?, image_profile = ? WHERE Email = ?";
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param("sssssss", $first_name, $last_name, $address, $address2, $contact_no, $image_path, $admin_email);

    if ($stmt->execute()) {
        echo "<script>
                alert('Profile updated successfully!');
                window.location.href = 'dashboardprofile.php';
              </script>";
    } else {
        echo "<script>
                alert('Failed to update profile.');
                window.location.href = 'dashboardprofile.php';
              </script>";
    }

    $stmt->close();
}
?>
