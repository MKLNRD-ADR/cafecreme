<?php
session_start();
include('connect.php');

// Check if the form is submitted
if (isset($_POST['save_image'])) {
    // Ensure the user is logged in
    

    // Get the logged-in user's email from session
    $user_email = $_SESSION['user_email'];

    // Get the uploaded image details
    $image = $_FILES['image'];

    // Check if the image was uploaded successfully
    if ($image['error'] == 0) {
        // Set the upload directory and the file path
        $upload_dir = 'uploads/';
        $file_name = uniqid() . '_' . basename($image['name']);  // Generate a unique file name
        $file_path = $upload_dir . $file_name;

        // Validate the file type (you can add more checks here)
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        if (in_array($image['type'], $allowed_types)) {
            // Move the file to the uploads folder
            if (move_uploaded_file($image['tmp_name'], $file_path)) {
                // Update the image path in the database for the logged-in user
                $update_query = "UPDATE user_account SET image_profile = ? WHERE Email = ?";
                $stmt = $conn->prepare($update_query);
                $stmt->bind_param("ss", $file_path, $user_email);
                $stmt->execute();

                // Close the statement
                $stmt->close();

                // Redirect back to the user dashboard with a success message
                echo "<script>
                        alert('Profile image successfully updated.');
                        window.location.href = 'edituserinfo.php';  // Change this to your user dashboard page
                      </script>";
                exit;
            } else {
                echo "<script>
                        alert('Failed to upload the image.');
                        window.location.href = 'edituserinfo.php';  // Change this to your user dashboard page
                      </script>";
            }
        } else {
            echo "<script>
                    alert('Invalid image type. Only JPG, PNG, and GIF are allowed.');
                    window.location.href = 'edituserinfo.php';  // Change this to your user dashboard page
                  </script>";
        }
    } else {
        echo "<script>
                alert('Error uploading the image. Please try again.');
                window.location.href = 'edituserinfo.php';  // Change this to your user dashboard page
              </script>";
    }
}
?>
