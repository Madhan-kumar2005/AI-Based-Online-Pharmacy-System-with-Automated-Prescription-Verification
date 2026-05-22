<?php
session_start();
include 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'customer') {
    header("Location: index.html");
    exit();
}

$username = $_SESSION['username'];

// Calculate total from active orders
$result = $conn->query("SELECT * FROM orders WHERE customer_name='$username' AND status='active'");
$total = 0;
$orderRows = [];

while ($row = $result->fetch_assoc()) {
    $priceRes = $conn->query("SELECT price FROM medicines WHERE name='" . $conn->real_escape_string($row['medicine_name']) . "'")->fetch_assoc();
    $price = $priceRes ? $priceRes['price'] : 0;
    $row['unit_price'] = $price;
    $row['line_total'] = $price * $row['quantity'];
    $total += $row['line_total'];
    $orderRows[] = $row;
}

if (empty($orderRows)) {
    header("Location: customer.php");
    exit();
}

// Create bill
$conn->query("INSERT INTO bills (customer_name, total_amount) VALUES ('$username', '$total')");
$bill_id = $conn->insert_id;

// Insert bill items and reduce stock
foreach ($orderRows as $row) {
    $medName = $conn->real_escape_string($row['medicine_name']);
    $conn->query("UPDATE medicines SET quantity = quantity - " . $row['quantity'] . " WHERE name='$medName'");
    $conn->query("INSERT INTO bill_items (bill_id, medicine_name, quantity, price)
                  VALUES ('$bill_id', '$medName', '" . $row['quantity'] . "', '" . $row['unit_price'] . "')");
}

// Freeze orders to 'purchased'
$conn->query("UPDATE orders SET status='purchased' WHERE customer_name='$username' AND status='active'");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Successful — PharmaCare</title>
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
            <div class="sidebar-avatar"><?= strtoupper(substr($username, 0, 1)) ?></div>
            <div>
                <div class="sidebar-user-name"><?= htmlspecialchars($username) ?></div>
                <div class="sidebar-user-role">Customer</div>
            </div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-label">Navigation</div>
            <a href="customer.php" class="nav-item"><span class="nav-icon">💊</span> Dashboard</a>
            <a href="bill_history.php" class="nav-item active"><span class="nav-icon">🧾</span> Bill History</a>
            <a href="profile.php" class="nav-item"><span class="nav-icon">👤</span> Profile</a>
        </nav>
        <div class="sidebar-footer">
            <a href="index.html" class="nav-item" style="color:var(--danger);"><span class="nav-icon">🚪</span> Logout</a>
        </div>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <span class="topbar-title">Purchase Confirmed</span>
        </header>

        <main class="content-area">
            <div style="max-width:580px;margin:0 auto;">

                <!-- Success Banner -->
                <div style="background:linear-gradient(135deg,var(--primary),var(--primary-light));border-radius:var(--radius);padding:30px;text-align:center;color:#fff;margin-bottom:22px;">
                    <div style="font-size:3rem;margin-bottom:10px;">🎉</div>
                    <h2 style="font-family:'Sora',sans-serif;font-size:1.5rem;margin-bottom:6px;">Purchase Successful!</h2>
                    <p style="opacity:0.85;font-size:0.9rem;">Your order has been confirmed and bill generated</p>
                    <div style="margin-top:18px;background:rgba(255,255,255,0.15);border-radius:10px;padding:14px 20px;display:inline-block;">
                        <div style="font-size:0.78rem;opacity:0.8;margin-bottom:2px;">Total Paid</div>
                        <div style="font-family:'Sora',sans-serif;font-size:2rem;font-weight:700;">₹<?= $total ?></div>
                    </div>
                </div>

                <!-- Order Summary -->
                <div class="section-card" style="margin-bottom:18px;">
                    <div class="section-header">
                        <span class="section-title">🛒 Order Summary — Bill #<?= $bill_id ?></span>
                    </div>
                    <div class="section-body">
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr><th>Medicine</th><th>Qty</th><th>Unit Price</th><th>Total</th></tr>
                                </thead>
                                <tbody>
                                <?php foreach ($orderRows as $row): ?>
                                <tr>
                                    <td style="font-weight:500;"><?= htmlspecialchars($row['medicine_name']) ?></td>
                                    <td><?= $row['quantity'] ?></td>
                                    <td>₹<?= $row['unit_price'] ?></td>
                                    <td><strong>₹<?= $row['line_total'] ?></strong></td>
                                </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div style="margin-top:16px;padding:14px 16px;background:var(--primary-glow);border-radius:var(--radius-sm);display:flex;justify-content:space-between;align-items:center;">
                            <span style="font-weight:600;">Grand Total</span>
                            <span style="font-family:'Sora',sans-serif;font-size:1.3rem;font-weight:700;color:var(--primary);">₹<?= $total ?></span>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div style="display:flex;gap:12px;">
                    <a href="view_bill.php?id=<?= $bill_id ?>"
                       style="flex:1;display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:12px 22px;background:var(--primary);color:#fff;border-radius:8px;font-weight:600;text-decoration:none;">
                        🧾 View Full Bill
                    </a>
                    <a href="customer.php"
                       style="flex:1;display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:12px 22px;background:var(--bg);color:var(--text);border:1px solid var(--border);border-radius:8px;font-weight:600;text-decoration:none;">
                        ⬅️ Back to Dashboard
                    </a>
                </div>

            </div>
        </main>
    </div>
</div>

</body>
</html>