<?php
include 'db.php';
$id = $_GET['id'];
$prescription = $conn->query("SELECT * FROM prescriptions WHERE id=$id")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Select Medicines — PharmaCare</title>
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
            <a href="pharmacist.php" class="nav-item"><span class="nav-icon">⬅️</span> Dashboard</a>
            <a href="notifications.php" class="nav-item"><span class="nav-icon">🔔</span> Notifications</a>
        </nav>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <span class="topbar-title">✅ Assign Medicines to Customer</span>
        </header>

        <main class="content-area">

            <?php if ($prescription): ?>
            <div class="alert alert-info" style="margin-bottom:20px;">
                👤 Assigning medicines for: <strong><?= htmlspecialchars($prescription['customer_name']) ?></strong>
            </div>
            <?php endif; ?>

            <div class="section-card">
                <div class="section-header">
                    <span class="section-title">💊 Select Medicines & Quantities</span>
                </div>
                <div class="section-body">
                    <form action="save_order.php" method="POST">
                        <input type="hidden" name="prescription_id" value="<?= $id ?>">

                        <?php
                        $result = $conn->query("SELECT * FROM medicines ORDER BY name ASC");
                        if ($result && $result->num_rows > 0):
                        ?>
                        <div class="medicine-grid" style="margin-bottom:24px;">
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <div class="medicine-card" style="cursor:default;">
                                <div style="font-size:18px;margin-bottom:6px;">💊</div>
                                <div class="medicine-card-name"><?= htmlspecialchars($row['name']) ?></div>
                                <div class="medicine-card-price">₹<?= $row['price'] ?></div>
                                <div class="medicine-card-stock">Stock: <?= $row['quantity'] ?></div>

                                <input type="hidden" name="med_name[]" value="<?= htmlspecialchars($row['name']) ?>">

                                <div style="display:flex;align-items:center;gap:8px;margin-top:12px;">
                                    <button type="button" onclick="dec(this)"
                                            style="width:30px;height:30px;padding:0;background:var(--bg);color:var(--text);border:1px solid var(--border);border-radius:6px;font-size:1rem;">−</button>
                                    <input type="number" name="qty[]" value="0" min="0" max="<?= $row['quantity'] ?>"
                                           style="width:54px;text-align:center;padding:5px;margin:0;font-weight:600;">
                                    <button type="button" onclick="inc(this)"
                                            style="width:30px;height:30px;padding:0;background:var(--bg);color:var(--text);border:1px solid var(--border);border-radius:6px;font-size:1rem;">+</button>
                                </div>
                            </div>
                        <?php endwhile; ?>
                        </div>
                        <?php else: ?>
                        <div class="empty-state"><div class="empty-state-icon">💊</div><div class="empty-state-text">No medicines available</div></div>
                        <?php endif; ?>

                        <button type="submit">✅ Confirm & Assign Medicines</button>
                    </form>
                </div>
            </div>

        </main>
    </div>
</div>

<script>
function inc(btn) {
    const input = btn.previousElementSibling;
    const max = parseInt(input.max);
    if (parseInt(input.value) < max) {
        input.value = parseInt(input.value || 0) + 1;
    } else {
        alert('Stock limit reached (' + max + ')');
    }
}
function dec(btn) {
    const input = btn.nextElementSibling;
    if (parseInt(input.value) > 0) {
        input.value = parseInt(input.value) - 1;
    }
}
</script>

</body>
</html>