<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'customer') {
    header("Location: index.html");
    exit();
}
include 'db.php';
$username = $_SESSION['username'];
$initial  = strtoupper(substr($username, 0, 1));

// Fetch medicines
$medQuery = $conn->query("SELECT * FROM medicines WHERE quantity > 0 ORDER BY name ASC");
$allMeds  = [];
while ($m = $medQuery->fetch_assoc()) $allMeds[] = $m;
$medsJson = json_encode($allMeds, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT);

// Count unread notifications
$safeUser  = $conn->real_escape_string($username);
$unreadRes = $conn->query("SELECT COUNT(*) AS c FROM customer_notifications WHERE customer_name='$safeUser' AND is_read=0");
$unreadCount = $unreadRes ? $unreadRes->fetch_assoc()['c'] : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard — PharmaCare</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<!-- ===== MEDICINE MODAL ===== -->
<div class="modal-overlay" id="med-modal">
    <div class="modal-box">
        <div class="modal-header">
            <div class="modal-title" id="modal-med-name">Medicine Name</div>
            <button class="modal-close" onclick="closeModal()">✕</button>
        </div>
        <div class="modal-body">
            <div style="margin-bottom:18px;">
                <div style="font-size:0.78rem;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;color:var(--text-muted);margin-bottom:10px;">🌐 View in Language</div>
                <div class="lang-selector">
                    <button class="lang-btn active" onclick="setLang('en', this)">English</button>
                    <button class="lang-btn" onclick="setLang('ta', this)">தமிழ்</button>
                    <button class="lang-btn" onclick="setLang('hi', this)">हिंदी</button>
                    <button class="lang-btn" onclick="setLang('ml', this)">മലയാളം</button>
                    <button class="lang-btn" onclick="setLang('te', this)">తెలుగు</button>
                    <button class="lang-btn" onclick="setLang('kn', this)">ಕನ್ನಡ</button>
                </div>
            </div>
            <div style="margin-bottom:18px;display:flex;align-items:center;gap:10px;">
                <div style="font-size:1.5rem;font-weight:700;color:var(--primary);font-family:'Sora',sans-serif;" id="modal-price">₹0</div>
                <span class="badge badge-active" id="modal-usage-badge"></span>
            </div>
            <div class="med-detail-row">
                <div class="med-detail-item"><div class="med-detail-label">💊 Usage / When to Take</div><div class="med-detail-value" id="modal-usage">—</div></div>
                <div class="med-detail-item"><div class="med-detail-label">⚠️ Side Effects</div><div class="med-detail-value" id="modal-effects">—</div></div>
                <div class="med-detail-item"><div class="med-detail-label">👤 Age Restriction</div><div class="med-detail-value" id="modal-age">—</div></div>
            </div>
            <div style="margin-top:18px;" class="alert alert-info">
                ℹ️ This medicine can only be dispensed with a valid prescription verified by the pharmacist.
            </div>
        </div>
    </div>
</div>

<div class="app-shell">
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="sidebar-brand-icon">💊</div>
            <div><div class="sidebar-brand-name">PharmaCare AI</div><div class="sidebar-brand-sub">Customer Portal</div></div>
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
            <a href="#" class="nav-item active" onclick="showTab('medicines');setActive(this)">
                <span class="nav-icon">💊</span> Browse Medicines
            </a>
            <a href="#" class="nav-item" onclick="showTab('orders');setActive(this)">
                <span class="nav-icon">📋</span> My Orders
            </a>
            <a href="#" class="nav-item" onclick="showTab('notifications');setActive(this);markRead()">
                <span class="nav-icon">🔔</span> Notifications
                <?php if ($unreadCount > 0): ?>
                <span style="background:var(--danger);color:#fff;border-radius:99px;font-size:0.7rem;padding:1px 7px;margin-left:auto;"><?= $unreadCount ?></span>
                <?php endif; ?>
            </a>
            <div class="nav-label">Account</div>
            <a href="upload.php" class="nav-item"><span class="nav-icon">📤</span> Upload Prescription</a>
            <a href="bill_history.php" class="nav-item"><span class="nav-icon">🧾</span> Bill History</a>
            <a href="profile.php" class="nav-item"><span class="nav-icon">👤</span> My Profile</a>
        </nav>
        <div class="sidebar-footer">
            <a href="index.html" class="nav-item" style="color:var(--danger);"><span class="nav-icon">🚪</span> Logout</a>
        </div>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <span class="topbar-title" id="page-title">Browse Medicines</span>
            <div class="topbar-actions">
                <a href="upload.php" style="display:inline-flex;align-items:center;gap:8px;padding:9px 18px;background:var(--primary);color:#fff;border-radius:9px;font-size:0.92rem;font-weight:600;text-decoration:none;">
                    📤 Upload Prescription
                </a>
                <!-- Notification bell shortcut -->
                <button onclick="showTab('notifications');setActiveByName('notifications');markRead()"
                        style="width:auto;padding:9px 14px;background:var(--bg);color:var(--text);border:1px solid var(--border);position:relative;">
                    🔔<?php if ($unreadCount > 0): ?><span style="position:absolute;top:4px;right:4px;width:10px;height:10px;background:var(--danger);border-radius:50%;display:block;"></span><?php endif; ?>
                </button>
            </div>
        </header>

        <main class="content-area">

            <?php if (isset($_GET['msg'])): ?>
            <div class="timer-banner" id="timer-banner">
                <div>
                    <div style="font-weight:700;margin-bottom:3px;font-size:1rem;">✅ Prescription Uploaded Successfully</div>
                    <div style="font-size:0.88rem;opacity:0.85;">A pharmacist in your area will verify it shortly</div>
                </div>
                <div style="display:flex;align-items:center;gap:16px;">
                    <div>
                        <div style="font-size:0.75rem;opacity:0.8;margin-bottom:2px;">Estimated wait</div>
                        <div class="timer-count" id="timer-display">5:00</div>
                    </div>
                    <button onclick="cancelPrescription()" style="width:auto;background:rgba(255,255,255,0.2);color:#fff;padding:8px 16px;font-size:0.88rem;">✕ Cancel</button>
                </div>
            </div>
            <?php endif; ?>

            <!-- ====== MEDICINES TAB ====== -->
            <div id="tab-medicines" class="tab-pane active">
                <div class="search-wrap">
                    <input type="text" id="med-search" placeholder="🔍  Search medicines by name…" oninput="filterMedicines(this.value)">
                </div>
                <div id="no-results" style="display:none;" class="empty-state">
                    <div class="empty-state-icon">🔍</div>
                    <div class="empty-state-text">No medicines found matching your search</div>
                </div>
                <?php if (empty($allMeds)): ?>
                <div class="empty-state"><div class="empty-state-icon">💊</div><div class="empty-state-text">No medicines available right now</div></div>
                <?php else: ?>
                <div class="medicine-grid" id="medicine-grid">
                    <?php foreach ($allMeds as $row): ?>
                    <div class="medicine-card"
                         data-name="<?= strtolower(htmlspecialchars($row['name'])) ?>"
                         onclick="openMedicineModal(<?= $row['id'] ?>)">
                        <div style="font-size:24px;margin-bottom:10px;">💊</div>
                        <div class="medicine-card-name"><?= htmlspecialchars($row['name']) ?></div>
                        <div class="medicine-card-price">₹<?= number_format($row['price'], 2) ?></div>
                        <?php if (!empty($row['usage_time'])): ?>
                        <div style="margin-top:8px;"><span class="badge badge-active"><?= htmlspecialchars($row['usage_time']) ?></span></div>
                        <?php endif; ?>
                        <div style="margin-top:10px;font-size:0.84rem;color:var(--primary);font-weight:500;">Tap for details &amp; translations →</div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- ====== ORDERS TAB ====== -->
            <div id="tab-orders" class="tab-pane">
                <div class="section-card">
                    <div class="section-header"><span class="section-title">📋 My Approved Orders</span></div>
                    <div class="section-body">
                        <?php
                        $result   = $conn->query("SELECT * FROM orders WHERE customer_name='$safeUser' ORDER BY id DESC");
                        $rows     = [];
                        $hasActive = false;
                        if ($result) {
                            while ($r = $result->fetch_assoc()) {
                                $rows[] = $r;
                                if ($r['status'] === 'active') $hasActive = true;
                            }
                        }
                        ?>
                        <?php if (empty($rows)): ?>
                        <div class="empty-state"><div class="empty-state-icon">📋</div><div class="empty-state-text">No orders yet. Upload a prescription to get started.</div></div>
                        <?php else: ?>
                        <div class="table-wrap">
                            <table>
                                <thead><tr><th>Medicine</th><th>Qty</th><th>Status</th><th>Actions</th></tr></thead>
                                <tbody>
                                <?php foreach ($rows as $r): ?>
                                <tr>
                                    <td style="font-weight:600;">💊 <?= htmlspecialchars($r['medicine_name']) ?></td>
                                    <td><?= $r['quantity'] ?></td>
                                    <td><span class="badge <?= $r['status']==='active'?'badge-active':'badge-purchased' ?>"><?= $r['status']==='active'?'Active':'Purchased' ?></span></td>
                                    <td>
                                        <?php if ($r['status']==='active'): ?>
                                        <div style="display:flex;gap:8px;">
                                            <a href="decrease_qty.php?id=<?= $r['id'] ?>" style="display:inline-flex;align-items:center;padding:6px 13px;background:var(--bg);border:1px solid var(--border);border-radius:7px;font-size:0.88rem;font-weight:600;color:var(--text);text-decoration:none;">− Qty</a>
                                            <a href="cancel_order.php?id=<?= $r['id'] ?>" onclick="return confirm('Cancel this order?')" style="display:inline-flex;align-items:center;padding:6px 13px;background:rgba(229,62,62,0.08);border:1px solid rgba(229,62,62,0.2);border-radius:7px;font-size:0.88rem;font-weight:600;color:var(--danger);text-decoration:none;">✕ Cancel</a>
                                        </div>
                                        <?php else: ?><span style="color:var(--text-muted);font-size:0.88rem;">✔ Done</span><?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php if ($hasActive): ?>
                        <div style="margin-top:22px;">
                            <a href="purchase.php" style="display:inline-flex;align-items:center;gap:10px;padding:13px 26px;background:var(--primary);color:#fff;border-radius:10px;font-weight:600;font-size:1rem;text-decoration:none;">
                                🛒 Purchase All Active Medicines
                            </a>
                        </div>
                        <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- ====== NOTIFICATIONS TAB ====== -->
            <div id="tab-notifications" class="tab-pane">

                <!-- System notifications (rejections, updates) -->
                <?php
                $notifs = $conn->query("SELECT * FROM customer_notifications WHERE customer_name='$safeUser' ORDER BY created_at DESC");
                ?>
                <div class="section-card" style="margin-bottom:20px;">
                    <div class="section-header">
                        <span class="section-title">🔔 Notifications</span>
                        <?php if ($unreadCount > 0): ?>
                        <span class="badge badge-danger"><?= $unreadCount ?> unread</span>
                        <?php endif; ?>
                    </div>
                    <div class="section-body">
                        <?php if ($notifs && $notifs->num_rows > 0): ?>
                        <?php while ($n = $notifs->fetch_assoc()):
                            $alertClass = 'alert-info';
                            if ($n['type'] === 'danger')  $alertClass = 'alert-danger';
                            if ($n['type'] === 'success') $alertClass = 'alert-success';
                            if ($n['type'] === 'warning') $alertClass = 'alert-warning';
                        ?>
                        <div class="alert <?= $alertClass ?>" style="align-items:flex-start;flex-direction:column;gap:4px;<?= $n['is_read']?'opacity:0.7;':'' ?>">
                            <div style="font-size:0.95rem;line-height:1.6;"><?= htmlspecialchars($n['message']) ?></div>
                            <?php if (!empty($n['created_at'])): ?>
                            <div style="font-size:0.76rem;opacity:0.7;margin-top:4px;"><?= date('d M Y, h:i A', strtotime($n['created_at'])) ?></div>
                            <?php endif; ?>
                        </div>
                        <?php endwhile; ?>
                        <?php else: ?>
                        <div class="empty-state"><div class="empty-state-icon">📭</div><div class="empty-state-text">No notifications yet</div></div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Prescription History -->
                <?php
                $rxHistory = $conn->query("SELECT * FROM prescriptions WHERE customer_name='$safeUser' ORDER BY id DESC");
                ?>
                <div class="section-card">
                    <div class="section-header">
                        <span class="section-title">📄 Prescription History</span>
                    </div>
                    <div class="section-body">
                        <?php if ($rxHistory && $rxHistory->num_rows > 0): ?>
                        <div style="display:flex;flex-direction:column;gap:12px;">
                        <?php while ($rx = $rxHistory->fetch_assoc()):
                            $statusBadge = 'badge-pending'; $statusLabel = 'Pending';
                            if ($rx['status'] === 'processed') { $statusBadge = 'badge-active'; $statusLabel = '✅ Verified'; }
                            if ($rx['status'] === 'rejected')  { $statusBadge = 'badge-danger'; $statusLabel = '❌ Rejected'; }
                        ?>
                        <div style="padding:16px 20px;background:var(--bg);border-radius:var(--radius-sm);border:1px solid var(--border);display:flex;align-items:center;gap:16px;">
                            <div style="width:52px;height:42px;border-radius:8px;background:var(--surface);border:1px solid var(--border);display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0;overflow:hidden;">
                                <?php if (!empty($rx['file_path'])): ?>
                                <img src="<?= htmlspecialchars($rx['file_path']) ?>" style="width:100%;height:100%;object-fit:cover;" onerror="this.parentElement.innerHTML='📄'">
                                <?php else: ?>📄<?php endif; ?>
                            </div>
                            <div style="flex:1;">
                                <div style="display:flex;align-items:center;gap:10px;margin-bottom:4px;">
                                    <strong style="font-size:0.95rem;">Prescription Upload</strong>
                                    <span class="badge <?= $statusBadge ?>"><?= $statusLabel ?></span>
                                </div>
                                <?php if ($rx['status'] === 'rejected' && !empty($rx['rejection_reason'])): ?>
                                <div style="font-size:0.84rem;color:var(--danger);">Reason: <?= htmlspecialchars($rx['rejection_reason']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($rx['created_at'])): ?>
                                <div style="font-size:0.78rem;color:var(--text-muted);margin-top:3px;"><?= date('d M Y, h:i A', strtotime($rx['created_at'])) ?></div>
                                <?php endif; ?>
                            </div>
                            <a href="<?= htmlspecialchars($rx['file_path']) ?>" target="_blank"
                               style="font-size:0.84rem;color:var(--primary);font-weight:600;text-decoration:none;">👁️ View</a>
                        </div>
                        <?php endwhile; ?>
                        </div>
                        <?php else: ?>
                        <div class="empty-state"><div class="empty-state-icon">📄</div><div class="empty-state-text">No prescriptions uploaded yet</div></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>

<script>
// ===== Medicine data =====
const medicines = <?= $medsJson ?>;
const medMap = {};
medicines.forEach(m => { medMap[parseInt(m.id)] = m; });
let currentLang = 'en', currentMedId = null;
const translationCache = {};

function openMedicineModal(id) {
    currentMedId = id; currentLang = 'en';
    document.querySelectorAll('.lang-btn').forEach(b => b.classList.remove('active'));
    document.querySelector('.lang-btn').classList.add('active');
    const m = medMap[id]; if (!m) return;
    document.getElementById('modal-med-name').textContent  = m.name;
    document.getElementById('modal-price').textContent     = '₹' + parseFloat(m.price).toFixed(2);
    document.getElementById('modal-usage-badge').textContent = m.usage_time || '';
    fillModalDetails(m, 'en');
    document.getElementById('med-modal').classList.add('open');
    document.body.style.overflow = 'hidden';
}
function fillModalDetails(m, lang) {
    const usage   = m.usage_time       || 'Not specified';
    const effects = m.side_effects     || 'No known side effects listed';
    const age     = m.age_restriction  || 'Suitable for all ages';
    if (lang === 'en') {
        document.getElementById('modal-usage').textContent   = usage;
        document.getElementById('modal-effects').textContent = effects;
        document.getElementById('modal-age').textContent     = age;
        return;
    }
    [{ id:'modal-usage', text:usage }, { id:'modal-effects', text:effects }, { id:'modal-age', text:age }].forEach(f => {
        const el = document.getElementById(f.id);
        const ck = lang + '::' + f.text;
        if (translationCache[ck]) { el.textContent = translationCache[ck]; return; }
        el.innerHTML = '<span class="translating-pulse">Translating</span>';
        fetch('https://api.mymemory.translated.net/get?q=' + encodeURIComponent(f.text) + '&langpair=en|' + lang)
            .then(r => r.json())
            .then(data => {
                const t = data.responseData?.translatedText || f.text;
                translationCache[ck] = t;
                if (currentMedId === id && currentLang === lang) el.textContent = t;
            })
            .catch(() => { el.textContent = f.text; });
    });
}
function setLang(lang, btn) {
    currentLang = lang;
    document.querySelectorAll('.lang-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    const m = medMap[currentMedId]; if (m) fillModalDetails(m, lang);
}
function closeModal() {
    document.getElementById('med-modal').classList.remove('open');
    document.body.style.overflow = ''; currentMedId = null; currentLang = 'en';
}
document.getElementById('med-modal').addEventListener('click', e => { if (e.target === document.getElementById('med-modal')) closeModal(); });
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

// ===== Search =====
function filterMedicines(q) {
    q = q.toLowerCase().trim();
    const cards = document.querySelectorAll('#medicine-grid .medicine-card');
    let vis = 0;
    cards.forEach(c => { const show = !q || (c.getAttribute('data-name')||'').includes(q); c.style.display = show?'':'none'; if(show) vis++; });
    document.getElementById('no-results').style.display = (vis===0&&q) ? 'block' : 'none';
}

// ===== Tabs =====
function showTab(name) {
    document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
    const el = document.getElementById('tab-' + name);
    if (el) el.classList.add('active');
    const titles = { medicines:'Browse Medicines', orders:'My Orders', notifications:'Notifications' };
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

// Mark notifications as read (AJAX)
function markRead() {
    fetch('mark_notifications_read.php').catch(() => {});
    // Remove red badge from DOM immediately
    document.querySelectorAll('.sidebar .nav-item span[style*="background:var(--danger)"]').forEach(el => el.remove());
}

// ===== Cancel prescription =====
function cancelPrescription() {
    if (confirm('Are you sure you want to cancel this prescription upload?'))
        window.location = 'cancel_prescription.php';
}

// ===== Timer =====
const timerEl = document.getElementById('timer-display');
if (timerEl) {
    let time = 300;
    const t = setInterval(() => {
        const m = Math.floor(time/60), s = time%60;
        timerEl.textContent = m + ':' + String(s).padStart(2,'0');
        time--;
        if (time < 0) { clearInterval(t); timerEl.textContent = 'Verifying…'; }
    }, 1000);
}
</script>

</body>
</html>