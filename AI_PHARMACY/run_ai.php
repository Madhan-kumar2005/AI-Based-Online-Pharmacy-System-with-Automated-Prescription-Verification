<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include 'db.php';
include 'drug_safety.php';

$id = intval($_GET['id']);

$result = $conn->query("SELECT * FROM prescriptions WHERE id=$id");
if (!$result || $result->num_rows == 0) die("Invalid prescription ID");
$row = $result->fetch_assoc();

// ── GUARD: if already rejected (processed by a previous run), just redirect ──
if ($row['status'] === 'rejected') {
    header("Location: notifications.php");
    exit();
}

$imagePath = realpath($row['file_path']);
if (!$imagePath) die("Image path not found: " . $row['file_path']);

// Fetch doctors WITH registration IDs
$doctors = [];
$res = $conn->query("SELECT name, registration_id FROM doctors");
while ($r = $res->fetch_assoc()) {
    $doctors[] = ["name" => $r['name'], "registration_id" => $r['registration_id'] ?? ''];
}

// Fetch hospitals (optional check)
$hospitals = [];
$res = $conn->query("SELECT DISTINCT hospital_name FROM doctor_hospitals");
while ($r = $res->fetch_assoc()) $hospitals[] = $r['hospital_name'];

// Fetch medicines
$medicines = [];
$res = $conn->query("SELECT name FROM medicines");
while ($r = $res->fetch_assoc()) $medicines[] = $r['name'];

// Write input.json
$inputData = ["image" => $imagePath, "doctors" => $doctors, "hospitals" => $hospitals, "medicines" => $medicines];
file_put_contents("input.json", json_encode($inputData));

// Run Python OCR
$python  = "C:\\Program Files\\Python312\\python.exe";
$command = "cd D:\\AI_PHARMACY && \"$python\" ocr.py 2>&1";
$output  = shell_exec($command);

if ($output === null) die("Python execution failed. Check Python path.");

$data = json_decode($output, true);
if ($data === null) {
    echo "<div style='font-family:monospace;padding:20px;background:#1a1a1a;color:#00ff88;'><pre>$output</pre></div>";
    exit();
}

// ============================================================
// CANCELLED — Mandatory doctor name + registration ID check failed
// ============================================================
if (!empty($data['cancelled'])) {
    $cancelReason = $data['cancel_reason'] ?? 'Doctor verification failed.';
    $safeReason   = $conn->real_escape_string($cancelReason);
    $customer     = $row['customer_name'];

    // Only update + notify if NOT already rejected (prevents duplicate notifications)
    if ($row['status'] !== 'rejected') {
        $conn->query("UPDATE prescriptions SET status='rejected', rejection_reason='$safeReason' WHERE id=$id");

        // Check if notification already exists for this prescription rejection
        $existingNotif = $conn->query("SELECT id FROM customer_notifications
                                       WHERE customer_name='" . $conn->real_escape_string($customer) . "'
                                       AND message LIKE '%prescription was automatically rejected%'
                                       AND created_at > DATE_SUB(NOW(), INTERVAL 5 MINUTE)
                                       LIMIT 1");
        if (!$existingNotif || $existingNotif->num_rows === 0) {
            $msg     = "❌ Your prescription was automatically rejected. Reason: $cancelReason Please ensure your prescription clearly shows the doctor's full name and Medical Council Registration ID. Upload a new valid prescription.";
            $safemsg = $conn->real_escape_string($msg);
            $conn->query("INSERT INTO customer_notifications (customer_name, message, type)
                          VALUES ('" . $conn->real_escape_string($customer) . "', '$safemsg', 'danger')");
        }
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prescription Rejected — PharmaCare</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="sidebar-brand-icon">💊</div>
            <div><div class="sidebar-brand-name">PharmaCare AI</div><div class="sidebar-brand-sub">Analysis Results</div></div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-label">Navigation</div>
            <a href="pharmacist.php" class="nav-item"><span class="nav-icon">💊</span> Dashboard</a>
            <a href="notifications.php" class="nav-item"><span class="nav-icon">🔔</span> Notifications</a>
        </nav>
    </aside>
    <div class="main-area">
        <header class="topbar">
            <span class="topbar-title">❌ Prescription Verification Failed</span>
        </header>
        <main class="content-area">
            <div style="max-width:560px;margin:40px auto;">
                <div style="background:rgba(229,62,62,0.08);border:2px solid var(--danger);border-radius:var(--radius);padding:28px;text-align:center;margin-bottom:22px;">
                    <div style="font-size:3rem;margin-bottom:12px;">🚫</div>
                    <h2 style="color:var(--danger);margin-bottom:8px;">Prescription Automatically Rejected</h2>
                    <p style="color:var(--text-muted);line-height:1.7;">
                        The mandatory doctor verification failed. The customer has been notified.
                    </p>
                </div>

                <div class="section-card">
                    <div class="section-header"><span class="section-title">⚠️ Rejection Reason</span></div>
                    <div class="section-body">
                        <div class="alert alert-danger" style="font-size:1rem;">
                            <?= htmlspecialchars($cancelReason) ?>
                        </div>
                        <div style="padding:16px;background:var(--bg);border-radius:var(--radius-sm);font-size:0.9rem;line-height:1.8;color:var(--text-muted);">
                            <strong>Mandatory checks:</strong><br>
                            ✅ Doctor's full name must appear in the prescription<br>
                            ✅ Doctor's Medical Council Registration ID must appear in the prescription<br>
                            ⚪ Hospital name is checked but not mandatory
                        </div>
                    </div>
                </div>

                <div class="section-card">
                    <div class="section-header"><span class="section-title">📝 Extracted Text (OCR)</span></div>
                    <div class="section-body">
                        <?php if (!empty($data['text'])): ?>
                        <pre style="background:var(--bg);padding:16px;border-radius:10px;font-size:0.88rem;
                                    overflow-x:auto;white-space:pre-wrap;color:var(--text);line-height:1.6;">
<?= htmlspecialchars($data['text']) ?></pre>
                        <?php else: ?>
                        <div class="alert alert-warning">No text could be extracted. The image may be unclear.</div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="alert alert-info">
                    📨 Customer <strong><?= htmlspecialchars($row['customer_name']) ?></strong> has been notified via their notification inbox.
                </div>

                <div style="display:flex;gap:12px;">
                    <a href="notifications.php"
                       style="flex:1;display:inline-flex;align-items:center;justify-content:center;gap:8px;
                              padding:12px 22px;background:var(--primary);color:#fff;border-radius:8px;
                              font-weight:600;text-decoration:none;">
                        🔔 Back to Notifications
                    </a>
                    <a href="pharmacist.php"
                       style="flex:1;display:inline-flex;align-items:center;justify-content:center;gap:8px;
                              padding:12px 22px;background:var(--bg);color:var(--text);
                              border:1px solid var(--border);border-radius:8px;font-weight:600;text-decoration:none;">
                        💊 Dashboard
                    </a>
                </div>
            </div>
        </main>
    </div>
</div>
</body>
</html>
<?php
    exit();
}

// ============================================================
// NORMAL FLOW — Verification passed, run Drug Safety
// ============================================================
$detectedMeds  = $data['medicines'] ?? [];
$safetyReport  = DrugSafetyIntelligence::analyze($detectedMeds);
$safetyHTML    = DrugSafetyIntelligence::renderHTML($safetyReport);

$ocrRating     = $data['rating'] ?? 0;
$safetyPenalty = 0;
foreach ($safetyReport['interactions'] as $i) {
    if ($i['severity'] === 'high')   $safetyPenalty += 20;
    if ($i['severity'] === 'medium') $safetyPenalty += 10;
}
$finalRating  = max(0, $ocrRating - $safetyPenalty);
$ratingColor  = $finalRating >= 70 ? 'var(--success)' : ($finalRating >= 40 ? 'var(--warning)' : 'var(--danger)');
$ratingLabel  = $finalRating >= 70 ? '✅ High Confidence' : ($finalRating >= 40 ? '⚠️ Verify Carefully' : '❌ Low Confidence');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Analysis Results — PharmaCare</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="sidebar-brand-icon">💊</div>
            <div><div class="sidebar-brand-name">PharmaCare AI</div><div class="sidebar-brand-sub">Analysis Results</div></div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-label">Navigation</div>
            <a href="pharmacist.php" class="nav-item"><span class="nav-icon">💊</span> Dashboard</a>
            <a href="notifications.php" class="nav-item"><span class="nav-icon">🔔</span> Notifications</a>
        </nav>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <span class="topbar-title">🤖 AI Analysis Results</span>
            <div class="topbar-actions">
                <span style="font-size:0.85rem;color:var(--text-muted);">
                    Customer: <strong><?= htmlspecialchars($row['customer_name']) ?></strong>
                </span>
            </div>
        </header>

        <main class="content-area">

            <!-- Trust Score Banner -->
            <div class="section-card" style="margin-bottom:22px;">
                <div class="section-body" style="padding:24px 28px;">
                    <div style="display:flex;align-items:center;gap:24px;flex-wrap:wrap;">
                        <div style="width:90px;height:90px;border-radius:50%;border:6px solid <?= $ratingColor ?>;
                                    display:flex;flex-direction:column;align-items:center;justify-content:center;flex-shrink:0;">
                            <div style="font-family:'Sora',sans-serif;font-size:1.6rem;font-weight:700;
                                        color:<?= $ratingColor ?>;line-height:1;"><?= $finalRating ?>%</div>
                        </div>
                        <div style="flex:1;">
                            <div style="font-family:'Sora',sans-serif;font-size:1.4rem;font-weight:700;
                                        color:<?= $ratingColor ?>;margin-bottom:6px;"><?= $ratingLabel ?></div>
                            <div style="color:var(--text-muted);font-size:0.95rem;">
                                OCR Score: <strong><?= $ocrRating ?>%</strong> &nbsp;|&nbsp;
                                Safety Score: <strong><?= $safetyReport['safety_score'] ?>%</strong> &nbsp;|&nbsp;
                                Issues: <strong><?= $safetyReport['total_issues'] ?></strong>
                            </div>
                        </div>
                        <!-- Action buttons -->
                        <div style="display:flex;gap:10px;flex-wrap:wrap;flex-shrink:0;">
                            <a href="<?= htmlspecialchars($row['file_path']) ?>" target="_blank"
                               style="display:inline-flex;align-items:center;gap:7px;padding:10px 18px;
                                      background:var(--bg);color:var(--text);border:1px solid var(--border);
                                      border-radius:8px;font-size:0.9rem;font-weight:600;text-decoration:none;">
                                👁️ View Prescription
                            </a>
                            <a href="select_medicine.php?id=<?= $id ?>"
                               style="display:inline-flex;align-items:center;gap:7px;padding:10px 18px;
                                      background:var(--primary);color:#fff;border-radius:8px;
                                      font-size:0.9rem;font-weight:600;text-decoration:none;">
                                ✅ Assign Medicines
                            </a>
                            <!-- MANUAL REJECT BUTTON — fixed href -->
                            <a href="cancel_rx.php?id=<?= $id ?>"
                               onclick="return confirmReject()"
                               style="display:inline-flex;align-items:center;gap:7px;padding:10px 18px;
                                      background:rgba(229,62,62,0.1);color:var(--danger);
                                      border:1.5px solid rgba(229,62,62,0.35);border-radius:8px;
                                      font-size:0.9rem;font-weight:600;text-decoration:none;">
                                🚫 Reject Prescription
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">

                <!-- Step 1: Verified -->
                <div class="section-card">
                    <div class="section-header">
                        <span class="section-title">✅ Doctor &amp; Registration Verified</span>
                        <span class="badge badge-active">Passed</span>
                    </div>
                    <div class="section-body">
                        <div class="alert alert-success">
                            Mandatory check passed — doctor name and registration ID both verified
                        </div>
                        <div style="display:flex;flex-direction:column;gap:10px;">
                            <div style="padding:12px 15px;background:var(--bg);border-radius:10px;">
                                <div style="font-size:0.76rem;text-transform:uppercase;letter-spacing:0.5px;color:var(--text-muted);margin-bottom:4px;font-weight:700;">Doctor Name</div>
                                <div style="font-weight:600;"><?= htmlspecialchars($data['doctor'] ?? '—') ?></div>
                            </div>
                            <div style="padding:12px 15px;background:var(--bg);border-radius:10px;">
                                <div style="font-size:0.76rem;text-transform:uppercase;letter-spacing:0.5px;color:var(--text-muted);margin-bottom:4px;font-weight:700;">Registration ID</div>
                                <div style="font-weight:600;font-family:monospace;"><?= htmlspecialchars($data['registration_id'] ?? '—') ?></div>
                            </div>
                            <div style="padding:12px 15px;background:var(--bg);border-radius:10px;">
                                <div style="font-size:0.76rem;text-transform:uppercase;letter-spacing:0.5px;color:var(--text-muted);margin-bottom:4px;font-weight:700;">Hospital (Optional)</div>
                                <div style="font-weight:600;">
                                    <?= $data['hospital'] ? '✅ ' . htmlspecialchars($data['hospital']) : '⚪ Not found (not required)' ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Step 2: Medicines -->
                <div class="section-card">
                    <div class="section-header">
                        <span class="section-title">💊 Medicines Detected</span>
                        <span class="badge badge-active"><?= count($detectedMeds) ?> found</span>
                    </div>
                    <div class="section-body">
                        <?php if (!empty($detectedMeds)): ?>
                        <div style="display:flex;flex-wrap:wrap;gap:8px;">
                            <?php foreach ($detectedMeds as $med): ?>
                            <div style="padding:9px 16px;background:var(--primary-glow);
                                        border:1px solid rgba(13,110,110,0.2);border-radius:99px;
                                        font-size:0.9rem;font-weight:600;color:var(--primary);">
                                💊 <?= htmlspecialchars(ucfirst($med)) ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?>
                        <div class="empty-state" style="padding:28px 0;">
                            <div class="empty-state-icon">💊</div>
                            <div class="empty-state-text">No medicines detected</div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Step 3: Drug Safety -->
                <div class="section-card" style="grid-column:1/-1;">
                    <div class="section-header">
                        <span class="section-title">⚡ Drug Safety Intelligence</span>
                        <span class="badge <?= $safetyReport['overall']==='safe' ? 'badge-active' : ($safetyReport['overall']==='caution' ? 'badge-pending' : 'badge-danger') ?>">
                            <?= ucfirst($safetyReport['overall']) ?>
                        </span>
                    </div>
                    <div class="section-body"><?= $safetyHTML ?></div>
                </div>

                <!-- OCR Dosage Alerts -->
                <?php if (!empty($data['alerts'])): ?>
                <div class="section-card" style="grid-column:1/-1;">
                    <div class="section-header"><span class="section-title">⚠️ Dosage Alerts (OCR)</span></div>
                    <div class="section-body">
                        <?php foreach ($data['alerts'] as $a): ?>
                        <div class="alert alert-warning">⚠ <?= htmlspecialchars($a) ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Extracted Text -->
                <div class="section-card" style="grid-column:1/-1;">
                    <div class="section-header"><span class="section-title">📝 Extracted Text (OCR)</span></div>
                    <div class="section-body">
                        <?php if (!empty($data['text'])): ?>
                        <pre style="background:var(--bg);padding:18px;border-radius:10px;font-size:0.9rem;
                                    overflow-x:auto;white-space:pre-wrap;color:var(--text);line-height:1.7;">
<?= htmlspecialchars($data['text']) ?></pre>
                        <?php else: ?>
                        <div class="alert alert-warning">No text could be extracted. The image may be unclear.</div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </main>
    </div>
</div>

<script>
function confirmReject() {
    return confirm(
        'Are you sure you want to reject this prescription?\n\n' +
        'The customer will be notified with a rejection message.\n' +
        'This action cannot be undone.'
    );
}
</script>

</body>
</html>