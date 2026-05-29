<?php
session_start();
include('connect.php');

// Ensure the user is an admin
if (!isset($_SESSION['admin_email'])) {
    header("Location: login.php");
    exit;
}

if (isset($_POST['delete_slide_id'])) {
    $delete_slide_id = $_POST['delete_slide_id'];

    // Get the slideshow path from the database
    $get_slide_query = "SELECT slideshow_path FROM slideshow WHERE id = ?";
    $stmt = $conn->prepare($get_slide_query);
    $stmt->bind_param("i", $delete_slide_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $slide = $result->fetch_assoc();
    $stmt->close();

    if ($slide) {
        // Delete the file if it exists
        if (file_exists($slide['slideshow_path'])) {
            if (unlink($slide['slideshow_path'])) {
                // File deleted successfully
                // Delete the record from the database
                $delete_query = "DELETE FROM slideshow WHERE id = ?";
                $stmt = $conn->prepare($delete_query);
                $stmt->bind_param("i", $delete_slide_id);
                if ($stmt->execute()) {
                    $stmt->close();
                    echo "<script>
                        alert('Slideshow image deleted successfully.');
                        window.location.href = 'dashtheme.php';
                    </script>";
                } else {
                    // If database deletion failed
                    echo "<script>
                        alert('Failed to delete the slideshow record from the database.');
                        window.location.href = 'dashtheme.php';
                    </script>";
                }
            } else {
                echo "<script>
                    alert('Failed to delete the slideshow image file.');
                    window.location.href = 'dashtheme.php';
                </script>";
            }
        } else {
            echo "<script>
                alert('Slideshow image file does not exist.');
                window.location.href = 'dashtheme.php';
            </script>";
        }
    } else {
        echo "<script>
            alert('Slideshow image not found.');
            window.location.href = 'dashtheme.php';
        </script>";
    }
}
?>
