<?php
session_start();
include 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'customer') {
    header("Location: index.html");
    exit();
}

$username = $conn->real_escape_string($_SESSION['username']);
$conn->query("DELETE FROM prescriptions WHERE customer_name='$username' ORDER BY id DESC LIMIT 1");

header("Location: customer.php");
exit();
?>