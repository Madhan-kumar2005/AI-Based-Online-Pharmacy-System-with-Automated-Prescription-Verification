<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'pharmacist') {
    header("Location: index.html");
    exit();
}
include 'db.php';

$oldName      = $_SESSION['pharmacist_name'];
$name         = $conn->real_escape_string(trim($_POST['name']));
$pharmacyName = $conn->real_escape_string(trim($_POST['pharmacy_name']));
$place        = $conn->real_escape_string(trim($_POST['place']));
$phone        = $conn->real_escape_string(trim($_POST['phone']));
$email        = $conn->real_escape_string(trim($_POST['email']));
$safeOld      = $conn->real_escape_string($oldName);

// Note: password is NOT updated here — it's handled by set_pharmacist_password.php
// Phone is stored for display only; it no longer controls the login password
// once the pharmacist has set a custom password.
$conn->query("UPDATE pharmacists SET
    name          = '$name',
    pharmacy_name = '$pharmacyName',
    place         = '$place',
    phone         = '$phone',
    email         = '$email'
    WHERE name = '$safeOld'");

// Update session name if pharmacist changed their own name
$_SESSION['pharmacist_name'] = $name;

header("Location: pharmacist_profile.php?saved=1");
exit();
?>