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


if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit;
}

if (!isset($_SESSION['admin_email'])) {
    header("Location: login.php");
    exit;
}

$admin_email = $_SESSION['admin_email'];
$query = "SELECT * FROM admin_account WHERE Email = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $admin_email);
$stmt->execute();
$result = $stmt->get_result();
$adminData = $result->fetch_assoc();
$stmt->close();

$theme_query = "SELECT bg_color1, bg_color2, font_color, logo FROM theme LIMIT 1";
$theme_result = $conn->query($theme_query);
$themeData = $theme_result->fetch_assoc();
$bg_color1 = $themeData['bg_color1'] ?? '#cfc0a8';
$bg_color2 = $themeData['bg_color2'] ?? '#e9e2db';
$font_color = $themeData['font_color'] ?? '#391e10';
$logo = $themeData['logo'] ?? '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $admin_password = $_POST['admin_password'] ?? '';

    if (!verifyAdminPassword($conn, $admin_email, $admin_password)) {
        $error_message = "Invalid admin password. Changes were not applied.";
        echo "<script type='text/javascript'>alert('Invalid admin password. Changes were not applied.');</script>";
    }
     else {
        if (isset($_POST['save_theme'])) {
            $bg_color1 = $_POST['bg_color1'];
            $bg_color2 = $_POST['bg_color2'];
            $font_color = $_POST['font_color'];

            $theme_query = "UPDATE theme SET bg_color1 = ?, bg_color2 = ?, font_color = ?";
            $stmt = $conn->prepare($theme_query);
            $stmt->bind_param("sss", $bg_color1, $bg_color2, $font_color);
            $stmt->execute();
            $stmt->close();

            header("Location: dashtheme.php");
            exit;
        }

        if (isset($_POST['reset_theme'])) {
            $bg_color1 = '#cfc0a8';
            $bg_color2 = '#e9e2db';
            $font_color = '#391e10';

            $reset_query = "UPDATE theme SET bg_color1 = ?, bg_color2 = ?, font_color = ?";
            $stmt = $conn->prepare($reset_query);
            $stmt->bind_param("sss", $bg_color1, $bg_color2, $font_color);
            $stmt->execute();
            $stmt->close();

            header("Location: dashtheme.php");
            exit;
        }

        if (isset($_POST['save_logo'])) {
            if (isset($_FILES['logo_image']) && $_FILES['logo_image']['error'] == 0) {
                $logo_tmp_name = $_FILES['logo_image']['tmp_name'];
                $logo_name = $_FILES['logo_image']['name'];
                $logo_ext = pathinfo($logo_name, PATHINFO_EXTENSION);

                $logo_new_name = uniqid('logo_') . '.' . $logo_ext;
                $logo_upload_dir = 'logo/';

                if (!is_dir($logo_upload_dir)) {
                    mkdir($logo_upload_dir, 0755, true);
                }

                if (move_uploaded_file($logo_tmp_name, $logo_upload_dir . $logo_new_name)) {
                    $logo = $logo_upload_dir . $logo_new_name;

                    $update_logo_query = "UPDATE theme SET logo = ?";
                    $stmt = $conn->prepare($update_logo_query);
                    $stmt->bind_param("s", $logo);
                    $stmt->execute();
                    $stmt->close();

                    header("Location: dashtheme.php");
                    exit;
                } else {
                    $error_message = "Failed to upload logo.";
                }
            } else {
                $error_message = "No logo image uploaded.";
            }
        }

        if (isset($_POST['add_slide'])) {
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

                    header("Location: dashtheme.php");
                    exit;
                } else {
                    $error_message = "Failed to upload image.";
                }
            } else {
                $error_message = "No image uploaded.";
            }
        }

        if (isset($_POST['delete_slide'])) {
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
        
                header("Location: dashtheme.php");
                exit;
            } else {
                $error_message = "Slide not found.";
            }
        }
        

    }
}

$slideshow_query = "SELECT * FROM slideshow";
$slideshow_result = $conn->query($slideshow_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="dashtheme.css">

    <style>
        :root {
        --font-color-primary: <?= htmlspecialchars($font_color) ?>; 
        --background-color-primary: <?= htmlspecialchars($bg_color1) ?>;
        --background-color-secondary: <?= htmlspecialchars($bg_color2) ?>; 
        }
    </style>
    <link rel="stylesheet" href="https://unicons.iconscout.com/release/v4.0.0/css/line.css">
    <title>Admin Dashboard</title>

    <script>
        function promptAdminPassword(form) {
        const password = prompt("Please enter your admin password to apply changes:");
        if (password) {
            form.admin_password.value = password;
            return true;
        }
        return false;
}

    </script>
</head>
<body>
    <nav>
        <div class="logo-name">
            <div class="logo-image">
                <img src="<?= htmlspecialchars($logo) ?>" alt="Logo" width="150">
            </div>
            <span class="logo_name">Dashboard</span>
        </div>

        <div class="profile">
            <div class="profile-image">
                <img src="<?= htmlspecialchars($adminData['image_profile']) ?>" alt="Profile Picture" width="150">
            </div>
            <span class="profile-name"><?= htmlspecialchars($adminData['Fname']) . ' ' . htmlspecialchars($adminData['Lname']) ?></span>
            <div style="padding-top: 10px;"><strong>Admin</strong></div>
        </div>

        <div class="menu-items">
        <ul class="nav-links">
            <li><a href="dashboard.php"><i class="uil uil-estate"></i><span>Dashboard</span></a></li>
            <li><a href="dashboardprofile.php"><i class="uil uil-user"></i><span>Profile</span></a></li>
            <li><a href="dashuserinfo.php"><i class="uil uil-user-circle"></i><span>User Information</span></a></li>
            <li><a href="dashtheme.php"><i class="uil uil-palette"></i><span>Theme</span></a></li>
            <li><a href="dashproducts.php"><i class="uil uil-box"></i><span>Products</span></a></li>
            <li><a href="dashpos.php"><i class="uil uil-store"></i><span>Point of Sales</span></a></li>
            <li><a href="dashqueue.php"><i class="uil uil-clock"></i><span>Queue</span></a></li>
            <li><a href="dashinventory.php"><i class="uil uil-clipboard-notes"></i><span>Inventory</span></a></li>
            <li><a href="dashpayhistory.php"><i class="uil uil-receipt"></i><span>Payment History</span></a></li>
            <li><a href="dashboardorder.php"><i class="uil uil-chart"></i><span>Manage Order</span></a></li>
        </ul>
        <ul class="logout-mode">
            <li><a href="?action=logout"><i class="uil uil-signout"></i><span>Logout</span></a></li>
        </ul>
        </div>
    </nav>
    <div class="dashboard">
        <div class="profile-info-container">
            <h2>Theme</h2>
            <hr>
            <h1 style="padding-bottom: 20px;">Webpage color</h1>
            <form method="POST" onsubmit="return promptAdminPassword(this);" enctype="multipart/form-data">
                    <input type="hidden" name="admin_password">
                <label for="bg_color1">Primary Background COlor:</label>
                <input type="color" id="bg_color1" name="bg_color1" value="<?= htmlspecialchars($bg_color1) ?>">
                <br><br>
                <label for="bg_color2">Secondary Background Color:</label>
                <input type="color" id="bg_color2" name="bg_color2" value="<?= htmlspecialchars($bg_color2) ?>">
                <br><br>
                <label for="font_color">Primary Font Color:</label>
                <input type="color" id="font_color" name="font_color" value="<?= htmlspecialchars($font_color) ?>">
                <br><br>
                <button type="submit" name="save_theme">Save</button>
                <button type="submit" name="reset_theme">Reset</button>
            </form>
            
            <hr style="margin-top: 40px;">
            <h1 style="margin-bottom: 20px;">Logo</h1>
            <?php if (!empty($logo)): ?>
                <h3>Current Logo</h3>
                <img src="<?= htmlspecialchars($logo) ?>" alt="Logo" width="150">
            <?php else: ?>
                <p>No logo uploaded.</p>
            <?php endif; ?>
            <form method="POST" onsubmit="return promptAdminPassword(this);" enctype="multipart/form-data">
                    <input type="hidden" name="admin_password">
                <label for="logo_image">Change logo:</label>
                <input type="file" id="logo_image" name="logo_image">
                <br><br>
                <button type="submit" name="save_logo" style="margin-bottom: 20px;">Save Logo</button>
            </form>
            <hr style="margin-top: 40px;">
            <h1>Slideshow</h1>
            <form id="addSlideForm" method="POST" enctype="multipart/form-data">
    <input type="hidden" name="admin_password">
    <label for="slideshow_image">Add new image:</label>
    <input type="file" id="slideshow_image" name="slideshow_image" accept="image/*">
    <br><br>
    <button type="button" onclick="addSlide()">Add Slide</button>
</form>

<h2>Uploaded Slideshow Images</h2>
<table>
    <tr>
        <th>Image</th>
        <th>Action</th>
    </tr>
    <?php while ($row = $slideshow_result->fetch_assoc()): ?>
    <tr>
        <td><img src="<?= htmlspecialchars($row['slideshow_path']) ?>" alt="Slide Image" width="150"></td>
        <td>
            <button type="button" onclick="deleteSlide(<?= htmlspecialchars($row['id']) ?>)" style="border:none; background:none;">
                <i class="uil uil-trash-alt" style="color:red; font-size:20px; cursor:pointer;"></i> Delete
            </button>
        </td>
    </tr>
    <?php endwhile; ?>
</table>
        </div>
    </div>
        
    <script>
function addSlide() {
    const form = document.getElementById('addSlideForm');
    const formData = new FormData(form);

    formData.append('admin_password', prompt("Please enter your admin password:"));

    fetch('slideshow.php', {
        method: 'POST',
        body: formData,
    })
    .then(response => response.json())
    .then(data => {
        alert(data.message);
        if (data.status === 'success') {
            location.reload(); // Reload the page to show the updated list
        }
    })
    .catch(error => console.error('Error:', error));
}

function deleteSlide(slideId) {
    const formData = new FormData();
    formData.append('delete_slide_id', slideId);
    formData.append('admin_password', prompt("Please enter your admin password:"));

    fetch('slideshow.php', {
        method: 'POST',
        body: formData,
    })
    .then(response => response.json())
    .then(data => {
        alert(data.message);
        if (data.status === 'success') {
            location.reload(); // Reload the page to reflect the deleted slide
        }
    })
    .catch(error => console.error('Error:', error));
}
</script>

</body>
</html>
