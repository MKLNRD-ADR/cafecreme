<?php
session_start();
include('connect.php');

$error_message = '';

$theme_query = "SELECT bg_color1, bg_color2, font_color, logo FROM theme LIMIT 1";
$theme_result = $conn->query($theme_query);
$themeData = $theme_result->fetch_assoc();
$bg_color1 = $themeData['bg_color1'] ?? '#cfc0a8'; 
$bg_color2 = $themeData['bg_color2'] ?? '#e9e2db';
$font_color = $themeData['font_color'] ?? '#391e10'; 
$logo = $themeData['logo'] ?? 'logo/logomike.png';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $fname = $_POST['firstname'];
    $lname = $_POST['lastname'];
    $address = $_POST['address'];
    $contact = $_POST['contact'];  // Contact Number field
    $email = $_POST['email'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if ($password !== $confirm_password) {
        $error_message = "Passwords do not match!";
    } else {
        // Check if email already exists
        $stmt = $conn->prepare("SELECT * FROM user_account WHERE Email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $error_message = "This email is already registered.";
        } else {
            // Insert user data into the database
            $stmt = $conn->prepare("INSERT INTO user_account (Fname, Lname, Address, ContactNo, Email, Password) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssss", $fname, $lname, $address, $contact, $email, password_hash($password, PASSWORD_DEFAULT));

            if ($stmt->execute()) {
                // Successful registration, login the user automatically
                $_SESSION['user_email'] = $email;  // Set session for email
                $_SESSION['user_name'] = $fname . ' ' . $lname;  // Optionally, store the user's full name
                
                // Display a success alert using JavaScript
                echo "<script>
                        alert('Successfully registered!');
                        window.location.href = 'login.php';
                      </script>";
                exit;
            } else {
                $error_message = "Error saving user data.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/boxicons@2.0.5/css/boxicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="register.css">
    <title>Responsive Form</title>
    <style>
        .errortext {
            color: red;
            padding-bottom: 20px;
        }
        :root {
            --font-color-primary: <?= htmlspecialchars($font_color) ?>; 
            --background-color-primary: <?= htmlspecialchars($bg_color1) ?>;
            --background-color-secondary: <?= htmlspecialchars($bg_color2) ?>;
        }
    </style>
</head>
<body>
<nav class="navbar">
    <div class="navbar__logo">
        <a href="homes.php">
            <img src="<?= htmlspecialchars($logo) ?>" alt="logo">
        </a>
    </div>
    <div class="navbar__btn">
        <ul id="navbar__menu">
            <li><a href="homes.php">HOME</a></li>
            <li><a href="aboutus.php">ABOUT US</a></li>
            <li><a href="menu.php">MENU</a></li>
            <li><a href="contactus.php">CONTACT US</a></li>
        </ul>
    </div>
    <div class="user">
        <i class="bx bx-cart cart-icon"></i>
        <!-- Profile Image -->
        <img src="uploads/noprofile.jpg" alt="user" class="user" onclick="toggleMenu()">
    </div>
    <div class="drop-down" id="subMenu">
        <div class="drop-menu">
            <div class="useraccount">
                <img src="uploads/noprofile.jpg" alt="user" class="user">
                <div class="userinfo">
                    <h3>Not Signed-in</h3>
                </div>
            </div>
            <hr>
        </div>
    </div>
</nav>
<div class="form-container">
    <div class="close-btn">
        <a href="homes.php"><i class="bx bx-x"></i></a>
    </div>

    <div class="form-image">
        <img src="images/girlpicc.png" alt="Image">
    </div>

    <div class="l-form">
        <form action="reg.php" method="POST" class="form__content">
            <h1 class="form__title">Create an account</h1>

            <?php if ($error_message): ?>
                <p class="errortext"><?= $error_message ?></p>
            <?php endif; ?>

            <div class="form__row">
                <div class="form__div">
                    <div class="form__icon">
                        <i class='bx bx-user'></i>
                    </div>
                    <label for="firstname" class="form__label">First Name</label>
                    <input type="text" name="firstname" id="firstname" class="form__input" required>
                </div>
                <div class="form__div">
                    <div class="form__icon">
                        <i class='bx bx-user'></i>
                    </div>
                    <label for="lastname" class="form__label">Last Name</label>
                    <input type="text" name="lastname" id="lastname" class="form__input" required>
                </div>
            </div>

            <div class="form__div">
                <div class="form__icon">
                    <i class='bx bx-home'></i>
                </div>
                <label for="address" class="form__label">Address</label>
                <input type="text" name="address" id="address" class="form__input" required>
            </div>

            <div class="form__div">
                <div class="form__icon">
                    <i class='bx bx-phone'></i> <!-- Icon for phone -->
                </div>
                <label for="contact" class="form__label">Contact Number</label>
                <input type="text" name="contact" id="contact" class="form__input" required>
            </div>

            <div class="form__div form__full">
                <div class="form__icon">
                    <i class='bx bx-envelope'></i>
                </div>
                <label for="email" class="form__label">Email</label>
                <input type="email" name="email" id="email" class="form__input" required>
            </div>

            <div class="form__row">
                <div class="form__div">
                    <div class="form__icon">
                        <i class='bx bx-lock'></i>
                    </div>
                    <label for="password" class="form__label">Password</label>
                    <input type="password" name="password" id="password" class="form__input" required>
                </div>
                <div class="form__div">
                    <div class="form__icon">
                        <i class='bx bx-lock'></i>
                    </div>
                    <label for="confirm_password" class="form__label">Confirm Password</label>
                    <input type="password" name="confirm_password" id="confirm_password" class="form__input" required>
                </div>
            </div>

            <input type="submit" value="Register" class="form__button">

            <div class="login-link">
                <p>Already have an account? <a href="login.php">Login here</a></p>
            </div>
        </form>
    </div>
</div>
<script>
    let subMenu = document.getElementById("subMenu");

    function toggleMenu() {
        subMenu.classList.toggle("open-menu");
    }
</script>
<script src="reg.js"></script>
</body>
</html>
