<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'pharmacist') {
    header("Location: index.html");
    exit();
}
include 'db.php';

$pharmacist = $_SESSION['pharmacist_name'];
$isFirst    = !empty($_POST['first_login']);
$newPwd     = $_POST['new_password']     ?? '';
$confirmPwd = $_POST['confirm_password'] ?? '';
$currentPwd = $_POST['current_password'] ?? '';

// ── Validation ────────────────────────────────────────────────────────────────
if (strlen($newPwd) < 8) {
    $err = urlencode('Password must be at least 8 characters.');
    $q   = $isFirst ? '?first_login=1&pwd_err=' . $err : '?pwd_err=' . $err;
    header("Location: pharmacist_profile.php$q"); exit();
}
if (!preg_match('/[A-Z]/', $newPwd)) {
    $err = urlencode('Password must contain at least one uppercase letter.');
    $q   = $isFirst ? '?first_login=1&pwd_err=' . $err : '?pwd_err=' . $err;
    header("Location: pharmacist_profile.php$q"); exit();
}
if (!preg_match('/[0-9]/', $newPwd)) {
    $err = urlencode('Password must contain at least one number.');
    $q   = $isFirst ? '?first_login=1&pwd_err=' . $err : '?pwd_err=' . $err;
    header("Location: pharmacist_profile.php$q"); exit();
}
if (!preg_match('/[^A-Za-z0-9]/', $newPwd)) {
    $err = urlencode('Password must contain at least one symbol (!@#$…).');
    $q   = $isFirst ? '?first_login=1&pwd_err=' . $err : '?pwd_err=' . $err;
    header("Location: pharmacist_profile.php$q"); exit();
}
if ($newPwd !== $confirmPwd) {
    $err = urlencode('Passwords do not match.');
    $q   = $isFirst ? '?first_login=1&pwd_err=' . $err : '?pwd_err=' . $err;
    header("Location: pharmacist_profile.php$q"); exit();
}

// ── For non-first-login: verify current password ──────────────────────────────
if (!$isFirst) {
    $res  = $conn->query("SELECT * FROM pharmacists WHERE name='" . $conn->real_escape_string($pharmacist) . "'");
    $data = $res->fetch_assoc();
    $storedHash    = $data['custom_password'] ?? null;
    $isFirstLogin  = intval($data['is_first_login'] ?? 1);

    if ($isFirstLogin || empty($storedHash)) {
        $expected = substr($data['phone'], 0, 4);
        if ($currentPwd !== $expected) {
            $err = urlencode('Current password is incorrect.');
            header("Location: pharmacist_profile.php?pwd_err=$err"); exit();
        }
    } else {
        if (!password_verify($currentPwd, $storedHash)) {
            $err = urlencode('Current password is incorrect.');
            header("Location: pharmacist_profile.php?pwd_err=$err"); exit();
        }
    }
}

// ── Save new password ─────────────────────────────────────────────────────────
$hashed = password_hash($newPwd, PASSWORD_BCRYPT);
$safe   = $conn->real_escape_string($pharmacist);
$conn->query("UPDATE pharmacists SET custom_password='$hashed', is_first_login=0 WHERE name='$safe'");

if ($isFirst) {
    header("Location: pharmacist.php"); // go straight to dashboard after first setup
} else {
    header("Location: pharmacist_profile.php?pwd_saved=1");
}
exit();
?>