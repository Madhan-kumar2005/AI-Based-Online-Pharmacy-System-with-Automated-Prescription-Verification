<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.html");
    exit();
}
include 'db.php';

$type = $_GET['type'] ?? '';
$id   = intval($_GET['id'] ?? 0);

if (!$id) { header("Location: admin.php"); exit(); }

switch ($type) {
    case 'doctor':
        // Delete hospital mappings first (CASCADE should handle it, but explicit is safer)
        $conn->query("DELETE FROM doctor_hospitals WHERE doctor_id = $id");
        $conn->query("DELETE FROM doctors WHERE id = $id");
        header("Location: admin.php#doctors");
        break;

    case 'pharmacist':
        $conn->query("DELETE FROM pharmacists WHERE id = $id");
        header("Location: admin.php#pharmacists");
        break;

    case 'hospital':
        $conn->query("DELETE FROM hospitals WHERE id = $id");
        header("Location: admin.php#doctors");
        break;

    default:
        header("Location: admin.php");
        break;
}
exit();
?>