<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'pharmacist') { header("Location: index.html"); exit(); }
include 'db.php';

$pharmacist = $_SESSION['pharmacist_name'];
$initial    = strtoupper(substr($pharmacist, 0, 1));

$res   = $conn->query("SELECT place FROM pharmacists WHERE name='" . $conn->real_escape_string($pharmacist) . "'");
$pRow  = $res->fetch_assoc();
$place = $pRow['place'] ?? '';

$sqlAll = "
    SELECT p.*, u.place AS user_place
    FROM prescriptions p
    LEFT JOIN users u ON u.username = p.customer_name
    WHERE u.place = '" . $conn->real_escape_string($place) . "'
    ORDER BY p.id DESC
";
$allResult = $conn->query($sqlAll);

$pending   = [];
$completed = [];
$rejected  = [];

if ($allResult) {
    while ($r = $allResult->fetch_assoc()) {
        if ($r['status'] === 'pending')    $pending[]   = $r;
        elseif ($r['status'] === 'rejected') $rejected[] = $r;
        else                               $completed[] = $r;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications — PharmaCare</title>
    <link rel="stylesheet" href="style.css">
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
            <div><div class="sidebar-user-name"><?= htmlspecialchars($pharmacist) ?></div><div class="sidebar-user-role">Pharmacist</div></div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-label">Pharmacy</div>
            <a href="pharmacist.php" class="nav-item"><span class="nav-icon">💊</span> Dashboard</a>
            <a href="notifications.php" class="nav-item active"><span class="nav-icon">🔔</span> Notifications</a>
        </nav>
        <div class="sidebar-footer">
            <a href="index.html" class="nav-item" style="color:var(--danger);"><span class="nav-icon">🚪</span> Logout</a>
        </div>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <span class="topbar-title">Prescription Notifications</span>
            <div class="topbar-actions">
                <span style="font-size:0.88rem;color:var(--text-muted);">📍 <?= htmlspecialchars($place) ?></span>
                <?php if (count($pending)): ?><span class="badge badge-pending"><?= count($pending) ?> Pending</span><?php endif; ?>
            </div>
        </header>

        <main class="content-area">

            <!-- PENDING -->
            <div class="section-card">
                <div class="section-header">
                    <span class="section-title">🔔 Pending Prescriptions</span>
                    <span class="badge badge-pending"><?= count($pending) ?> waiting</span>
                </div>
                <div class="section-body">
                    <?php if (empty($pending)): ?>
                    <div class="empty-state"><div class="empty-state-icon">📭</div><div class="empty-state-text">No pending prescriptions</div></div>
                    <?php else: ?>
                    <?php foreach ($pending as $p): ?>
                    <div class="prescription-card">
                        <div class="prescription-thumb">
                            <?php if (!empty($p['file_path'])): ?>
                            <img src="<?= htmlspecialchars($p['file_path']) ?>" alt="Rx" onerror="this.parentElement.innerHTML='📄'">
                            <?php else: ?>📄<?php endif; ?>
                        </div>
                        <div style="flex:1;">
                            <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;">
                                <div style="font-weight:700;font-size:1rem;"><?= htmlspecialchars($p['customer_name']) ?></div>
                                <span class="badge badge-pending">Pending</span>
                            </div>
                            <div style="font-size:0.88rem;color:var(--text-muted);margin-bottom:14px;">
                                📍 <?= htmlspecialchars($place) ?>
                                <?php if (!empty($p['created_at'])): ?>&nbsp;·&nbsp; <?= date('d M Y, h:i A', strtotime($p['created_at'])) ?><?php endif; ?>
                            </div>
                            <a href="analyze.php?id=<?= $p['id'] ?>" style="display:inline-flex;align-items:center;gap:8px;padding:10px 20px;background:var(--primary);color:#fff;border-radius:8px;font-size:0.92rem;font-weight:600;text-decoration:none;">
                                🔍 Analyze Prescription
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- COMPLETED -->
            <?php if (!empty($completed)): ?>
            <div class="section-card">
                <div class="section-header">
                    <span class="section-title">✅ Completed Prescriptions</span>
                    <span class="badge badge-completed"><?= count($completed) ?> done</span>
                </div>
                <div class="section-body">
                    <?php foreach ($completed as $p): ?>
                    <div class="prescription-card" style="opacity:0.78;">
                        <div class="prescription-thumb">
                            <?php if (!empty($p['file_path'])): ?>
                            <img src="<?= htmlspecialchars($p['file_path']) ?>" alt="Rx" onerror="this.parentElement.innerHTML='📄'">
                            <?php else: ?>📄<?php endif; ?>
                        </div>
                        <div style="flex:1;">
                            <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;">
                                <div style="font-weight:700;font-size:1rem;"><?= htmlspecialchars($p['customer_name']) ?></div>
                                <span class="badge badge-completed">✔ Completed</span>
                            </div>
                            <div style="font-size:0.88rem;color:var(--text-muted);">📍 <?= htmlspecialchars($place) ?><?php if (!empty($p['created_at'])): ?> &nbsp;·&nbsp; <?= date('d M Y', strtotime($p['created_at'])) ?><?php endif; ?></div>
                            <div style="margin-top:8px;font-size:0.88rem;color:var(--success);font-weight:600;">✅ Medicines assigned — verified and processed</div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- REJECTED -->
            <?php if (!empty($rejected)): ?>
            <div class="section-card">
                <div class="section-header">
                    <span class="section-title">🚫 Rejected Prescriptions</span>
                    <span class="badge badge-danger"><?= count($rejected) ?></span>
                </div>
                <div class="section-body">
                    <?php foreach ($rejected as $p): ?>
                    <div class="prescription-card" style="opacity:0.72;border-left:3px solid var(--danger);">
                        <div class="prescription-thumb">
                            <?php if (!empty($p['file_path'])): ?>
                            <img src="<?= htmlspecialchars($p['file_path']) ?>" alt="Rx" onerror="this.parentElement.innerHTML='📄'">
                            <?php else: ?>📄<?php endif; ?>
                        </div>
                        <div style="flex:1;">
                            <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;">
                                <div style="font-weight:700;font-size:1rem;"><?= htmlspecialchars($p['customer_name']) ?></div>
                                <span class="badge badge-danger">❌ Rejected</span>
                            </div>
                            <div style="font-size:0.88rem;color:var(--danger);margin-top:4px;"><?= htmlspecialchars($p['rejection_reason'] ?? 'Verification failed') ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

        </main>
    </div>
</div>
</body>
</html>