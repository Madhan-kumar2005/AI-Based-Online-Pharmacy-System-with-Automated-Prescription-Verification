<?php
session_start();
include 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'pharmacist') {
    header("Location: index.html");
    exit();
}

$pharmacist   = $_SESSION['pharmacist_name'];
$old          = $_POST['old_password']     ?? '';
$new          = $_POST['new_password']     ?? '';
$confirm      = $_POST['confirm_password'] ?? '';
$isFirstLogin = isset($_POST['is_first_login']);

// ── Fetch pharmacist record ──────────────────────────────────
$stmt = $conn->prepare("SELECT * FROM pharmacists WHERE name = ?");
$stmt->bind_param("s", $pharmacist);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();
$stmt->close();

$error        = '';
$success      = false;
$hasCustomPwd = !empty($data['custom_password'] ?? '');
$phoneFirst4  = substr($data['phone'] ?? '', 0, 4);

// ── Validate new password ────────────────────────────────────
if (strlen($new) < 6) {
    $error = 'New password must be at least 6 characters.';
} elseif ($new !== $confirm) {
    $error = 'Passwords do not match. Please re-enter.';
} elseif (!preg_match('/[a-zA-Z]/', $new)) {
    $error = 'Password must include at least one letter. Purely numeric passwords are not allowed.';
} elseif (ctype_digit($new)) {
    $error = 'Password cannot be purely numeric. Please include letters or symbols.';
} elseif ($phoneFirst4 !== '' && $new === $phoneFirst4) {
    $error = 'Your new password cannot be the same as your temporary phone-based password.';
} else {
    // ── Verify the old / current password ───────────────────
    $oldOk = false;
    if ($hasCustomPwd) {
        $oldOk = password_verify($old, $data['custom_password']);
    } else {
        // First-time: current password is phone first 4 digits
        $oldOk = ($old === $phoneFirst4);
    }

    if ($oldOk) {
        $hashed = password_hash($new, PASSWORD_BCRYPT);
        $stmt2  = $conn->prepare("UPDATE pharmacists SET custom_password = ?, first_login_done = 1 WHERE name = ?");
        $stmt2->bind_param("ss", $hashed, $pharmacist);
        $stmt2->execute();
        $stmt2->close();

        // Clear first-login session flag
        unset($_SESSION['pharmacist_first_login']);
        $success = true;
    } else {
        if (!$hasCustomPwd) {
            $error = 'Incorrect temporary password. Use the first 4 digits of your registered phone number.';
        } else {
            $error = 'Incorrect current password. Please try again.';
        }
    }
}

// ── Redirect or show result page ────────────────────────────
if ($success) {
    header("Location: pharmacist.php?welcome=1");
    exit();
} else {
    // Store error in session and redirect back to profile
    $_SESSION['pwd_error'] = $error;
    $qs = $isFirstLogin ? '?first_login=1' : '';
    header("Location: pharmacist_profile.php$qs");
    exit();
}
?>