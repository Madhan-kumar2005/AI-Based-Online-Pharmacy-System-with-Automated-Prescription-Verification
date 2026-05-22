<?php
include 'db.php';
$id = $_GET['id'];
$bill = $conn->query("SELECT * FROM bills WHERE id=$id")->fetch_assoc();
$items = $conn->query("SELECT * FROM bill_items WHERE bill_id=$id");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bill Receipt — PharmaCare</title>
    <link rel="stylesheet" href="style.css">
    <style>
    @media print { .no-print { display:none; } .main-area { margin-left:0; } .sidebar { display:none; } }
    </style>
</head>
<body>

<div class="app-shell">
    <aside class="sidebar no-print">
        <div class="sidebar-brand">
            <div class="sidebar-brand-icon">💊</div>
            <div>
                <div class="sidebar-brand-name">PharmaCare AI</div>
                <div class="sidebar-brand-sub">Customer Portal</div>
            </div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-label">Navigation</div>
            <a href="customer.php" class="nav-item"><span class="nav-icon">⬅️</span> Dashboard</a>
            <a href="bill_history.php" class="nav-item"><span class="nav-icon">🧾</span> Bill History</a>
        </nav>
    </aside>

    <div class="main-area">
        <header class="topbar no-print">
            <span class="topbar-title">Bill Receipt #<?= $id ?></span>
            <div class="topbar-actions">
                <button onclick="window.print()" style="width:auto;background:var(--bg);color:var(--text);border:1px solid var(--border);padding:8px 16px;font-size:0.85rem;">
                    🖨️ Print Bill
                </button>
            </div>
        </header>

        <main class="content-area">
            <div style="max-width:620px;margin:0 auto;">

                <!-- Bill Header -->
                <div style="text-align:center;margin-bottom:24px;">
                    <div style="font-size:2rem;margin-bottom:6px;">💊</div>
                    <div style="font-family:'Sora',sans-serif;font-size:1.4rem;font-weight:700;color:var(--primary);">PharmaCare AI</div>
                    <div class="text-muted" style="font-size:0.85rem;">Official Purchase Receipt</div>
                </div>

                <div class="section-card">
                    <div class="section-header">
                        <span class="section-title">🧾 Bill #<?= $id ?></span>
                        <span class="text-muted" style="font-size:0.82rem;"><?= $bill['date'] ?? date('Y-m-d') ?></span>
                    </div>
                    <div class="section-body">
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr><th>Medicine</th><th>Qty</th><th>Unit Price</th><th>Total</th></tr>
                                </thead>
                                <tbody>
                                <?php while ($row = $items->fetch_assoc()):
                                    $total = $row['quantity'] * $row['price'];
                                ?>
                                    <tr>
                                        <td><?= htmlspecialchars($row['medicine_name']) ?></td>
                                        <td><?= $row['quantity'] ?></td>
                                        <td>₹<?= $row['price'] ?></td>
                                        <td><strong>₹<?= $total ?></strong></td>
                                    </tr>
                                <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>

                        <div style="margin-top:20px;padding:16px;background:var(--primary-glow);border-radius:var(--radius-sm);display:flex;justify-content:space-between;align-items:center;">
                            <span style="font-weight:600;font-size:1rem;">Grand Total</span>
                            <span style="font-family:'Sora',sans-serif;font-size:1.5rem;font-weight:700;color:var(--primary);">₹<?= $bill['total_amount'] ?></span>
                        </div>

                        <div style="margin-top:16px;text-align:center;" class="text-muted">
                            Thank you for choosing PharmaCare AI 💊
                        </div>
                    </div>
                </div>

            </div>
        </main>
    </div>
</div>

</body>
</html>