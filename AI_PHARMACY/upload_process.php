<?php
session_start();
include 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'customer') {
    header("Location: index.html");
    exit();
}

$customer = $conn->real_escape_string($_SESSION['username']);
$file     = $_FILES['prescription'];
$filename = time() . "_" . basename($file['name']);
$target   = "uploads/" . $filename;

if (!is_dir("uploads")) {
    mkdir("uploads", 0755, true);
}

if (move_uploaded_file($file['tmp_name'], $target)) {
    $safeTarget = $conn->real_escape_string($target);
    $conn->query("INSERT INTO prescriptions (customer_name, file_path, status)
                  VALUES ('$customer', '$safeTarget', 'pending')");
    header("Location: customer.php?msg=1");
    exit();
} else {
    // Show a styled error
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Upload Failed — PharmaCare</title>
        <link rel="stylesheet" href="style.css">
    </head>
    <body style="background:var(--bg);display:flex;align-items:center;justify-content:center;min-height:100vh;">
        <div style="max-width:420px;width:100%;padding:20px;">
            <div class="section-card">
                <div class="section-body" style="padding:40px;text-align:center;">
                    <div style="font-size:3rem;margin-bottom:14px;">❌</div>
                    <h2 style="color:var(--danger);margin-bottom:8px;">Upload Failed</h2>
                    <p class="text-muted" style="margin-bottom:24px;">Could not upload the file. Please check file size and format (JPG, PNG, PDF) and try again.</p>
                    <a href="upload.php" style="display:inline-flex;align-items:center;justify-content:center;gap:8px;width:100%;padding:12px 22px;background:var(--primary);color:#fff;border-radius:8px;font-weight:600;text-decoration:none;">
                        ← Try Again
                    </a>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit();
}
?>
