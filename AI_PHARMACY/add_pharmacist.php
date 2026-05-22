<?php
include 'db.php';

$name          = $conn->real_escape_string($_POST['name']);
$pharmacy_name = $conn->real_escape_string($_POST['pharmacy_name']);
$place         = $conn->real_escape_string($_POST['place']);
$email         = $conn->real_escape_string($_POST['email']);
$phone         = $conn->real_escape_string($_POST['phone']);

$sql = "INSERT INTO pharmacists (name, pharmacy_name, place, email, phone)
        VALUES ('$name', '$pharmacy_name', '$place', '$email', '$phone')";

if ($conn->query($sql) === TRUE) {
    header("Location: admin.php#pharmacists");
    exit();
} else {
    header("Location: admin.php#pharmacists");
    exit();
}
?>