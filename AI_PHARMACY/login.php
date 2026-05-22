<?php
session_start();
include 'db.php';

$role     = $_POST['role']     ?? '';
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$error    = '';

// ── ADMIN ────────────────────────────────────────────────────────────────────
if ($role === 'admin' && $username === 'admin' && $password === 'admin@123') {
    session_regenerate_id(true);
    $_SESSION['role'] = 'admin';
    header("Location: admin.php");
    exit();
}

// ── PHARMACIST ───────────────────────────────────────────────────────────────
elseif ($role === 'pharmacist') {
    $stmt = $conn->prepare("SELECT * FROM pharmacists WHERE name = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row            = $result->fetch_assoc();
        $isFirstLogin   = intval($row['is_first_login'] ?? 1);
        $customPassword = $row['custom_password'] ?? null;

        $passwordOk = false;

        if ($isFirstLogin || empty($customPassword)) {
            // First-ever login: password = first 4 digits of phone
            $expected = substr($row['phone'], 0, 4);
            $passwordOk = ($password === $expected);
        } else {
            // Subsequent logins: use the custom hashed password
            $passwordOk = password_verify($password, $customPassword);
        }

        if ($passwordOk) {
            session_regenerate_id(true);
            $_SESSION['role']            = 'pharmacist';
            $_SESSION['pharmacist_name'] = $username;
            $_SESSION['pharmacist_id']   = $row['id'];

            // If first login → force password setup
            if ($isFirstLogin || empty($customPassword)) {
                header("Location: pharmacist_profile.php?first_login=1");
            } else {
                header("Location: pharmacist.php");
            }
            exit();
        } else {
            if ($isFirstLogin || empty($customPassword)) {
                $error = "Incorrect password. Your temporary password is the first 4 digits of your registered phone number.";
            } else {
                $error = "Incorrect password. Please enter your personal password.";
            }
        }
    } else {
        $error = "Pharmacist not found. Please contact the admin.";
    }
    $stmt->close();
}

// ── CUSTOMER ─────────────────────────────────────────────────────────────────
elseif ($role === 'customer') {
    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user       = $result->fetch_assoc();
        $passwordOk = password_verify($password, $user['password'])
                   || ($password === $user['password']);

        if ($passwordOk) {
            // Upgrade plain-text to hashed silently
            if ($password === $user['password']) {
                $hashed = password_hash($password, PASSWORD_BCRYPT);
                $up = $conn->prepare("UPDATE users SET password = ? WHERE username = ?");
                $up->bind_param("ss", $hashed, $username);
                $up->execute();
                $up->close();
            }

            session_regenerate_id(true);
            $_SESSION['role']     = 'customer';
            $_SESSION['username'] = $username;

            $place = trim($user['place'] ?? '');
            if (empty($place)) {
                header("Location: profile.php?new=1");
            } else {
                header("Location: customer.php");
            }
            exit();
        } else {
            $error = "Invalid username or password.";
        }
    } else {
        $error = "No account found with that username.";
    }
    $stmt->close();
} else {
    $error = "Please select a valid role and try again.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — PharmaCare</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="auth-wrapper">
    <div class="auth-left">
        <div class="auth-brand">
            <div class="auth-brand-icon">💊</div>
            <div class="auth-brand-name">PharmaCare AI</div>
        </div>
        <h1 class="auth-left-title">Smart Pharmacy<br><span>Management</span></h1>
        <p class="auth-left-sub">AI-powered prescription validation with real-time drug safety intelligence.</p>
        <div class="auth-features">
            <div class="auth-feature"><span class="auth-feature-dot"></span>Automated Prescription Verification</div>
            <div class="auth-feature"><span class="auth-feature-dot"></span>Drug Safety Intelligence Engine</div>
            <div class="auth-feature"><span class="auth-feature-dot"></span>Real-time Inventory Management</div>
            <div class="auth-feature"><span class="auth-feature-dot"></span>Multi-role Secure Access Control</div>
        </div>
    </div>

    <div class="auth-right">
        <div class="auth-form-box">
            <div style="margin-bottom:28px;">
                <div style="width:50px;height:50px;background:var(--primary-glow);border-radius:14px;
                            display:flex;align-items:center;justify-content:center;font-size:22px;margin-bottom:16px;">🔐</div>
                <h2 class="auth-form-title">Welcome back</h2>
                <p class="auth-form-sub">Sign in to your PharmaCare account</p>
            </div>

            <?php if ($error): ?>
            <div class="alert alert-danger" style="margin-bottom:20px;">
                ⚠ <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <form action="login.php" method="POST">
                <div class="form-group">
                    <label>Your Role</label>
                    <select name="role" id="role-select" onchange="handleRoleChange(this.value)">
                        <option value="customer"   <?= $role==='customer'   ? 'selected':'' ?>>👤 Customer</option>
                        <option value="admin"      <?= $role==='admin'      ? 'selected':'' ?>>🛡️ Admin</option>
                        <option value="pharmacist" <?= $role==='pharmacist' ? 'selected':'' ?>>🏥 Pharmacist</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" placeholder="Enter your username"
                           value="<?= htmlspecialchars($username) ?>" required autocomplete="username">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="Enter your password"
                           required autocomplete="current-password">
                </div>

                <div id="pharmacist-hint" style="display:none;margin-bottom:14px;" class="alert alert-info">
                    🔑 First login? Use the first 4 digits of your registered phone number as your password.
                </div>

                <div style="margin-top:20px;">
                    <button type="submit">Sign In →</button>
                </div>
            </form>

            <div class="divider"></div>

            <div id="register-link" style="text-align:center;">
                <p class="text-muted">
                    New customer? <a href="register.html" style="font-weight:600;">Create an account</a>
                </p>
            </div>
            <div id="no-register-msg" style="display:none;text-align:center;">
                <p class="text-muted" style="font-size:0.85rem;">
                    Admin &amp; Pharmacist accounts are managed by the system administrator.
                </p>
            </div>
        </div>
    </div>
</div>

<script>
function handleRoleChange(role) {
    const reg   = document.getElementById('register-link');
    const noreg = document.getElementById('no-register-msg');
    const hint  = document.getElementById('pharmacist-hint');
    if (role === 'customer') {
        reg.style.display = 'block'; noreg.style.display = 'none'; hint.style.display = 'none';
    } else if (role === 'pharmacist') {
        reg.style.display = 'none'; noreg.style.display = 'block'; hint.style.display = 'block';
    } else {
        reg.style.display = 'none'; noreg.style.display = 'block'; hint.style.display = 'none';
    }
}
handleRoleChange(document.getElementById('role-select').value);
</script>

</body>
</html>