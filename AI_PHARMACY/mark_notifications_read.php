<?php
session_start();
include 'db.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') { http_response_code(403); exit(); }
$username = $conn->real_escape_string($_SESSION['username']);
$conn->query("UPDATE customer_notifications SET is_read=1 WHERE customer_name='$username'");
echo "ok";
?>