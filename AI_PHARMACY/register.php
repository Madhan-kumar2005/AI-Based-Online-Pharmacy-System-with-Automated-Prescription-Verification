<?php
include 'db.php';

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$error    = '';
$success  = false;

if (strlen($username) < 3) {
    $error = 'Username must be at least 3 characters.';
} elseif (!preg_match('/^[a-zA-Z][a-zA-Z_]*\d*$/', $username)) {
    $error = 'Invalid username. Must start with a letter, middle can only have letters or underscores, and numbers (if any) must be at the end only.';
} elseif (strlen($password) < 6) {
    $error = 'Password must be at least 6 characters.';
} else {
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $error = 'That username is already taken. Please choose a different one.';
    } else {
        $hashed = password_hash($password, PASSWORD_BCRYPT);
        $ins    = $conn->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
        $ins->bind_param("ss", $username, $hashed);
        if ($ins->execute()) {
            $success = true;
        } else {
            $error = 'Registration failed. Please try again.';
        }
        $ins->close();
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $success ? 'Account Created' : 'Registration Failed' ?> — PharmaCare</title>
    <link rel="stylesheet" href="style.css">
    <?php if ($success): ?>
    <meta http-equiv="refresh" content="3;url=index.html">
    <?php endif; ?>
</head>
<body style="background:var(--bg);display:flex;align-items:center;justify-content:center;min-height:100vh;">

<div style="width:100%;max-width:420px;padding:20px;">
    <div class="section-card">
        <div class="section-body" style="padding:48px 32px;text-align:center;">

            <?php if ($success): ?>

                <div style="width:80px;height:80px;border-radius:50%;background:rgba(45,157,94,0.12);
                            border:3px solid var(--success);display:flex;align-items:center;
                            justify-content:center;font-size:36px;margin:0 auto 22px;">🎉</div>

                <h2 style="color:var(--success);margin-bottom:8px;">Account Created!</h2>
                <p class="text-muted" style="margin-bottom:28px;">
                    Welcome, <strong><?= htmlspecialchars($username) ?></strong>. Redirecting to login…
                </p>

                <a href="index.html"
                   style="display:inline-flex;align-items:center;justify-content:center;gap:8px;
                          width:100%;padding:13px 22px;background:var(--primary);color:#fff;
                          border-radius:var(--radius-sm);font-weight:600;text-decoration:none;">
                    → Sign In Now
                </a>

            <?php else: ?>

                <div style="width:80px;height:80px;border-radius:50%;background:rgba(229,62,62,0.1);
                            border:3px solid var(--danger);display:flex;align-items:center;
                            justify-content:center;font-size:36px;margin:0 auto 22px;">❌</div>

                <h2 style="color:var(--danger);margin-bottom:8px;">Registration Failed</h2>
                <p class="text-muted" style="margin-bottom:28px;"><?= htmlspecialchars($error) ?></p>

                <a href="register.html"
                   style="display:inline-flex;align-items:center;justify-content:center;gap:8px;
                          width:100%;padding:13px 22px;background:var(--primary);color:#fff;
                          border-radius:var(--radius-sm);font-weight:600;text-decoration:none;">
                    ← Try Again
                </a>

            <?php endif; ?>

        </div>
    </div>
</div>

</body>
</html>