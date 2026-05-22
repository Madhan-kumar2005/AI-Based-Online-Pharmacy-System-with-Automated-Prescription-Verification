<?php
include 'db.php';

$id      = intval($_POST['id']);
$name    = $conn->real_escape_string($_POST['name']);
$quantity = intval($_POST['quantity']);
$price   = floatval($_POST['price']);
$age     = $conn->real_escape_string($_POST['age_restriction']);
$usage   = $conn->real_escape_string($_POST['usage_time']);
$effects = $conn->real_escape_string($_POST['side_effects']);

$sql = "UPDATE medicines SET
        name='$name',
        quantity='$quantity',
        price='$price',
        age_restriction='$age',
        usage_time='$usage',
        side_effects='$effects'
        WHERE id=$id";

if ($conn->query($sql) === TRUE) {
    header("Location: pharmacist.php");
    exit();
} else {
    header("Location: pharmacist.php");
    exit();
}
?>