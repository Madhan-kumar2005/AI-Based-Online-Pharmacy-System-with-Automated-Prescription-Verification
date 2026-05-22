<?php
include 'db.php';

$name    = $conn->real_escape_string($_POST['name']);
$quantity = intval($_POST['quantity']);
$price   = floatval($_POST['price']);
$age     = $conn->real_escape_string($_POST['age_restriction']);
$usage   = $conn->real_escape_string($_POST['usage_time']);
$effects = $conn->real_escape_string($_POST['side_effects']);

$sql = "INSERT INTO medicines (name, quantity, price, side_effects, age_restriction, usage_time)
        VALUES ('$name', '$quantity', '$price', '$effects', '$age', '$usage')";

if ($conn->query($sql) === TRUE) {
    header("Location: pharmacist.php");
    exit();
} else {
    header("Location: pharmacist.php");
    exit();
}
?>