<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.html");
    exit();
}
include 'db.php';

$totalDoctors     = $conn->query("SELECT COUNT(*) AS c FROM doctors")->fetch_assoc()['c'];
$totalPharmacists = $conn->query("SELECT COUNT(*) AS c FROM pharmacists")->fetch_assoc()['c'];
$totalUsers       = $conn->query("SELECT COUNT(*) AS c FROM users")->fetch_assoc()['c'];
$pendingRx        = $conn->query("SELECT COUNT(*) AS c FROM prescriptions WHERE status='pending'")->fetch_assoc()['c'];

// ── Duplicate error flags — must be in query string (before #) ──
$dupError     = isset($_GET['err']) && $_GET['err'] === 'dup';
$dupNameError = isset($_GET['err']) && $_GET['err'] === 'dup_name';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — PharmaCare</title>
    <link rel="stylesheet" href="style.css">
    <style>
    .hospital-row { display:grid; grid-template-columns:1fr 1fr auto; gap:10px; align-items:end; margin-bottom:10px; }
    .remove-hospital-btn {
        width:36px; height:36px; background:rgba(229,62,62,0.1); color:var(--danger);
        border:1px solid rgba(229,62,62,0.3); border-radius:8px; cursor:pointer;
        font-size:16px; flex-shrink:0; padding:0; display:flex; align-items:center; justify-content:center;
    }
    .add-hospital-btn {
        display:inline-flex; align-items:center; gap:7px; padding:9px 18px;
        background:var(--primary-glow); color:var(--primary); border:1.5px solid var(--primary);
        border-radius:8px; cursor:pointer; font-size:0.9rem; font-weight:600; width:auto; margin-top:4px;
    }
    .action-btns { display:flex; gap:7px; }

    /* Custom confirmation modal */
    .confirm-overlay {
        display:none; position:fixed; inset:0; background:rgba(0,0,0,0.6);
        z-index:9999; align-items:center; justify-content:center;
        backdrop-filter:blur(4px);
    }
    .confirm-overlay.open { display:flex; }
    .confirm-box {
        background:var(--surface); border-radius:var(--radius); max-width:460px; width:94%;
        box-shadow:var(--shadow-lg); animation:modalIn 0.22s cubic-bezier(0.34,1.56,0.64,1);
        overflow:hidden;
    }
    @keyframes modalIn { from { opacity:0; transform:scale(0.88) translateY(20px); } to { opacity:1; transform:scale(1) translateY(0); } }
    .confirm-header { padding:20px 24px 0; }
    .confirm-icon { font-size:2.8rem; margin-bottom:10px; }
    .confirm-title { font-family:'Sora',sans-serif; font-size:1.2rem; font-weight:700; margin-bottom:6px; }
    .confirm-body { padding:8px 24px 20px; font-size:0.93rem; color:var(--text-muted); line-height:1.7; }
    .confirm-id-box {
        background:var(--bg); border:1.5px solid var(--border); border-radius:8px;
        padding:12px 16px; margin:12px 0; font-family:monospace;
        font-size:1.1rem; font-weight:700; color:var(--primary); letter-spacing:1px;
        text-align:center;
    }
    .confirm-warning {
        background:rgba(217,119,6,0.08); border:1px solid rgba(217,119,6,0.25);
        border-radius:8px; padding:10px 14px; font-size:0.82rem; color:#92400e;
        display:flex; align-items:flex-start; gap:8px; margin-top:10px;
    }
    .confirm-footer { padding:0 24px 24px; display:flex; gap:10px; }
    .confirm-cancel-btn {
        flex:1; padding:11px; background:var(--bg); color:var(--text);
        border:1px solid var(--border); border-radius:8px; cursor:pointer;
        font-size:0.95rem; font-weight:600;
    }
    .confirm-ok-btn {
        flex:1; padding:11px; background:var(--primary); color:#fff;
        border:none; border-radius:8px; cursor:pointer;
        font-size:0.95rem; font-weight:600;
    }
    .confirm-ok-btn:hover { background:var(--primary-light); }
    </style>
</head>
<body>

<!-- Custom Confirmation Modal -->
<div class="confirm-overlay" id="reg-confirm-modal">
    <div class="confirm-box">
        <div class="confirm-header">
            <div class="confirm-icon">🏥</div>
            <div class="confirm-title">Confirm Registration ID</div>
        </div>
        <div class="confirm-body">
            Please verify this is the correct Medical Council Registration ID:
            <div class="confirm-id-box" id="confirm-reg-display">—</div>
            <div class="confirm-warning">
                🔒 <div>This Registration ID is <strong>permanent</strong> and cannot be changed after saving. Make sure it is exactly correct before confirming.</div>
            </div>
        </div>
        <div class="confirm-footer">
            <button class="confirm-cancel-btn" onclick="closeConfirm()">✕ Go Back &amp; Check</button>
            <button class="confirm-ok-btn" onclick="submitDoctorForm()">✅ Yes, It's Correct</button>
        </div>
    </div>
</div>

<div class="app-shell">

    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="sidebar-brand-icon">💊</div>
            <div><div class="sidebar-brand-name">PharmaCare AI</div><div class="sidebar-brand-sub">Management System</div></div>
        </div>
        <div class="sidebar-user">
            <div class="sidebar-avatar">A</div>
            <div><div class="sidebar-user-name">Administrator</div><div class="sidebar-user-role">Super Admin</div></div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-label">Overview</div>
            <a href="#" class="nav-item active" onclick="showTab('dashboard');setActive(this);return false;"><span class="nav-icon">📊</span> Dashboard</a>
            <div class="nav-label">Manage</div>
            <a href="#" class="nav-item" onclick="showTab('doctors');setActive(this);return false;"><span class="nav-icon">👨‍⚕️</span> Doctors</a>
            <a href="#" class="nav-item" onclick="showTab('pharmacists');setActive(this);return false;"><span class="nav-icon">💼</span> Pharmacists</a>
            <div class="nav-label">Prescriptions</div>
            <a href="#" class="nav-item" onclick="showTab('prescriptions');setActive(this);return false;">
                <span class="nav-icon">📋</span> Prescriptions
                <?php if ($pendingRx > 0): ?><span style="background:var(--warning);color:#fff;border-radius:99px;font-size:0.7rem;padding:1px 7px;margin-left:auto;"><?= $pendingRx ?></span><?php endif; ?>
            </a>
        </nav>
        <div class="sidebar-footer">
            <a href="logout.php" class="nav-item" style="color:var(--danger);"><span class="nav-icon">🚪</span> Logout</a>
        </div>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <span class="topbar-title" id="page-title">Dashboard Overview</span>
        </header>

        <main class="content-area">

            <!-- DASHBOARD -->
            <div id="tab-dashboard" class="tab-pane active">
                <div class="stats-row">
                    <div class="stat-card"><div class="stat-icon teal">👨‍⚕️</div><div><div class="stat-value"><?= $totalDoctors ?></div><div class="stat-label">Doctors Registered</div></div></div>
                    <div class="stat-card"><div class="stat-icon green">💼</div><div><div class="stat-value"><?= $totalPharmacists ?></div><div class="stat-label">Pharmacists Active</div></div></div>
                    <div class="stat-card"><div class="stat-icon blue">👤</div><div><div class="stat-value"><?= $totalUsers ?></div><div class="stat-label">Registered Customers</div></div></div>
                    <div class="stat-card" onclick="showTab('prescriptions');setActiveByName('prescriptions')" style="cursor:pointer;">
                        <div class="stat-icon orange">📋</div>
                        <div><div class="stat-value" style="color:<?= $pendingRx > 0 ? 'var(--warning)' : 'inherit' ?>"><?= $pendingRx ?></div><div class="stat-label">Pending Prescriptions</div></div>
                    </div>
                </div>
                <div class="section-card">
                    <div class="section-header"><span class="section-title">⚡ Quick Actions</span></div>
                    <div class="section-body" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:14px;">
                        <button onclick="showTab('doctors');setActiveByName('doctors')" style="background:rgba(13,110,110,0.08);color:var(--primary);border:1.5px solid var(--border);">👨‍⚕️ Add New Doctor</button>
                        <button onclick="showTab('pharmacists');setActiveByName('pharmacists')" style="background:rgba(45,157,94,0.08);color:var(--success);border:1.5px solid var(--border);">💼 Add New Pharmacist</button>
                        <button onclick="showTab('prescriptions');setActiveByName('prescriptions')" style="background:rgba(217,119,6,0.08);color:var(--warning);border:1.5px solid var(--border);">📋 Prescriptions <?= $pendingRx > 0 ? "($pendingRx)" : '' ?></button>
                    </div>
                </div>
                <?php if ($pendingRx > 0): ?>
                <div class="alert alert-warning">⚠ <strong><?= $pendingRx ?> pending prescription<?= $pendingRx > 1 ? 's' : '' ?></strong> waiting for pharmacist review.</div>
                <?php else: ?>
                <div class="alert alert-success">✅ System is running normally. No pending prescriptions.</div>
                <?php endif; ?>
            </div>

            <!-- DOCTORS -->
            <div id="tab-doctors" class="tab-pane">

                <?php if ($dupError): ?>
                <div class="alert alert-danger" style="margin-bottom:16px;">
                    ❌ A doctor with that <strong>Registration ID</strong> already exists. Each doctor must have a unique Medical Council Registration ID.
                </div>
                <?php endif; ?>
                <?php if ($dupNameError): ?>
                <div class="alert alert-danger" style="margin-bottom:16px;">
                    ❌ A doctor with that <strong>name</strong> is already registered. Please check the existing records.
                </div>
                <?php endif; ?>

                <div class="section-card">
                    <div class="section-header"><span class="section-title">👨‍⚕️ Add New Doctor</span></div>
                    <div class="section-body">
                        <form action="add_doctor.php" method="POST" style="max-width:620px;" id="doctor-form">

                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                                <div class="form-group">
                                    <label>Doctor's Full Name</label>
                                    <input type="text" name="name" id="doc-name-input"
                                           placeholder="e.g. Rajesh Kumar (Dr. added automatically)" required>
                                    <div style="font-size:0.74rem;color:var(--text-muted);margin-top:3px;">
                                        You don't need to type "Dr." — it will be added automatically.
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Medical Council Registration ID</label>
                                    <input type="text" name="registration_id" id="reg-id-input"
                                           placeholder="e.g. TN-MCI-44821" required
                                           style="font-family:monospace;letter-spacing:0.5px;">
                                    <div style="font-size:0.74rem;color:var(--danger);margin-top:3px;font-weight:600;">
                                        ⚠ Permanent — cannot be edited after saving.
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Date of Birth</label>
                                    <input type="date" name="dob" required>
                                </div>
                            </div>

                            <div style="margin-top:8px;margin-bottom:16px;">
                                <div style="font-size:0.84rem;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;color:var(--text-muted);margin-bottom:12px;">
                                    🏥 Hospitals <span style="font-size:0.74rem;font-weight:400;text-transform:none;margin-left:6px;">(can work at multiple)</span>
                                </div>
                                <div id="hospitals-container">
                                    <div class="hospital-row" id="hrow-1">
                                        <div class="form-group" style="margin-bottom:0;">
                                            <label style="font-size:0.76rem;">Hospital Name</label>
                                            <input type="text" name="hospital_name[]" placeholder="e.g. Apollo Hospital" required>
                                        </div>
                                        <div class="form-group" style="margin-bottom:0;">
                                            <label style="font-size:0.76rem;">Place / City</label>
                                            <input type="text" name="hospital_place[]" placeholder="e.g. Chennai" required>
                                        </div>
                                        <div>
                                            <label style="font-size:0.76rem;opacity:0;">&nbsp;</label>
                                            <button type="button" class="remove-hospital-btn" onclick="removeHospital('hrow-1')" style="margin-top:2px;">✕</button>
                                        </div>
                                    </div>
                                </div>
                                <button type="button" class="add-hospital-btn" onclick="addHospital()">➕ Add Another Hospital</button>
                            </div>

                            <div style="margin-top:16px;">
                                <button type="button" onclick="openConfirm()">Register Doctor</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Doctors List -->
                <div class="section-card">
                    <div class="section-header">
                        <span class="section-title">📋 Registered Doctors</span>
                        <span class="badge badge-active"><?= $totalDoctors ?> total</span>
                    </div>
                    <div class="section-body">
                        <?php
                        $docs = $conn->query("SELECT * FROM doctors ORDER BY id DESC");
                        if ($docs && $docs->num_rows > 0):
                        ?>
                        <div class="table-wrap">
                            <table>
                                <thead><tr><th>Name</th><th>Registration ID</th><th>Date of Birth</th><th>Hospitals</th><th>Actions</th></tr></thead>
                                <tbody>
                                <?php while ($d = $docs->fetch_assoc()):
                                    $hres = $conn->query("SELECT hospital_name, place FROM doctor_hospitals WHERE doctor_id=" . intval($d['id']));
                                    $hospitals = [];
                                    if ($hres) while ($h = $hres->fetch_assoc())
                                        $hospitals[] = htmlspecialchars($h['hospital_name']) . ' (' . htmlspecialchars($h['place']) . ')';
                                ?>
                                <tr>
                                    <td style="font-weight:600;">👨‍⚕️ <?= htmlspecialchars($d['name']) ?></td>
                                    <td><code style="background:var(--bg);padding:3px 8px;border-radius:5px;font-size:0.84rem;letter-spacing:0.3px;"><?= htmlspecialchars($d['registration_id'] ?? '—') ?></code></td>
                                    <td><?= htmlspecialchars($d['dob'] ?? '—') ?></td>
                                    <td>
                                        <?php if (empty($hospitals)): ?>
                                        <span style="color:var(--text-muted);font-size:0.84rem;">—</span>
                                        <?php else: ?>
                                        <?php foreach ($hospitals as $h): ?><div style="font-size:0.84rem;margin-bottom:3px;">🏥 <?= $h ?></div><?php endforeach; ?>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-btns">
                                            <a href="edit_doctor.php?id=<?= $d['id'] ?>" style="display:inline-flex;align-items:center;gap:5px;padding:6px 13px;background:var(--primary-glow);color:var(--primary);border:1px solid rgba(13,110,110,0.25);border-radius:6px;font-size:0.82rem;font-weight:600;text-decoration:none;">✏️ Edit</a>
                                            <a href="delete_record.php?type=doctor&id=<?= $d['id'] ?>"
                                               onclick="return confirm('Delete <?= htmlspecialchars(addslashes($d['name'])) ?>?\n\nThis will also remove all hospital associations.\nThis cannot be undone.')"
                                               style="display:inline-flex;align-items:center;gap:5px;padding:6px 13px;background:rgba(229,62,62,0.08);color:var(--danger);border:1px solid rgba(229,62,62,0.2);border-radius:6px;font-size:0.82rem;font-weight:600;text-decoration:none;">🗑 Delete</a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="empty-state"><div class="empty-state-icon">👨‍⚕️</div><div class="empty-state-text">No doctors registered yet</div></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- PHARMACISTS -->
            <div id="tab-pharmacists" class="tab-pane">
                <div class="section-card">
                    <div class="section-header"><span class="section-title">💼 Add New Pharmacist</span></div>
                    <div class="section-body">
                        <form action="add_pharmacist.php" method="POST" style="max-width:520px;">
                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                                <div class="form-group"><label>Full Name</label><input type="text" name="name" placeholder="Full Name" required></div>
                                <div class="form-group"><label>Pharmacy Name</label><input type="text" name="pharmacy_name" placeholder="Pharmacy Name" required></div>
                                <div class="form-group"><label>Place</label><input type="text" name="place" placeholder="Location" required></div>
                                <div class="form-group">
                                    <label>Phone Number</label>
                                    <input type="text" name="phone" placeholder="10-digit phone" required>
                                    <div style="font-size:0.74rem;color:var(--text-muted);margin-top:3px;">First-time login password = first 4 digits.</div>
                                </div>
                                <div class="form-group" style="grid-column:1/-1;"><label>Email</label><input type="email" name="email" placeholder="email@example.com" required></div>
                            </div>
                            <button type="submit">Add Pharmacist</button>
                        </form>
                    </div>
                </div>

                <div class="section-card">
                    <div class="section-header"><span class="section-title">📋 All Pharmacists</span><span class="badge badge-active"><?= $totalPharmacists ?> total</span></div>
                    <div class="section-body">
                        <?php $res = $conn->query("SELECT * FROM pharmacists ORDER BY id DESC");
                        if ($res && $res->num_rows > 0): ?>
                        <div class="table-wrap">
                            <table>
                                <thead><tr><th>#</th><th>Name</th><th>Pharmacy</th><th>Place</th><th>Phone</th><th>Email</th><th>Status</th><th>Action</th></tr></thead>
                                <tbody>
                                <?php while ($row = $res->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $row['id'] ?></td>
                                    <td style="font-weight:500;"><?= htmlspecialchars($row['name']) ?></td>
                                    <td><?= htmlspecialchars($row['pharmacy_name']) ?></td>
                                    <td><?= htmlspecialchars($row['place']) ?></td>
                                    <td><?= htmlspecialchars($row['phone']) ?></td>
                                    <td><?= htmlspecialchars($row['email']) ?></td>
                                    <td>
                                        <?php if (!empty($row['custom_password'])): ?>
                                        <span class="badge badge-active">🔐 Secured</span>
                                        <?php else: ?>
                                        <span class="badge badge-pending">⏳ Temp Password</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="delete_record.php?type=pharmacist&id=<?= $row['id'] ?>"
                                           onclick="return confirm('Delete <?= htmlspecialchars(addslashes($row['name'])) ?>?')"
                                           style="display:inline-flex;align-items:center;gap:5px;padding:5px 12px;background:rgba(229,62,62,0.08);color:var(--danger);border:1px solid rgba(229,62,62,0.2);border-radius:6px;font-size:0.82rem;font-weight:600;text-decoration:none;">
                                            🗑 Delete
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="empty-state"><div class="empty-state-icon">💼</div><div class="empty-state-text">No pharmacists added yet</div></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- PRESCRIPTIONS -->
            <div id="tab-prescriptions" class="tab-pane">
                <div class="section-card">
                    <div class="section-header"><span class="section-title">📋 All Prescriptions</span><?php if ($pendingRx > 0): ?><span class="badge badge-pending"><?= $pendingRx ?> pending</span><?php endif; ?></div>
                    <div class="section-body">
                        <?php $res = $conn->query("SELECT * FROM prescriptions ORDER BY id DESC");
                        if ($res && $res->num_rows > 0): ?>
                        <div class="table-wrap">
                            <table>
                                <thead><tr><th>#</th><th>Customer</th><th>File</th><th>Status</th><th>Rejection Reason</th></tr></thead>
                                <tbody>
                                <?php while ($row = $res->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $row['id'] ?></td>
                                    <td style="font-weight:500;"><?= htmlspecialchars($row['customer_name']) ?></td>
                                    <td><a href="<?= htmlspecialchars($row['file_path']) ?>" target="_blank" style="color:var(--primary);font-weight:600;font-size:0.84rem;">👁 View</a></td>
                                    <td>
                                        <?php if ($row['status']==='pending'): ?><span class="badge badge-pending">Pending</span>
                                        <?php elseif ($row['status']==='processed'): ?><span class="badge badge-purchased">Processed</span>
                                        <?php elseif ($row['status']==='rejected'): ?><span class="badge badge-danger">Rejected</span>
                                        <?php else: ?><span class="badge badge-active"><?= htmlspecialchars($row['status']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-size:0.84rem;color:var(--text-muted);"><?= htmlspecialchars($row['rejection_reason'] ?? '—') ?></td>
                                </tr>
                                <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="empty-state"><div class="empty-state-icon">📭</div><div class="empty-state-text">No prescriptions yet</div></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>

<script>
// ===== Tabs =====
function showTab(name) {
    document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
    const el = document.getElementById('tab-' + name);
    if (el) el.classList.add('active');
    const titles = { dashboard:'Dashboard Overview', doctors:'Manage Doctors', pharmacists:'Manage Pharmacists', prescriptions:'All Prescriptions' };
    document.getElementById('page-title').textContent = titles[name] || name;
}
function setActive(el) {
    document.querySelectorAll('.nav-item').forEach(i => i.classList.remove('active'));
    el.classList.add('active');
}
function setActiveByName(name) {
    document.querySelectorAll('.nav-item').forEach(item => {
        item.classList.remove('active');
        if ((item.getAttribute('onclick') || '').includes("'" + name + "'")) item.classList.add('active');
    });
}

// ===== Custom Confirm Modal for Registration ID =====
function openConfirm() {
    const regId = document.getElementById('reg-id-input').value.trim();
    const name  = document.getElementById('doc-name-input').value.trim();
    if (!regId || !name) {
        document.getElementById('reg-id-input').focus();
        return;
    }
    document.getElementById('confirm-reg-display').textContent = regId;
    document.getElementById('reg-confirm-modal').classList.add('open');
}
function closeConfirm() {
    document.getElementById('reg-confirm-modal').classList.remove('open');
}
function submitDoctorForm() {
    document.getElementById('reg-confirm-modal').classList.remove('open');
    document.getElementById('doctor-form').submit();
}
document.getElementById('reg-confirm-modal').addEventListener('click', function(e) {
    if (e.target === this) closeConfirm();
});

// ===== Hospital rows =====
let rowCount = 1;
function addHospital() {
    rowCount++;
    const id = 'hrow-' + rowCount;
    const div = document.createElement('div');
    div.className = 'hospital-row'; div.id = id;
    div.innerHTML = `
        <div class="form-group" style="margin-bottom:0;">
            <label style="font-size:0.76rem;">Hospital Name</label>
            <input type="text" name="hospital_name[]" placeholder="e.g. Government Hospital">
        </div>
        <div class="form-group" style="margin-bottom:0;">
            <label style="font-size:0.76rem;">Place / City</label>
            <input type="text" name="hospital_place[]" placeholder="e.g. Trichy">
        </div>
        <div>
            <label style="font-size:0.76rem;opacity:0;">&nbsp;</label>
            <button type="button" class="remove-hospital-btn" onclick="removeHospital('${id}')" style="margin-top:2px;">✕</button>
        </div>`;
    document.getElementById('hospitals-container').appendChild(div);
}
function removeHospital(id) {
    if (document.querySelectorAll('.hospital-row').length <= 1) { alert('At least one hospital is required.'); return; }
    const el = document.getElementById(id);
    if (el) el.remove();
}

// ── Auto-show doctors tab on duplicate error ──
const hash = window.location.hash.replace('#','').split('&')[0];
if (hash) { showTab(hash); setActiveByName(hash); }

<?php if ($dupError || $dupNameError): ?>
showTab('doctors'); setActiveByName('doctors');
<?php endif; ?>
</script>

</body>
</html>