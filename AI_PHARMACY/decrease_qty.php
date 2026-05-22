<?php
include 'db.php';
$id = intval($_GET['id']);
$conn->query("UPDATE orders SET quantity = quantity - 1 WHERE id=$id AND quantity > 1");
header("Location: customer.php");
exit();
?>