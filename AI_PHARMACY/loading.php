<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Verifying Prescription — PharmaCare</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body { margin:0; padding:0; overflow:hidden; }
    </style>
</head>
<body>

<?php
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id) { header("Location: notifications.php"); exit(); }
?>

<div class="ai-loading-page" id="loading-page">

    <div class="ai-orb-wrap">
        <div class="ai-ring"></div>
        <div class="ai-ring2"></div>
        <div class="ai-orb">🤖</div>
    </div>

    <h2 class="ai-loading-title">AI Verifying Prescription</h2>
    <p class="ai-loading-sub">PharmaCare Drug Safety Intelligence is running analysis…</p>

    <div class="ai-steps-anim" id="steps-list">
        <div class="ai-step-row" id="s1"><span class="ai-step-dot"></span> 📄 Reading prescription with OCR</div>
        <div class="ai-step-row" id="s2"><span class="ai-step-dot"></span> 👨‍⚕️ Verifying doctor &amp; registration ID</div>
        <div class="ai-step-row" id="s3"><span class="ai-step-dot"></span> 💊 Identifying medicines</div>
        <div class="ai-step-row" id="s4"><span class="ai-step-dot"></span> ⚡ Drug interaction analysis</div>
        <div class="ai-step-row" id="s5"><span class="ai-step-dot"></span> 📊 Calculating safety &amp; trust score</div>
    </div>

    <div class="ai-progress-bar" style="margin-top:32px;">
        <div class="ai-progress-fill" id="prog"></div>
    </div>

    <p style="margin-top:14px;color:rgba(255,255,255,0.4);font-size:0.85rem;">Do not close this window</p>
</div>

<script>
const id    = <?= $id ?>;
const steps = ['s1','s2','s3','s4','s5'];
const delays = [0, 1400, 2800, 4200, 5400];
const prog   = document.getElementById('prog');

function activateStep(idx) {
    steps.forEach((s, i) => {
        const el = document.getElementById(s);
        el.classList.remove('active','done');
        if (i < idx)      el.classList.add('done');
        else if (i === idx) el.classList.add('active');
    });
    prog.style.width = ((idx + 1) / steps.length * 100) + '%';
}

// Animate steps
delays.forEach((delay, i) => setTimeout(() => activateStep(i), delay));

// Mark all done at end of animation
setTimeout(() => {
    steps.forEach(s => {
        const el = document.getElementById(s);
        el.classList.remove('active');
        el.classList.add('done');
    });
    prog.style.width = '100%';
}, 6600);

// ─── SINGLE redirect only — NO background fetch ───────────────
// The background fetch was causing run_ai.php to execute twice,
// which caused duplicate notifications. Now we only redirect once.
setTimeout(() => {
    window.location.href = 'run_ai.php?id=' + id;
}, 7000);
</script>

</body>
</html>