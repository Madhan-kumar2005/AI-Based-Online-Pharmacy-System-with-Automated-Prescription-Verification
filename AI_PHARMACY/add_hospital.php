<?php
include 'db.php';

$name  = $conn->real_escape_string($_POST['name']);
$place = $conn->real_escape_string($_POST['place']);

$sql = "INSERT INTO hospitals (name, place) VALUES ('$name', '$place')";

if ($conn->query($sql) === TRUE) {
    header("Location: admin.php#hospitals");
    exit();
} else {
    header("Location: admin.php#hospitals");
    exit();
}
?>