<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'pharmacist') {
    header("Location: index.html");
    exit();
}
include 'db.php';
$pharmacist   = $_SESSION['pharmacist_name'];
$initial      = strtoupper(substr($pharmacist, 0, 1));
$isSaved      = isset($_GET['saved']);
$isFirstLogin = isset($_GET['first_login']);
$pwdError     = $_GET['pwd_err'] ?? '';
$pwdSuccess   = isset($_GET['pwd_saved']);

$res  = $conn->query("SELECT * FROM pharmacists WHERE name='" . $conn->real_escape_string($pharmacist) . "'");
$data = $res->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile — PharmaCare</title>
    <link rel="stylesheet" href="style.css">
    <style>
    /* Password strength bar */
    .pwd-strength-wrap { margin-top:8px; }
    .pwd-strength-bar { height:5px; background:var(--border); border-radius:99px; overflow:hidden; margin-bottom:6px; }
    .pwd-strength-fill { height:100%; border-radius:99px; width:0%; transition:all 0.3s; }
    .pwd-strength-label { font-size:0.78rem; font-weight:700; }

    /* Rule checklist */
    .rule-list { display:flex; flex-direction:column; gap:5px; margin-top:10px; }
    .rule-item { display:flex; align-items:center; gap:8px; font-size:0.82rem; color:var(--text-muted); transition:color 0.2s; }
    .rule-item .rule-dot { width:7px; height:7px; border-radius:50%; background:var(--border); flex-shrink:0; transition:background 0.2s; }
    .rule-item.pass { color:var(--success); }
    .rule-item.pass .rule-dot { background:var(--success); }
    .rule-item.fail { color:var(--danger); }
    .rule-item.fail .rule-dot { background:var(--danger); }

    /* First-login banner */
    .first-login-banner {
        background:linear-gradient(135deg, var(--primary), var(--primary-light));
        border-radius:var(--radius); padding:24px 26px; color:#fff; margin-bottom:22px;
    }
    .first-login-banner h2 { font-family:'Sora',sans-serif; font-size:1.25rem; font-weight:700; margin-bottom:6px; }
    .first-login-banner p { opacity:0.9; font-size:0.92rem; line-height:1.6; margin:0; }
    </style>
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="sidebar-brand-icon">💊</div>
            <div><div class="sidebar-brand-name">PharmaCare AI</div><div class="sidebar-brand-sub">Pharmacist Portal</div></div>
        </div>
        <div class="sidebar-user">
            <div class="sidebar-avatar"><?= $initial ?></div>
            <div>
                <div class="sidebar-user-name"><?= htmlspecialchars($pharmacist) ?></div>
                <div class="sidebar-user-role">Pharmacist</div>
            </div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-label">Pharmacy</div>
            <?php if (!$isFirstLogin): ?>
            <a href="pharmacist.php" class="nav-item"><span class="nav-icon">💊</span> Dashboard</a>
            <a href="notifications.php" class="nav-item"><span class="nav-icon">🔔</span> Notifications</a>
            <?php endif; ?>
            <div class="nav-label">Account</div>
            <a href="pharmacist_profile.php" class="nav-item active"><span class="nav-icon">👤</span> My Profile</a>
        </nav>
        <div class="sidebar-footer">
            <a href="logout.php" class="nav-item" style="color:var(--danger);"><span class="nav-icon">🚪</span> Logout</a>
        </div>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <span class="topbar-title"><?= $isFirstLogin ? '🔐 Set Your Password' : 'My Profile' ?></span>
        </header>
        <main class="content-area">
            <div style="max-width:620px;">

                <?php if ($isFirstLogin): ?>
                <!-- ── First-login forced password setup ─────────────────── -->
                <div class="first-login-banner">
                    <h2>👋 Welcome, <?= htmlspecialchars($pharmacist) ?>!</h2>
                    <p>
                        You're logged in with your temporary password (first 4 digits of your phone).
                        Please create a strong personal password before you continue.
                    </p>
                </div>

                <div class="section-card" style="margin-bottom:20px;">
                    <div class="section-header"><span class="section-title">🔐 Create Your Password</span></div>
                    <div class="section-body">

                        <?php if ($pwdError): ?>
                        <div class="alert alert-danger" style="margin-bottom:16px;">
                            ⚠ <?= htmlspecialchars($pwdError) ?>
                        </div>
                        <?php endif; ?>

                        <form action="set_pharmacist_password.php" method="POST">
                            <input type="hidden" name="first_login" value="1">

                            <div class="form-group">
                                <label>New Password</label>
                                <input type="password" name="new_password" id="new-pwd"
                                       placeholder="At least 8 characters" required
                                       oninput="checkStrength(this.value); checkRules(this.value);">
                                <div class="pwd-strength-wrap">
                                    <div class="pwd-strength-bar">
                                        <div class="pwd-strength-fill" id="strength-fill"></div>
                                    </div>
                                    <div class="pwd-strength-label" id="strength-label"></div>
                                </div>
                                <div class="rule-list">
                                    <div class="rule-item" id="r-len"><span class="rule-dot"></span>At least 8 characters</div>
                                    <div class="rule-item" id="r-upper"><span class="rule-dot"></span>At least one uppercase letter</div>
                                    <div class="rule-item" id="r-num"><span class="rule-dot"></span>At least one number</div>
                                    <div class="rule-item" id="r-sym"><span class="rule-dot"></span>At least one symbol (!@#$…)</div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label>Confirm Password</label>
                                <input type="password" name="confirm_password" id="confirm-pwd"
                                       placeholder="Re-enter your new password" required
                                       oninput="checkMatch()">
                                <div id="match-msg" style="font-size:0.8rem;margin-top:5px;font-weight:600;"></div>
                            </div>

                            <button type="submit" id="set-pwd-btn">🔐 Set Password &amp; Continue</button>
                        </form>
                    </div>
                </div>

                <?php else: ?>
                <!-- ── Normal profile view ───────────────────────────────── -->

                <?php if ($isSaved): ?>
                <div class="alert alert-success" style="margin-bottom:18px;">✅ Profile updated successfully.</div>
                <?php endif; ?>
                <?php if ($pwdSuccess): ?>
                <div class="alert alert-success" style="margin-bottom:18px;">🔐 Password changed successfully.</div>
                <?php endif; ?>
                <?php if ($pwdError): ?>
                <div class="alert alert-danger" style="margin-bottom:18px;">⚠ <?= htmlspecialchars($pwdError) ?></div>
                <?php endif; ?>

                <!-- Profile Header -->
                <div class="section-card" style="margin-bottom:20px;">
                    <div class="section-body" style="display:flex;align-items:center;gap:20px;">
                        <div style="width:64px;height:64px;background:var(--primary-glow);border-radius:50%;
                                    border:3px solid var(--primary);display:flex;align-items:center;
                                    justify-content:center;font-size:24px;font-weight:700;color:var(--primary);flex-shrink:0;">
                            <?= $initial ?>
                        </div>
                        <div>
                            <div style="font-size:1.2rem;font-weight:700;font-family:'Sora',sans-serif;">
                                <?= htmlspecialchars($pharmacist) ?>
                            </div>
                            <div class="text-muted"><?= htmlspecialchars($data['pharmacy_name'] ?? '') ?></div>
                            <span class="badge badge-active" style="margin-top:5px;">Pharmacist</span>
                        </div>
                    </div>
                </div>

                <!-- Profile Details -->
                <div class="section-card" style="margin-bottom:20px;">
                    <div class="section-header"><span class="section-title">👤 Pharmacist Information</span></div>
                    <div class="section-body">
                        <form action="save_pharmacist_profile.php" method="POST">
                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                                <div class="form-group">
                                    <label>Full Name</label>
                                    <input type="text" name="name" value="<?= htmlspecialchars($data['name'] ?? '') ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Pharmacy Name</label>
                                    <input type="text" name="pharmacy_name" value="<?= htmlspecialchars($data['pharmacy_name'] ?? '') ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Place / City</label>
                                    <input type="text" name="place" value="<?= htmlspecialchars($data['place'] ?? '') ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Phone Number</label>
                                    <input type="text" name="phone" value="<?= htmlspecialchars($data['phone'] ?? '') ?>" required>
                                </div>
                                <div class="form-group" style="grid-column:1/-1;">
                                    <label>Email</label>
                                    <input type="email" name="email" value="<?= htmlspecialchars($data['email'] ?? '') ?>">
                                </div>
                            </div>
                            <button type="submit">💾 Save Profile</button>
                        </form>
                    </div>
                </div>

                <!-- Change Password -->
                <div class="section-card">
                    <div class="section-header"><span class="section-title">🔐 Change Password</span></div>
                    <div class="section-body">
                        <form action="set_pharmacist_password.php" method="POST">
                            <div class="form-group">
                                <label>Current Password</label>
                                <input type="password" name="current_password" placeholder="Enter current password" required>
                            </div>
                            <div class="form-group">
                                <label>New Password</label>
                                <input type="password" name="new_password" id="new-pwd"
                                       placeholder="At least 8 characters" required
                                       oninput="checkStrength(this.value); checkRules(this.value);">
                                <div class="pwd-strength-wrap">
                                    <div class="pwd-strength-bar">
                                        <div class="pwd-strength-fill" id="strength-fill"></div>
                                    </div>
                                    <div class="pwd-strength-label" id="strength-label"></div>
                                </div>
                                <div class="rule-list">
                                    <div class="rule-item" id="r-len"><span class="rule-dot"></span>At least 8 characters</div>
                                    <div class="rule-item" id="r-upper"><span class="rule-dot"></span>At least one uppercase letter</div>
                                    <div class="rule-item" id="r-num"><span class="rule-dot"></span>At least one number</div>
                                    <div class="rule-item" id="r-sym"><span class="rule-dot"></span>At least one symbol (!@#$…)</div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Confirm New Password</label>
                                <input type="password" name="confirm_password" id="confirm-pwd"
                                       placeholder="Re-enter new password" required oninput="checkMatch()">
                                <div id="match-msg" style="font-size:0.8rem;margin-top:5px;font-weight:600;"></div>
                            </div>
                            <button type="submit">🔐 Update Password</button>
                        </form>
                    </div>
                </div>

                <?php endif; ?>

            </div>
        </main>
    </div>
</div>

<script>
function setRule(id, state) {
    const el = document.getElementById(id);
    if (!el) return;
    el.classList.remove('pass', 'fail');
    if (state === true)  el.classList.add('pass');
    if (state === false) el.classList.add('fail');
}

function checkRules(pwd) {
    if (!pwd) { ['r-len','r-upper','r-num','r-sym'].forEach(id => setRule(id, null)); return; }
    setRule('r-len',   pwd.length >= 8);
    setRule('r-upper', /[A-Z]/.test(pwd));
    setRule('r-num',   /[0-9]/.test(pwd));
    setRule('r-sym',   /[^A-Za-z0-9]/.test(pwd));
}

function checkStrength(pwd) {
    const fill  = document.getElementById('strength-fill');
    const label = document.getElementById('strength-label');
    if (!fill || !label) return;
    let score = 0;
    if (pwd.length >= 8)           score++;
    if (pwd.length >= 12)          score++;
    if (/[A-Z]/.test(pwd))         score++;
    if (/[0-9]/.test(pwd))         score++;
    if (/[^A-Za-z0-9]/.test(pwd)) score++;
    const levels = [
        { pct:'0%',   color:'transparent', text:'' },
        { pct:'20%',  color:'#e53e3e',     text:'Weak' },
        { pct:'40%',  color:'#d97706',     text:'Fair' },
        { pct:'60%',  color:'#3182ce',     text:'Good' },
        { pct:'80%',  color:'#2d9d5e',     text:'Strong' },
        { pct:'100%', color:'#0d6e6e',     text:'Very Strong 💪' },
    ];
    const lvl = levels[Math.min(score, 5)];
    fill.style.width      = lvl.pct;
    fill.style.background = lvl.color;
    label.textContent     = lvl.text;
    label.style.color     = lvl.color;
}

function checkMatch() {
    const pwd  = document.getElementById('new-pwd')?.value || '';
    const conf = document.getElementById('confirm-pwd')?.value || '';
    const msg  = document.getElementById('match-msg');
    if (!msg || !conf) return;
    if (conf === '') { msg.textContent = ''; return; }
    if (pwd === conf) {
        msg.textContent = '✅ Passwords match';
        msg.style.color = 'var(--success)';
    } else {
        msg.textContent = '❌ Passwords do not match';
        msg.style.color = 'var(--danger)';
    }
}
</script>

</body>
</html>