<?php
session_start();
include 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'pharmacist') {
    header("Location: index.html");
    exit();
}

$id = intval($_GET['id'] ?? 0);
if (!$id) { header("Location: notifications.php"); exit(); }

// Fetch prescription
$res = $conn->query("SELECT * FROM prescriptions WHERE id=$id");
$rx  = $res->fetch_assoc();
if (!$rx) { header("Location: notifications.php"); exit(); }

// Guard: if already rejected, skip entirely — prevents duplicate notifications
if ($rx['status'] === 'rejected') {
    header("Location: notifications.php");
    exit();
}

$customer     = $rx['customer_name'];
$safeCustomer = $conn->real_escape_string($customer);
$reason       = "Prescription manually rejected by pharmacist after AI analysis review.";
$safeReason   = $conn->real_escape_string($reason);

// 1. Mark prescription as rejected
$conn->query("UPDATE prescriptions SET status='rejected', rejection_reason='$safeReason' WHERE id=$id");

// 2. Check if notification for this SPECIFIC prescription already sent
$existing = $conn->query("SELECT id FROM customer_notifications
                           WHERE customer_name='$safeCustomer'
                           AND message LIKE '%prescription was rejected by the pharmacist%'
                           AND created_at > DATE_SUB(NOW(), INTERVAL 10 MINUTE)
                           LIMIT 1");

if (!$existing || $existing->num_rows === 0) {
    $message = "❌ Your prescription was rejected by the pharmacist after review. Reason: $reason Please consult your doctor and upload a new valid prescription.";
    $safeMsg  = $conn->real_escape_string($message);
    $conn->query("INSERT INTO customer_notifications (customer_name, message, type)
                  VALUES ('$safeCustomer', '$safeMsg', 'danger')");
}

header("Location: notifications.php");
exit();
?>