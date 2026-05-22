<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'pharmacist') {
    header("Location: index.html");
    exit();
}

// ── First-login guard: force password change before using dashboard ──
if (!empty($_SESSION['pharmacist_first_login'])) {
    header("Location: pharmacist_profile.php?first_login=1");
    exit();
}

$pharmacist = $_SESSION['pharmacist_name'];
$initial    = strtoupper(substr($pharmacist, 0, 1));
include 'db.php';

// ── Welcome flash after password change ──
$showWelcome = isset($_GET['welcome']);

// ── Counts for topbar ────────────────────────────────────────
$pendingRx   = $conn->query("SELECT COUNT(*) AS c FROM prescriptions WHERE status='pending'")->fetch_assoc()['c'];
$lowStockRes = $conn->query("SELECT COUNT(*) AS c FROM medicines WHERE quantity > 0 AND quantity <= 10")->fetch_assoc()['c'];
$outOfStock  = $conn->query("SELECT COUNT(*) AS c FROM medicines WHERE quantity = 0")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pharmacist Dashboard — PharmaCare</title>
    <link rel="stylesheet" href="style.css">
    <style>
    .nav-dot {
        width:8px; height:8px; border-radius:50%; background:var(--warning);
        margin-left:auto; flex-shrink:0; animation:dotBlink 1.6s ease-in-out infinite;
    }
    @keyframes dotBlink { 0%,100%{opacity:1;} 50%{opacity:0.3;} }
    .welcome-toast {
        position:fixed; bottom:24px; right:24px; z-index:9999;
        background:var(--success); color:#fff; border-radius:12px;
        padding:14px 22px; box-shadow:0 8px 28px rgba(45,157,94,0.35);
        font-weight:600; font-size:0.95rem; display:flex; align-items:center; gap:10px;
        animation:slideUp 0.4s cubic-bezier(0.34,1.56,0.64,1);
    }
    @keyframes slideUp { from{opacity:0;transform:translateY(30px);} to{opacity:1;transform:translateY(0);} }
    </style>
</head>
<body>

<?php if ($showWelcome): ?>
<div class="welcome-toast" id="welcome-toast">
    🎉 Password changed! Welcome to PharmaCare.
</div>
<script>setTimeout(()=>{const t=document.getElementById('welcome-toast');if(t)t.style.opacity='0';},4000);</script>
<?php endif; ?>

<div class="app-shell">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="sidebar-brand-icon">💊</div>
            <div>
                <div class="sidebar-brand-name">PharmaCare AI</div>
                <div class="sidebar-brand-sub">Pharmacist Portal</div>
            </div>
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
            <a href="#" class="nav-item active" onclick="showTab('medicines');setActive(this);return false;">
                <span class="nav-icon">💊</span> Medicines
                <?php if ($lowStockRes > 0 || $outOfStock > 0): ?>
                <span class="nav-dot"></span>
                <?php endif; ?>
            </a>
            <a href="#" class="nav-item" onclick="showTab('add');setActive(this);return false;">
                <span class="nav-icon">➕</span> Add Medicine
            </a>
            <div class="nav-label">Prescriptions</div>
            <a href="notifications.php" class="nav-item">
                <span class="nav-icon">🔔</span> Notifications
                <?php if ($pendingRx > 0): ?>
                <span class="nav-dot"></span>
                <?php endif; ?>
            </a>
        </nav>
        <div class="sidebar-nav" style="padding-top:0;">
            <div class="nav-label">Account</div>
            <a href="pharmacist_profile.php" class="nav-item">
                <span class="nav-icon">👤</span> My Profile
            </a>
        </div>
        <div class="sidebar-footer">
            <a href="logout.php" class="nav-item" style="color:var(--danger);">
                <span class="nav-icon">🚪</span> Logout
            </a>
        </div>
    </aside>

    <!-- MAIN -->
    <div class="main-area">
        <header class="topbar">
            <span class="topbar-title" id="page-title">Medicine Inventory</span>
            <div class="topbar-actions">
                <?php if ($pendingRx > 0): ?>
                <a href="notifications.php"
                   style="display:inline-flex;align-items:center;gap:7px;padding:8px 16px;background:var(--warning);color:#fff;border-radius:8px;font-size:0.85rem;font-weight:600;text-decoration:none;">
                    🔔 <?= $pendingRx ?> Pending Rx
                </a>
                <?php else: ?>
                <a href="notifications.php"
                   style="display:inline-flex;align-items:center;gap:7px;padding:8px 16px;background:var(--primary);color:#fff;border-radius:8px;font-size:0.85rem;font-weight:600;text-decoration:none;">
                    🔔 Notifications
                </a>
                <?php endif; ?>
            </div>
        </header>

        <main class="content-area">

            <!-- ═══ MEDICINES TAB ═══ -->
            <div id="tab-medicines" class="tab-pane active">

                <!-- Stats row -->
                <div class="stats-row" style="margin-bottom:20px;">
                    <?php
                    $totalMeds  = $conn->query("SELECT COUNT(*) AS c FROM medicines")->fetch_assoc()['c'];
                    $inStock    = $conn->query("SELECT COUNT(*) AS c FROM medicines WHERE quantity > 10")->fetch_assoc()['c'];
                    ?>
                    <div class="stat-card">
                        <div class="stat-icon teal">💊</div>
                        <div><div class="stat-value"><?= $totalMeds ?></div><div class="stat-label">Total Medicines</div></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon green">✅</div>
                        <div><div class="stat-value"><?= $inStock ?></div><div class="stat-label">Well Stocked</div></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon orange">⚠️</div>
                        <div><div class="stat-value" style="color:var(--warning)"><?= $lowStockRes ?></div><div class="stat-label">Low Stock (≤10)</div></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon red">❌</div>
                        <div><div class="stat-value" style="color:var(--danger)"><?= $outOfStock ?></div><div class="stat-label">Out of Stock</div></div>
                    </div>
                </div>

                <?php if ($outOfStock > 0): ?>
                <div class="lowstock-banner">
                    ❌ <strong><?= $outOfStock ?> medicine<?= $outOfStock>1?'s':'' ?></strong> are out of stock — please restock soon.
                </div>
                <?php endif; ?>
                <?php if ($lowStockRes > 0): ?>
                <div class="lowstock-banner" style="margin-top:<?= $outOfStock > 0 ? '8px' : '0' ?>;">
                    ⚠ <strong><?= $lowStockRes ?> medicine<?= $lowStockRes>1?'s':'' ?></strong> running low (10 units or fewer remaining).
                </div>
                <?php endif; ?>

                <div class="section-card">
                    <div class="section-header">
                        <span class="section-title">💊 Medicine Inventory</span>
                        <button onclick="showTab('add');setActiveByName('add')"
                                style="width:auto;padding:7px 16px;font-size:0.84rem;background:var(--primary);color:#fff;">
                            ➕ Add Medicine
                        </button>
                    </div>
                    <div class="section-body">
                        <?php
                        $result = $conn->query("SELECT * FROM medicines ORDER BY quantity ASC, name ASC");
                        if ($result && $result->num_rows > 0):
                        ?>
                        <div class="medicine-grid">
                        <?php while ($row = $result->fetch_assoc()):
                            $cardClass = '';
                            if ($row['quantity'] == 0)      $cardClass = 'out-of-stock';
                            elseif ($row['quantity'] <= 10) $cardClass = 'low-stock';
                        ?>
                            <div class="medicine-card <?= $cardClass ?>"
                                 onclick="window.location='edit_medicine.php?id=<?= $row['id'] ?>'">
                                <div style="font-size:22px;margin-bottom:8px;">💊</div>
                                <div class="medicine-card-name"><?= htmlspecialchars($row['name']) ?></div>
                                <div class="medicine-card-price">₹<?= $row['price'] ?></div>
                                <div class="medicine-card-stock" style="margin-top:6px;">
                                    <?php if ($row['quantity'] == 0): ?>
                                        <span class="badge badge-danger">Out of Stock</span>
                                    <?php elseif ($row['quantity'] <= 10): ?>
                                        <span class="badge badge-lowstock">⚠ Low: <?= $row['quantity'] ?> left</span>
                                    <?php else: ?>
                                        <span class="badge badge-active">In Stock: <?= $row['quantity'] ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($row['age_restriction'])): ?>
                                <div style="margin-top:5px;font-size:0.76rem;color:var(--text-muted);">Age: <?= htmlspecialchars($row['age_restriction']) ?></div>
                                <?php endif; ?>
                                <div style="margin-top:10px;font-size:0.78rem;color:var(--primary);font-weight:500;">✏️ Click to edit</div>
                            </div>
                        <?php endwhile; ?>
                        </div>
                        <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">💊</div>
                            <div class="empty-state-text">No medicines yet. Add your first medicine.</div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- ═══ ADD MEDICINE TAB ═══ -->
            <div id="tab-add" class="tab-pane">
                <div class="section-card">
                    <div class="section-header"><span class="section-title">➕ Add New Medicine</span></div>
                    <div class="section-body">
                        <form action="add_medicine.php" method="POST" style="max-width:560px;">
                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                                <div class="form-group"><label>Medicine Name</label>
                                    <input type="text" name="name" placeholder="e.g. Paracetamol" required>
                                </div>
                                <div class="form-group"><label>Quantity (units)</label>
                                    <input type="number" name="quantity" placeholder="e.g. 100" min="0" required>
                                </div>
                                <div class="form-group"><label>Price per Tablet (₹)</label>
                                    <input type="number" step="0.01" name="price" placeholder="e.g. 5.50" min="0" required>
                                </div>
                                <div class="form-group"><label>Age Restriction</label>
                                    <input type="text" name="age_restriction" placeholder="e.g. 18+ or None">
                                </div>
                                <div class="form-group" style="grid-column:1/-1;"><label>Usage Time</label>
                                    <input type="text" name="usage_time" placeholder="e.g. Morning / Night / After meals">
                                </div>
                                <div class="form-group" style="grid-column:1/-1;"><label>Side Effects</label>
                                    <textarea name="side_effects" placeholder="Describe any known side effects…"></textarea>
                                </div>
                            </div>
                            <div style="margin-top:8px;"><button type="submit">Add Medicine to Inventory</button></div>
                        </form>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>

<script>
function showTab(name) {
    document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
    const el = document.getElementById('tab-' + name);
    if (el) el.classList.add('active');
    const titles = { medicines: 'Medicine Inventory', add: 'Add New Medicine' };
    document.getElementById('page-title').textContent = titles[name] || name;
}
function setActive(el) {
    document.querySelectorAll('.nav-item').forEach(i => i.classList.remove('active'));
    el.classList.add('active');
}
function setActiveByName(name) {
    document.querySelectorAll('.nav-item').forEach(item => {
        item.classList.remove('active');
        const oc = item.getAttribute('onclick') || '';
        if (oc.includes("'" + name + "'")) item.classList.add('active');
    });
}
</script>

</body>
</html>