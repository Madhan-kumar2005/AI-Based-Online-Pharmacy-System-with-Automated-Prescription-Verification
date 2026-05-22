<?php
session_start();
include 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header("Location: index.html");
    exit();
}

$username   = $_SESSION['username'];
$phone      = trim($_POST['phone']       ?? '');
$dob        = trim($_POST['dob']         ?? '');
$blood      = trim($_POST['blood_group'] ?? '');
$place      = trim($_POST['place']       ?? '');

$stmt = $conn->prepare(
    "UPDATE users SET phone = ?, dob = ?, blood_group = ?, place = ? WHERE username = ?"
);
$stmt->bind_param("sssss", $phone, $dob, $blood, $place, $username);
$stmt->execute();
$stmt->close();

header("Location: profile.php?saved=1");
exit();
?>