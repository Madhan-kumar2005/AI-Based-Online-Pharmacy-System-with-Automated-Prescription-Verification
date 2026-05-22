<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'customer') {
    header("Location: index.html");
    exit();
}
include 'db.php';
$username = $_SESSION['username'];
$initial  = strtoupper(substr($username, 0, 1));

// Block upload if profile not complete
$userRes   = $conn->query("SELECT place FROM users WHERE username='" . $conn->real_escape_string($username) . "'");
$userData  = $userRes->fetch_assoc();
$placeSet  = !empty(trim($userData['place'] ?? ''));

if (!$placeSet) {
    header("Location: profile.php?new=1");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Prescription — PharmaCare</title>
    <link rel="stylesheet" href="style.css">
    <style>
    .upload-zone {
        border: 2px dashed var(--border); border-radius: var(--radius);
        padding: 48px 24px; text-align: center; cursor: pointer;
        transition: all 0.2s; background: var(--bg);
    }
    .upload-zone:hover, .upload-zone.dragging { border-color: var(--primary); background: var(--primary-glow); }
    </style>
</head>
<body>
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
            <a href="customer.php" class="nav-item"><span class="nav-icon">💊</span> Browse Medicines</a>
            <a href="upload.php" class="nav-item active"><span class="nav-icon">📤</span> Upload Prescription</a>
            <a href="bill_history.php" class="nav-item"><span class="nav-icon">🧾</span> Bill History</a>
            <div class="nav-label">Account</div>
            <a href="profile.php" class="nav-item"><span class="nav-icon">👤</span> My Profile</a>
        </nav>
        <div class="sidebar-footer">
            <a href="logout.php" class="nav-item" style="color:var(--danger);"><span class="nav-icon">🚪</span> Logout</a>
        </div>
    </aside>

    <div class="main-area">
        <header class="topbar"><span class="topbar-title">Upload Prescription</span></header>
        <main class="content-area">
            <div style="max-width:560px;margin:0 auto;">
                <div class="section-card">
                    <div class="section-header"><span class="section-title">📤 Upload Your Prescription</span></div>
                    <div class="section-body">
                        <div class="alert alert-info" style="margin-bottom:20px;">
                            📋 Upload a clear image of your doctor's prescription. Our AI will verify it with the doctor's name and Registration ID.
                        </div>
                        <form action="upload_process.php" method="POST" enctype="multipart/form-data" id="upload-form">
                            <div class="upload-zone" id="upload-zone" onclick="document.getElementById('file-input').click()">
                                <div style="font-size:3rem;margin-bottom:14px;">📄</div>
                                <div style="font-size:1rem;font-weight:600;margin-bottom:6px;">Click to select file</div>
                                <div class="text-muted">or drag and drop here</div>
                                <div style="margin-top:10px;font-size:0.78rem;color:var(--text-muted);">JPG, PNG, PDF supported</div>
                                <div id="file-name" style="margin-top:12px;font-weight:600;color:var(--primary);display:none;"></div>
                            </div>
                            <input type="file" name="prescription" id="file-input" accept="image/*,.pdf" required
                                   style="display:none;" onchange="showFileName(this)">
                            <div style="margin-top:20px;">
                                <button type="submit" id="submit-btn" disabled style="opacity:0.5;">📤 Upload Prescription</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="section-card">
                    <div class="section-header"><span class="section-title">ℹ️ How it works</span></div>
                    <div class="section-body">
                        <div style="display:flex;flex-direction:column;gap:14px;">
                            <?php foreach ([
                                ['1','Upload your prescription image'],
                                ['2','AI checks doctor name + Registration ID'],
                                ['3','Pharmacist verifies and runs drug safety analysis'],
                                ['4','Approved medicines appear in your orders tab'],
                            ] as [$n, $t]): ?>
                            <div style="display:flex;align-items:center;gap:14px;">
                                <div style="width:32px;height:32px;background:var(--primary-glow);border-radius:50%;
                                            display:flex;align-items:center;justify-content:center;
                                            font-weight:700;color:var(--primary);flex-shrink:0;"><?= $n ?></div>
                                <div><?= $t ?></div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
function showFileName(input) {
    if (input.files && input.files[0]) {
        const el  = document.getElementById('file-name');
        el.textContent = '✅ ' + input.files[0].name;
        el.style.display = 'block';
        const btn = document.getElementById('submit-btn');
        btn.disabled = false; btn.style.opacity = '1';
        document.getElementById('upload-zone').style.borderColor = 'var(--primary)';
    }
}
const zone = document.getElementById('upload-zone');
zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('dragging'); });
zone.addEventListener('dragleave', () => zone.classList.remove('dragging'));
zone.addEventListener('drop', e => {
    e.preventDefault(); zone.classList.remove('dragging');
    const fi = document.getElementById('file-input');
    fi.files = e.dataTransfer.files; showFileName(fi);
});
</script>
</body>
</html>