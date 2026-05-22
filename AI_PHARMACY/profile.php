<?php
session_start();
include 'db.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'customer') {
    header("Location: index.html");
    exit();
}
$username  = $_SESSION['username'];
$result    = $conn->query("SELECT * FROM users WHERE username='" . $conn->real_escape_string($username) . "'");
$user      = $result->fetch_assoc();
$initial   = strtoupper(substr($username, 0, 1));
$isNew     = isset($_GET['new']);
$isSaved   = isset($_GET['saved']);
$placeSet  = !empty(trim($user['place'] ?? ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile — PharmaCare</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="sidebar-brand-icon">💊</div>
            <div><div class="sidebar-brand-name">PharmaCare AI</div><div class="sidebar-brand-sub">Customer Portal</div></div>
        </div>
        <div class="sidebar-user">
            <div class="sidebar-avatar"><?= $initial ?></div>
            <div>
                <div class="sidebar-user-name"><?= htmlspecialchars($username) ?></div>
                <div class="sidebar-user-role">Customer</div>
            </div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-label">My Pharmacy</div>
            <?php if ($placeSet): ?>
            <a href="customer.php" class="nav-item"><span class="nav-icon">💊</span> Browse Medicines</a>
            <a href="upload.php" class="nav-item"><span class="nav-icon">📤</span> Upload Prescription</a>
            <a href="bill_history.php" class="nav-item"><span class="nav-icon">🧾</span> Bill History</a>
            <?php else: ?>
            <div style="padding:9px 13px;color:var(--text-muted);font-size:0.88rem;opacity:0.5;">
                <span style="margin-right:8px;">💊</span> Complete profile first
            </div>
            <?php endif; ?>
            <div class="nav-label">Account</div>
            <a href="profile.php" class="nav-item active"><span class="nav-icon">👤</span> My Profile</a>
        </nav>
        <div class="sidebar-footer">
            <a href="logout.php" class="nav-item" style="color:var(--danger);"><span class="nav-icon">🚪</span> Logout</a>
        </div>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <span class="topbar-title"><?= $isNew ? '👋 Complete Your Profile' : 'My Profile' ?></span>
        </header>
        <main class="content-area">
            <div style="max-width:600px;">

                <?php if ($isNew): ?>
                <div style="background:linear-gradient(135deg,var(--primary),var(--primary-light));
                            border-radius:var(--radius);padding:24px 26px;color:#fff;margin-bottom:22px;">
                    <div style="font-size:1.4rem;font-weight:700;font-family:'Sora',sans-serif;margin-bottom:6px;">
                        👋 Welcome to PharmaCare, <?= htmlspecialchars($username) ?>!
                    </div>
                    <p style="opacity:0.9;font-size:0.95rem;line-height:1.7;margin-bottom:0;">
                        Before you can upload prescriptions or order medicines, please complete your profile.
                        Your <strong>City / Place</strong> is required so the right pharmacist is assigned to you.
                    </p>
                </div>
                <?php endif; ?>

                <?php if (!$placeSet && !$isNew): ?>
                <div class="alert alert-warning" style="margin-bottom:18px;">
                    ⚠ Your profile is incomplete. Please fill in your <strong>City / Place</strong> to upload prescriptions.
                </div>
                <?php endif; ?>

                <?php if ($isSaved && $placeSet): ?>
                <div class="alert alert-success" style="margin-bottom:18px;">
                    ✅ Profile saved! You can now upload prescriptions.
                    <a href="customer.php" style="font-weight:600;margin-left:6px;">Go to Dashboard →</a>
                </div>
                <?php elseif ($isSaved): ?>
                <div class="alert alert-success" style="margin-bottom:18px;">✅ Profile saved.</div>
                <?php endif; ?>

                <!-- Profile Header Card -->
                <div class="section-card" style="margin-bottom:20px;">
                    <div class="section-body" style="display:flex;align-items:center;gap:20px;">
                        <div style="width:64px;height:64px;background:var(--primary-glow);border-radius:50%;
                                    border:3px solid var(--primary);display:flex;align-items:center;
                                    justify-content:center;font-size:24px;font-weight:700;color:var(--primary);flex-shrink:0;">
                            <?= $initial ?>
                        </div>
                        <div>
                            <div style="font-size:1.2rem;font-weight:700;font-family:'Sora',sans-serif;">
                                <?= htmlspecialchars($username) ?>
                            </div>
                            <div class="text-muted">Customer Account</div>
                            <?php if (!$placeSet): ?>
                            <span class="badge badge-pending" style="margin-top:5px;">⚠ Profile Incomplete</span>
                            <?php else: ?>
                            <span class="badge badge-active" style="margin-top:5px;">✅ Profile Complete</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Personal Info -->
                <div class="section-card" style="margin-bottom:20px;">
                    <div class="section-header">
                        <span class="section-title">👤 Personal Information</span>
                        <?php if (!$placeSet): ?>
                        <span style="font-size:0.78rem;color:var(--danger);font-weight:600;">* City/Place is required</span>
                        <?php endif; ?>
                    </div>
                    <div class="section-body">
                        <form action="save_profile.php" method="POST">
                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                                <div class="form-group">
                                    <label>Phone Number</label>
                                    <input type="text" name="phone" placeholder="Phone Number"
                                           value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                                </div>
                                <div class="form-group">
                                    <label>Date of Birth</label>
                                    <input type="date" name="dob" value="<?= htmlspecialchars($user['dob'] ?? '') ?>">
                                </div>
                                <div class="form-group">
                                    <label>Blood Group</label>
                                    <input type="text" name="blood_group" placeholder="e.g. B+"
                                           value="<?= htmlspecialchars($user['blood_group'] ?? '') ?>">
                                </div>
                                <div class="form-group">
                                    <label style="color:var(--danger);">City / Place *</label>
                                    <input type="text" name="place" placeholder="Your city (required)"
                                           value="<?= htmlspecialchars($user['place'] ?? '') ?>"
                                           style="<?= !$placeSet ? 'border-color:var(--warning);box-shadow:0 0 0 3px rgba(217,119,6,0.15);' : '' ?>"
                                           required>
                                    <div style="font-size:0.76rem;color:var(--text-muted);margin-top:3px;">
                                        Used to match you with a pharmacist in your area.
                                    </div>
                                </div>
                            </div>
                            <button type="submit">Save Profile</button>
                        </form>
                    </div>
                </div>

                <!-- Change Password -->
                <div class="section-card">
                    <div class="section-header"><span class="section-title">🔐 Change Password</span></div>
                    <div class="section-body">
                        <form action="change_password.php" method="POST">
                            <div class="form-group">
                                <label>Current Password</label>
                                <input type="password" name="old_password" placeholder="Enter current password" required>
                            </div>
                            <div class="form-group">
                                <label>New Password</label>
                                <input type="password" name="new_password" placeholder="Min 6 characters" required>
                            </div>
                            <button type="submit">Update Password</button>
                        </form>
                    </div>
                </div>

            </div>
        </main>
    </div>
</div>
</body>
</html>