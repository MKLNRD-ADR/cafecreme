<?php
$conn = mysqli_connect("localhost", "root");

if (!$conn) {
    die("Could not connect: " . mysqli_connect_error());
}

if (!mysqli_select_db($conn, "projects")) {
    die("Could not select database: " . mysqli_error($conn));
}
?>

