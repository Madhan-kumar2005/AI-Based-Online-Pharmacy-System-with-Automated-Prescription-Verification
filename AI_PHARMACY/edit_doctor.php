<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.html");
    exit();
}
include 'db.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) { header("Location: admin.php#doctors"); exit(); }

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = $conn->real_escape_string(trim($_POST['name']));
    $dob   = $conn->real_escape_string($_POST['dob']);

    // Update doctor name and dob only (registration_id is NEVER updated)
    $stmt = $conn->prepare("UPDATE doctors SET name = ?, dob = ? WHERE id = ?");
    $stmt->bind_param("ssi", $name, $dob, $id);
    $stmt->execute();
    $stmt->close();

    // Delete existing hospital mappings and re-insert
    $conn->query("DELETE FROM doctor_hospitals WHERE doctor_id = $id");

    $hospital_names  = $_POST['hospital_name']  ?? [];
    $hospital_places = $_POST['hospital_place'] ?? [];

    for ($i = 0; $i < count($hospital_names); $i++) {
        $hname  = trim($hospital_names[$i]);
        $hplace = trim($hospital_places[$i] ?? '');
        if ($hname !== '') {
            $hstmt = $conn->prepare("INSERT INTO doctor_hospitals (doctor_id, hospital_name, place) VALUES (?, ?, ?)");
            $hstmt->bind_param("iss", $id, $hname, $hplace);
            $hstmt->execute();
            $hstmt->close();

            $safeHname  = $conn->real_escape_string($hname);
            $safeHplace = $conn->real_escape_string($hplace);
            $conn->query("INSERT IGNORE INTO hospitals (name, place) VALUES ('$safeHname', '$safeHplace')");
        }
    }

    header("Location: admin.php#doctors");
    exit();
}

// Fetch doctor
$res    = $conn->query("SELECT * FROM doctors WHERE id = $id");
$doctor = $res->fetch_assoc();
if (!$doctor) { header("Location: admin.php#doctors"); exit(); }

// Fetch hospitals
$hres      = $conn->query("SELECT * FROM doctor_hospitals WHERE doctor_id = $id");
$hospitals = [];
if ($hres) while ($h = $hres->fetch_assoc()) $hospitals[] = $h;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Doctor — PharmaCare</title>
    <link rel="stylesheet" href="style.css">
    <style>
    .hospital-row { display:grid; grid-template-columns:1fr 1fr auto; gap:10px; align-items:end; margin-bottom:10px; }
    .remove-hospital-btn {
        width:36px; height:36px; background:rgba(229,62,62,0.1); color:var(--danger);
        border:1px solid rgba(229,62,62,0.3); border-radius:8px; cursor:pointer;
        font-size:16px; display:flex; align-items:center; justify-content:center;
        flex-shrink:0; padding:0;
    }
    .add-hospital-btn {
        display:inline-flex; align-items:center; gap:7px; padding:9px 18px;
        background:var(--primary-glow); color:var(--primary);
        border:1.5px solid var(--primary); border-radius:8px;
        cursor:pointer; font-size:0.9rem; font-weight:600; width:auto; margin-top:4px;
    }
    .locked-field {
        width:100%; padding:12px 15px; border:1.5px solid var(--border);
        border-radius:var(--radius-sm); font-family:monospace; font-size:1rem;
        color:var(--text-muted); background:#f7f7f7; cursor:not-allowed;
        letter-spacing:0.5px;
    }
    .lock-notice {
        display:flex; align-items:center; gap:8px; padding:10px 14px;
        background:rgba(217,119,6,0.08); border:1px solid rgba(217,119,6,0.25);
        border-radius:8px; font-size:0.84rem; color:#92400e; margin-top:6px;
    }
    </style>
</head>
<body>

<div class="app-shell">
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="sidebar-brand-icon">💊</div>
            <div>
                <div class="sidebar-brand-name">PharmaCare AI</div>
                <div class="sidebar-brand-sub">Management System</div>
            </div>
        </div>
        <div class="sidebar-user">
            <div class="sidebar-avatar">A</div>
            <div>
                <div class="sidebar-user-name">Administrator</div>
                <div class="sidebar-user-role">Super Admin</div>
            </div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-label">Navigation</div>
            <a href="admin.php" class="nav-item"><span class="nav-icon">📊</span> Dashboard</a>
            <a href="admin.php#doctors" class="nav-item active"><span class="nav-icon">👨‍⚕️</span> Doctors</a>
            <a href="admin.php#pharmacists" class="nav-item"><span class="nav-icon">💼</span> Pharmacists</a>
        </nav>
        <div class="sidebar-footer">
            <a href="logout.php" class="nav-item" style="color:var(--danger);"><span class="nav-icon">🚪</span> Logout</a>
        </div>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <span class="topbar-title">✏️ Edit Doctor — <?= htmlspecialchars($doctor['name']) ?></span>
            <div class="topbar-actions">
                <a href="admin.php#doctors"
                   style="display:inline-flex;align-items:center;gap:7px;padding:8px 16px;
                          background:var(--bg);color:var(--text);border:1px solid var(--border);
                          border-radius:8px;font-size:0.9rem;font-weight:600;text-decoration:none;">
                    ← Back to Doctors
                </a>
            </div>
        </header>

        <main class="content-area">
            <div style="max-width:640px;">

                <div class="section-card">
                    <div class="section-header">
                        <span class="section-title">✏️ Edit Doctor Details</span>
                    </div>
                    <div class="section-body">
                        <form action="edit_doctor.php?id=<?= $id ?>" method="POST">

                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                                <div class="form-group">
                                    <label>Doctor's Full Name</label>
                                    <input type="text" name="name"
                                           value="<?= htmlspecialchars($doctor['name']) ?>" required>
                                </div>

                                <!-- Registration ID — LOCKED, cannot be edited -->
                                <div class="form-group">
                                    <label>Medical Council Registration ID</label>
                                    <div class="locked-field">🔒 <?= htmlspecialchars($doctor['registration_id'] ?? '—') ?></div>
                                    <div class="lock-notice">
                                        🔒 Registration ID is permanently locked and cannot be changed after registration.
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label>Date of Birth</label>
                                    <input type="date" name="dob"
                                           value="<?= htmlspecialchars($doctor['dob'] ?? '') ?>" required>
                                </div>
                            </div>

                            <!-- Hospitals -->
                            <div style="margin-top:8px;margin-bottom:16px;">
                                <div style="font-size:0.84rem;font-weight:700;text-transform:uppercase;
                                            letter-spacing:0.5px;color:var(--text-muted);margin-bottom:12px;">
                                    🏥 Hospitals
                                    <span style="font-size:0.74rem;font-weight:400;text-transform:none;margin-left:6px;">
                                        (You can add, edit, or remove hospitals)
                                    </span>
                                </div>

                                <div id="hospitals-container">
                                    <?php if (empty($hospitals)): ?>
                                    <div class="hospital-row" id="hrow-1">
                                        <div class="form-group" style="margin-bottom:0;">
                                            <label style="font-size:0.76rem;">Hospital Name</label>
                                            <input type="text" name="hospital_name[]" placeholder="e.g. Apollo Hospital">
                                        </div>
                                        <div class="form-group" style="margin-bottom:0;">
                                            <label style="font-size:0.76rem;">Place / City</label>
                                            <input type="text" name="hospital_place[]" placeholder="e.g. Chennai">
                                        </div>
                                        <div>
                                            <label style="font-size:0.76rem;opacity:0;">&nbsp;</label>
                                            <button type="button" class="remove-hospital-btn"
                                                    onclick="removeHospital('hrow-1')" style="margin-top:2px;">✕</button>
                                        </div>
                                    </div>
                                    <?php else: ?>
                                    <?php foreach ($hospitals as $i => $h): $rowId = 'hrow-' . ($i + 1); ?>
                                    <div class="hospital-row" id="<?= $rowId ?>">
                                        <div class="form-group" style="margin-bottom:0;">
                                            <label style="font-size:0.76rem;">Hospital Name</label>
                                            <input type="text" name="hospital_name[]"
                                                   value="<?= htmlspecialchars($h['hospital_name']) ?>">
                                        </div>
                                        <div class="form-group" style="margin-bottom:0;">
                                            <label style="font-size:0.76rem;">Place / City</label>
                                            <input type="text" name="hospital_place[]"
                                                   value="<?= htmlspecialchars($h['place']) ?>">
                                        </div>
                                        <div>
                                            <label style="font-size:0.76rem;opacity:0;">&nbsp;</label>
                                            <button type="button" class="remove-hospital-btn"
                                                    onclick="removeHospital('<?= $rowId ?>')" style="margin-top:2px;">✕</button>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>

                                <button type="button" class="add-hospital-btn" onclick="addHospital()">
                                    ➕ Add Another Hospital
                                </button>
                            </div>

                            <div style="display:flex;gap:12px;margin-top:20px;">
                                <button type="submit">💾 Save Changes</button>
                                <a href="admin.php#doctors"
                                   style="flex:1;display:inline-flex;align-items:center;justify-content:center;
                                          padding:13px 22px;background:var(--bg);color:var(--text);
                                          border:1px solid var(--border);border-radius:10px;font-weight:600;text-decoration:none;">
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

<script>
let rowCount = <?= max(count($hospitals), 1) ?>;

function addHospital() {
    rowCount++;
    const id  = 'hrow-' + rowCount;
    const div = document.createElement('div');
    div.className = 'hospital-row';
    div.id = id;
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
            <button type="button" class="remove-hospital-btn"
                    onclick="removeHospital('${id}')" title="Remove" style="margin-top:2px;">✕</button>
        </div>
    `;
    document.getElementById('hospitals-container').appendChild(div);
}

function removeHospital(id) {
    const rows = document.querySelectorAll('.hospital-row');
    if (rows.length <= 1) { alert('At least one hospital is required.'); return; }
    const el = document.getElementById(id);
    if (el) el.remove();
}
</script>

</body>
</html>