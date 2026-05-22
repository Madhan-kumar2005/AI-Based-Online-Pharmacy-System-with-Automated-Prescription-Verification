<?php
include 'db.php';
$id = intval($_GET['id']);
$result = $conn->query("SELECT * FROM prescriptions WHERE id=$id");
$row = $result->fetch_assoc();
if (!$row) { header("Location: notifications.php"); exit(); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analyze Prescription — PharmaCare</title>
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
            <a href="pharmacist.php" class="nav-item"><span class="nav-icon">⬅️</span> Back to Dashboard</a>
            <a href="notifications.php" class="nav-item"><span class="nav-icon">🔔</span> Notifications</a>
        </nav>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <span class="topbar-title">Prescription Analysis</span>
            <div class="topbar-actions">
                <a href="<?= htmlspecialchars($row['file_path']) ?>" target="_blank"
                   style="display:inline-flex;align-items:center;gap:7px;padding:9px 18px;background:var(--bg);color:var(--text);border-radius:8px;font-size:0.9rem;font-weight:600;text-decoration:none;border:1px solid var(--border);">
                    👁️ View Full Image
                </a>
            </div>
        </header>

        <main class="content-area">
            <div style="display:grid;grid-template-columns:310px 1fr;gap:24px;align-items:start;">

                <!-- Left: Prescription Image -->
                <div class="section-card">
                    <div class="section-header">
                        <span class="section-title">📄 Prescription</span>
                    </div>
                    <div class="section-body" style="text-align:center;">
                        <img src="<?= htmlspecialchars($row['file_path']) ?>" alt="Prescription"
                             style="width:100%;border-radius:8px;border:1px solid var(--border);"
                             onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                        <div style="display:none;height:120px;background:var(--bg);border-radius:8px;align-items:center;justify-content:center;color:var(--text-muted);font-size:2.5rem;">📄</div>
                        <div style="margin-top:12px;font-size:0.9rem;color:var(--text-muted);">
                            Customer: <strong><?= htmlspecialchars($row['customer_name']) ?></strong>
                        </div>
                        <div style="margin-top:6px;">
                            <span class="badge badge-pending">Pending Verification</span>
                        </div>
                    </div>
                </div>

                <!-- Right: Steps and action -->
                <div>
                    <div class="section-card">
                        <div class="section-header">
                            <span class="section-title">🔍 AI Verification Steps</span>
                        </div>
                        <div class="section-body">
                            <div class="alert alert-info" style="margin-bottom:20px;">
                                All steps below will be executed automatically when you click <strong>Start AI Analysis</strong>.
                            </div>

                            <div class="analysis-steps">
                                <!-- Step 1 — same styling as 2,3,4 (pending) -->
                                <div class="analysis-step step-pending">
                                    <div class="step-icon">⏳</div>
                                    <div>
                                        <div class="step-text-title">Step 1: Doctor &amp; Hospital Verification</div>
                                        <div class="step-text-sub">OCR will scan the prescription and match doctor/hospital names against registered records</div>
                                    </div>
                                </div>

                                <div class="analysis-step step-pending">
                                    <div class="step-icon">⏳</div>
                                    <div>
                                        <div class="step-text-title">Step 2: Medicine Detection</div>
                                        <div class="step-text-sub">AI identifies all medicine names written in the prescription</div>
                                    </div>
                                </div>

                                <div class="analysis-step step-pending">
                                    <div class="step-icon">⏳</div>
                                    <div>
                                        <div class="step-text-title">Step 3: Drug Interaction &amp; Safety Check</div>
                                        <div class="step-text-sub">Drug safety intelligence will detect harmful combinations, overdose risks, and dosage alerts</div>
                                    </div>
                                </div>

                                <div class="analysis-step step-pending">
                                    <div class="step-icon">⏳</div>
                                    <div>
                                        <div class="step-text-title">Step 4: Trust Score Calculation</div>
                                        <div class="step-text-sub">A prescription confidence rating (0–100%) is computed based on all checks</div>
                                    </div>
                                </div>
                            </div>

                            <div style="margin-top:26px;">
                                <a href="loading.php?id=<?= $id ?>"
                                   style="display:flex;align-items:center;justify-content:center;gap:12px;padding:15px 24px;background:var(--primary);color:#fff;border-radius:var(--radius-sm);font-size:1rem;font-weight:600;text-decoration:none;transition:all 0.2s;"
                                   onmouseover="this.style.background='var(--primary-light)'"
                                   onmouseout="this.style.background='var(--primary)'">
                                    🤖 Start AI Analysis
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </main>
    </div>
</div>

</body>
</html>