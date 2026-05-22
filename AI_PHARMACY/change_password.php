<?php
session_start();
include 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer') {
    header("Location: index.html");
    exit();
}

$username = $_SESSION['username'];
$old      = $_POST['old_password'];
$new      = $_POST['new_password'];

$success = false;
$error   = '';

if (strlen($new) < 6) {
    $error = 'New password must be at least 6 characters.';
} else {
    $stmt = $conn->prepare("SELECT password FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user   = $result->fetch_assoc();
    $stmt->close();

    // Support both hashed and legacy plain-text passwords
    $passwordOk = password_verify($old, $user['password']) || ($old === $user['password']);

    if ($passwordOk) {
        $hashed = password_hash($new, PASSWORD_BCRYPT);
        $upd = $conn->prepare("UPDATE users SET password = ? WHERE username = ?");
        $upd->bind_param("ss", $hashed, $username);
        $upd->execute();
        $upd->close();
        $success = true;
    } else {
        $error = 'Your current password is incorrect. Please try again.';
    }
}

$initial = strtoupper(substr($username, 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password — PharmaCare</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="app-shell">
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="sidebar-brand-icon">💊</div>
            <div>
                <div class="sidebar-brand-name">PharmaCare AI</div>
                <div class="sidebar-brand-sub">Customer Portal</div>
            </div>
        </div>
        <div class="sidebar-user">
            <div class="sidebar-avatar"><?= $initial ?></div>
            <div>
                <div class="sidebar-user-name"><?= htmlspecialchars($username) ?></div>
                <div class="sidebar-user-role">Customer</div>
            </div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-label">Navigation</div>
            <a href="customer.php" class="nav-item"><span class="nav-icon">💊</span> Dashboard</a>
            <a href="profile.php" class="nav-item active"><span class="nav-icon">👤</span> My Profile</a>
        </nav>
        <div class="sidebar-footer">
            <a href="logout.php" class="nav-item" style="color:var(--danger);"><span class="nav-icon">🚪</span> Logout</a>
        </div>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <span class="topbar-title">Change Password</span>
        </header>

        <main class="content-area">
            <div style="max-width:460px;margin:40px auto;text-align:center;">
                <div class="section-card">
                    <div class="section-body" style="padding:36px 30px;">
                        <?php if ($success): ?>
                            <div style="font-size:3rem;margin-bottom:14px;">🔐</div>
                            <h2 style="margin-bottom:8px;color:var(--success);">Password Updated!</h2>
                            <p class="text-muted" style="margin-bottom:24px;">
                                Your password has been changed and is now stored securely.
                            </p>
                            <a href="profile.php"
                               style="display:inline-flex;align-items:center;justify-content:center;gap:8px;width:100%;padding:12px 22px;background:var(--primary);color:#fff;border-radius:8px;font-weight:600;text-decoration:none;">
                                ← Back to Profile
                            </a>
                        <?php else: ?>
                            <div style="font-size:3rem;margin-bottom:14px;">❌</div>
                            <h2 style="margin-bottom:8px;color:var(--danger);">Update Failed</h2>
                            <p class="text-muted" style="margin-bottom:24px;"><?= htmlspecialchars($error) ?></p>
                            <a href="profile.php"
                               style="display:inline-flex;align-items:center;justify-content:center;gap:8px;width:100%;padding:12px 22px;background:var(--primary);color:#fff;border-radius:8px;font-weight:600;text-decoration:none;">
                                ← Try Again
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

</body>
</html>