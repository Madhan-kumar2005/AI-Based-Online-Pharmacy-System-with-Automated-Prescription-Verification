<?php
session_start();
include 'db.php';
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'customer') {
    header("Location: index.html");
    exit();
}
$username = $_SESSION['username'];
$initial = strtoupper(substr($username, 0, 1));
$result = $conn->query("SELECT * FROM bills WHERE customer_name='$username' ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bill History — PharmaCare</title>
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
            <div class="nav-label">My Pharmacy</div>
            <a href="customer.php" class="nav-item"><span class="nav-icon">💊</span> Dashboard</a>
            <a href="upload.php" class="nav-item"><span class="nav-icon">📤</span> Upload Prescription</a>
            <a href="bill_history.php" class="nav-item active"><span class="nav-icon">🧾</span> Bill History</a>
            <a href="profile.php" class="nav-item"><span class="nav-icon">👤</span> My Profile</a>
        </nav>
        <div class="sidebar-footer">
            <a href="index.html" class="nav-item" style="color:var(--danger);"><span class="nav-icon">🚪</span> Logout</a>
        </div>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <span class="topbar-title">🧾 Bill History</span>
        </header>

        <main class="content-area">
            <div class="section-card">
                <div class="section-header">
                    <span class="section-title">🧾 Your Purchase History</span>
                </div>
                <div class="section-body">
                    <?php if ($result && $result->num_rows > 0): ?>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr><th>Bill #</th><th>Date</th><th>Amount</th><th>Action</th></tr>
                            </thead>
                            <tbody>
                            <?php while ($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td><strong>#<?= $row['id'] ?></strong></td>
                                    <td><?= $row['date'] ?? '—' ?></td>
                                    <td><strong style="color:var(--primary);">₹<?= $row['total_amount'] ?></strong></td>
                                    <td>
                                        <a href="view_bill.php?id=<?= $row['id'] ?>"
                                           style="display:inline-flex;align-items:center;gap:5px;padding:5px 13px;background:var(--primary-glow);color:var(--primary);border-radius:6px;font-size:0.82rem;font-weight:600;text-decoration:none;">
                                            👁️ View
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">🧾</div>
                        <div class="empty-state-text">No purchases yet</div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>

</body>
</html>