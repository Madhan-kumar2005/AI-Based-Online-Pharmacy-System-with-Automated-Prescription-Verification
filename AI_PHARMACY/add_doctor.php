<?php
include 'db.php';

$name            = trim($_POST['name']);
$registration_id = trim($_POST['registration_id']);
$dob             = $conn->real_escape_string($_POST['dob']);

// Auto-add "Dr." prefix if not present
if (!preg_match('/^dr\.?\s/i', $name)) {
    $name = 'Dr. ' . $name;
}

$name            = $conn->real_escape_string($name);
$registration_id = $conn->real_escape_string($registration_id);

// ── Validate registration_id uniqueness ──────────────────────────────────────
// BUG FIX: was redirecting to admin.php#doctors&err=dup which puts err=dup in
// the URL fragment — the server never sees it. Now it's a proper query string.
$check = $conn->prepare("SELECT id FROM doctors WHERE registration_id = ?");
$check->bind_param("s", $registration_id);
$check->execute();
$check->store_result();
if ($check->num_rows > 0) {
    header("Location: admin.php?err=dup#doctors");
    exit();
}
$check->close();

// ── Insert doctor ────────────────────────────────────────────────────────────
$stmt = $conn->prepare("INSERT INTO doctors (name, registration_id, dob) VALUES (?, ?, ?)");
$stmt->bind_param("sss", $name, $registration_id, $dob);

if ($stmt->execute()) {
    $doctor_id = $conn->insert_id;
    $stmt->close();

    $hospital_names  = $_POST['hospital_name']  ?? [];
    $hospital_places = $_POST['hospital_place'] ?? [];

    for ($i = 0; $i < count($hospital_names); $i++) {
        $hname  = trim($hospital_names[$i]);
        $hplace = trim($hospital_places[$i] ?? '');
        if ($hname !== '') {
            $hstmt = $conn->prepare("INSERT INTO doctor_hospitals (doctor_id, hospital_name, place) VALUES (?, ?, ?)");
            $hstmt->bind_param("iss", $doctor_id, $hname, $hplace);
            $hstmt->execute();
            $hstmt->close();

            $safeHname  = $conn->real_escape_string($hname);
            $safeHplace = $conn->real_escape_string($hplace);
            $conn->query("INSERT IGNORE INTO hospitals (name, place) VALUES ('$safeHname', '$safeHplace')");
        }
    }
    header("Location: admin.php#doctors");
} else {
    header("Location: admin.php#doctors");
}
exit();
?>