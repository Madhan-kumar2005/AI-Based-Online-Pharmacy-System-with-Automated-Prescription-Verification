<?php
include 'db.php';

$id = intval($_GET['id']);

$res = $conn->query("SELECT * FROM prescriptions WHERE id=$id");
if (!$res || $res->num_rows == 0) { header("Location: notifications.php"); exit(); }
$prescription = $res->fetch_assoc();
$customer     = $prescription['customer_name'];
$reason       = $prescription['rejection_reason'] ?? 'This prescription could not be verified.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prescription Rejected — PharmaCare</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="sidebar-brand-icon">💊</div>
            <div><div class="sidebar-brand-name">PharmaCare AI</div><div class="sidebar-brand-sub">Pharmacist Portal</div></div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-label">Navigation</div>
            <a href="pharmacist.php" class="nav-item"><span class="nav-icon">💊</span> Dashboard</a>
            <a href="notifications.php" class="nav-item"><span class="nav-icon">🔔</span> Notifications</a>
        </nav>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <span class="topbar-title">Prescription Rejected</span>
        </header>
        <main class="content-area">
            <div style="max-width:580px;margin:30px auto;">

                <!-- Rejection Banner -->
                <div style="background:linear-gradient(135deg,#9b1c1c,#e53e3e);border-radius:var(--radius);padding:28px;text-align:center;color:#fff;margin-bottom:22px;">
                    <div style="font-size:3rem;margin-bottom:10px;">🚫</div>
                    <h2 style="font-family:'Sora',sans-serif;font-size:1.5rem;margin-bottom:6px;">Prescription Rejected</h2>
                    <p style="opacity:0.85;font-size:0.95rem;">Mandatory verification failed</p>
                </div>

                <!-- Why rejected -->
                <div class="section-card" style="margin-bottom:18px;">
                    <div class="section-header">
                        <span class="section-title">❌ Reason for Rejection</span>
                    </div>
                    <div class="section-body">
                        <div class="alert alert-danger">
                            <div>
                                <div style="font-weight:700;margin-bottom:6px;">Mandatory verification failed:</div>
                                <div style="line-height:1.7;"><?= htmlspecialchars($reason) ?></div>
                            </div>
                        </div>
                        <div style="padding:16px;background:var(--bg);border-radius:10px;margin-top:10px;">
                            <div style="font-size:0.78rem;text-transform:uppercase;letter-spacing:0.5px;color:var(--text-muted);margin-bottom:6px;font-weight:700;">What was required:</div>
                            <div style="line-height:1.9;font-size:0.95rem;">
                                ✅ Doctor Name (registered in PharmaCare) must be present<br>
                                ✅ Doctor Registration ID (Medical Council) must be present<br>
                                ℹ️ Hospital name — checked but not required
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Customer notified -->
                <div class="section-card" style="margin-bottom:18px;">
                    <div class="section-header">
                        <span class="section-title">📢 Customer Notified</span>
                    </div>
                    <div class="section-body">
                        <div class="alert alert-info">
                            Customer <strong><?= htmlspecialchars($customer) ?></strong> has been notified about this rejection and can see the reason in their Notifications tab.
                        </div>
                        <div style="padding:14px 16px;background:var(--bg);border-radius:10px;border-left:4px solid var(--danger);">
                            <div style="font-size:0.8rem;font-weight:700;color:var(--text-muted);margin-bottom:4px;text-transform:uppercase;letter-spacing:0.3px;">Message sent to customer:</div>
                            <div style="font-size:0.95rem;color:var(--text);line-height:1.7;">
                                "⚠️ Your prescription could not be verified. <?= htmlspecialchars($reason) ?> Please obtain a valid prescription from a registered doctor and re-upload."
                            </div>
                        </div>
                    </div>
                </div>

                <div style="display:flex;gap:12px;">
                    <a href="notifications.php"
                       style="flex:1;display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:13px 22px;background:var(--primary);color:#fff;border-radius:10px;font-weight:600;text-decoration:none;">
                        🔔 Back to Notifications
                    </a>
                    <a href="pharmacist.php"
                       style="flex:1;display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:13px 22px;background:var(--bg);color:var(--text);border:1px solid var(--border);border-radius:10px;font-weight:600;text-decoration:none;">
                        💊 Dashboard
                    </a>
                </div>

            </div>
        </main>
    </div>
</div>
</body>
</html>