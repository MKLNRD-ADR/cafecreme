<?php
session_start();
include('connect.php');

function verifyAdminPassword($conn, $admin_email, $input_password) {
    $query = "SELECT Password FROM admin_account WHERE Email = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $admin_email);
    $stmt->execute();
    $result = $stmt->get_result();
    $adminData = $result->fetch_assoc();
    $stmt->close();

    // Check if the password matches
    if ($adminData && password_verify($input_password, $adminData['Password'])) {
        return true;
    }
    return false;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $admin_email = $_SESSION['admin_email'];
    $admin_password = $_POST['admin_password'] ?? '';

    // Verify the admin password
    if (!verifyAdminPassword($conn, $admin_email, $admin_password)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid admin password. Changes were not applied.']);
        exit;
    }

    // Handle adding a slideshow image
    if (isset($_FILES['slideshow_image']) && $_FILES['slideshow_image']['error'] == 0) {
        $slideshow_tmp_name = $_FILES['slideshow_image']['tmp_name'];
        $slideshow_name = $_FILES['slideshow_image']['name'];
        $slideshow_ext = pathinfo($slideshow_name, PATHINFO_EXTENSION);

        $slideshow_new_name = uniqid('slide_') . '.' . $slideshow_ext;
        $slideshow_upload_dir = 'slideshow/';

        if (!is_dir($slideshow_upload_dir)) {
            mkdir($slideshow_upload_dir, 0755, true);
        }

        if (move_uploaded_file($slideshow_tmp_name, $slideshow_upload_dir . $slideshow_new_name)) {
            $slideshow_path = $slideshow_upload_dir . $slideshow_new_name;
            $insert_query = "INSERT INTO slideshow (slideshow_path) VALUES (?)";
            $stmt = $conn->prepare($insert_query);
            $stmt->bind_param("s", $slideshow_path);
            $stmt->execute();
            $stmt->close();

            echo json_encode(['status' => 'success', 'message' => 'Slide added successfully.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to upload image.']);
        }
    }

    // Handle deleting a slideshow image
    if (isset($_POST['delete_slide_id'])) {
        $delete_slide_id = $_POST['delete_slide_id'];

        // Get the file path of the slideshow image to be deleted
        $get_slide_query = "SELECT slideshow_path FROM slideshow WHERE id = ?";
        $stmt = $conn->prepare($get_slide_query);
        $stmt->bind_param("i", $delete_slide_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $slide = $result->fetch_assoc();
        $stmt->close();

        if ($slide) {
            // Check if the file exists and delete it
            $slide_path = $slide['slideshow_path'];
            if (file_exists($slide_path)) {
                unlink($slide_path); // Delete the image file from the server
            }

            // Delete the record from the database
            $delete_query = "DELETE FROM slideshow WHERE id = ?";
            $stmt = $conn->prepare($delete_query);
            $stmt->bind_param("i", $delete_slide_id);
            $stmt->execute();
            $stmt->close();

            echo json_encode(['status' => 'success', 'message' => 'Slide deleted successfully.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Slide not found.']);
        }
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
}
?>
