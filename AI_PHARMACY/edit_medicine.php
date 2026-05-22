<?php
include 'db.php';
$id = $_GET['id'];
$result = $conn->query("SELECT * FROM medicines WHERE id=$id");
$row = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Medicine — PharmaCare</title>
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
            <a href="pharmacist.php" class="nav-item"><span class="nav-icon">⬅️</span> Back to Inventory</a>
            <a href="notifications.php" class="nav-item"><span class="nav-icon">🔔</span> Notifications</a>
        </nav>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <span class="topbar-title">✏️ Edit Medicine</span>
        </header>

        <main class="content-area">
            <div style="max-width:560px;">
                <div class="section-card">
                    <div class="section-header">
                        <span class="section-title">✏️ Edit: <?= htmlspecialchars($row['name']) ?></span>
                    </div>
                    <div class="section-body">
                        <form action="update_medicine.php" method="POST">
                            <input type="hidden" name="id" value="<?= $row['id'] ?>">

                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                                <div class="form-group">
                                    <label>Medicine Name</label>
                                    <input type="text" name="name" value="<?= htmlspecialchars($row['name']) ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Quantity (units)</label>
                                    <input type="number" name="quantity" value="<?= $row['quantity'] ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Price per Tablet (₹)</label>
                                    <input type="number" step="0.01" name="price" value="<?= $row['price'] ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Age Restriction</label>
                                    <input type="text" name="age_restriction" value="<?= htmlspecialchars($row['age_restriction'] ?? '') ?>">
                                </div>
                                <div class="form-group" style="grid-column:1/-1;">
                                    <label>Usage Time</label>
                                    <input type="text" name="usage_time" value="<?= htmlspecialchars($row['usage_time'] ?? '') ?>">
                                </div>
                                <div class="form-group" style="grid-column:1/-1;">
                                    <label>Side Effects</label>
                                    <textarea name="side_effects"><?= htmlspecialchars($row['side_effects'] ?? '') ?></textarea>
                                </div>
                            </div>

                            <div style="display:flex;gap:12px;margin-top:8px;">
                                <button type="submit">💾 Save Changes</button>
                                <a href="pharmacist.php" style="display:inline-flex;align-items:center;justify-content:center;padding:11px 22px;background:var(--bg);color:var(--text);border:1px solid var(--border);border-radius:8px;font-size:0.92rem;font-weight:600;text-decoration:none;flex:1;">
                                    Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

</body>
</html>