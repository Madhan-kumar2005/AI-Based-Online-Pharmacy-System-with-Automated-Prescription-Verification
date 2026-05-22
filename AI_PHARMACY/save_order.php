<?php
include 'db.php';

$prescription_id = intval($_POST['prescription_id']);
$med_names  = $_POST['med_name']  ?? [];
$quantities = $_POST['qty']       ?? [];

// Get prescription to find customer
$res          = $conn->query("SELECT * FROM prescriptions WHERE id=$prescription_id");
$prescription = $res->fetch_assoc();
if (!$prescription) { header("Location: notifications.php"); exit(); }

$customer = $prescription['customer_name'];
$added    = 0;

for ($i = 0; $i < count($med_names); $i++) {
    $qty = intval($quantities[$i]);
    if ($qty > 0) {
        $medName = $conn->real_escape_string($med_names[$i]);
        $conn->query("INSERT INTO orders (customer_name, medicine_name, quantity, status)
                      VALUES ('$customer', '$medName', '$qty', 'active')");
        $added++;
    }
}

// Mark prescription as 'processed' (completed) — this makes it appear in the Completed section
$conn->query("UPDATE prescriptions SET status='processed' WHERE id=$prescription_id");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medicines Assigned — PharmaCare</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="app-shell">
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="sidebar-brand-icon">💊</div>
            <div>
                <div class="sidebar-brand-name">PharmaCare AI</div>
                <div class="sidebar-brand-sub">Pharmacist Portal</div>
            </div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-label">Navigation</div>
            <a href="pharmacist.php" class="nav-item"><span class="nav-icon">💊</span> Dashboard</a>
            <a href="notifications.php" class="nav-item"><span class="nav-icon">🔔</span> Notifications</a>
        </nav>
        <div class="sidebar-footer">
            <a href="index.html" class="nav-item" style="color:var(--danger);"><span class="nav-icon">🚪</span> Logout</a>
        </div>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <span class="topbar-title">Prescription Completed</span>
        </header>

        <main class="content-area">
            <div style="max-width:500px;margin:40px auto;text-align:center;">
                <div class="section-card">
                    <div class="section-body" style="padding:44px 32px;">

                        <!-- Animated checkmark -->
                        <div style="width:80px;height:80px;border-radius:50%;background:rgba(45,157,94,0.12);border:3px solid var(--success);display:flex;align-items:center;justify-content:center;font-size:36px;margin:0 auto 22px;">✅</div>

                        <h2 style="margin-bottom:10px;color:var(--success);">
                            <?= $added ?> Medicine<?= $added != 1 ? 's' : '' ?> Assigned!
                        </h2>
                        <p style="color:var(--text-muted);margin-bottom:6px;">
                            Added to <strong><?= htmlspecialchars($customer) ?></strong>'s account.
                        </p>
                        <p style="color:var(--text-muted);font-size:0.9rem;margin-bottom:28px;">
                            The prescription has been marked as <strong style="color:var(--primary);">Completed</strong> and will no longer appear in pending notifications.
                        </p>

                        <div style="display:flex;flex-direction:column;gap:10px;">
                            <a href="notifications.php"
                               style="display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:13px 22px;background:var(--primary);color:#fff;border-radius:10px;font-weight:600;text-decoration:none;font-size:1rem;">
                                🔔 Back to Notifications
                            </a>
                            <a href="pharmacist.php"
                               style="display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:12px 22px;background:var(--bg);color:var(--text);border:1px solid var(--border);border-radius:10px;font-weight:600;text-decoration:none;font-size:0.95rem;">
                                💊 Go to Dashboard
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

</body>
</html>