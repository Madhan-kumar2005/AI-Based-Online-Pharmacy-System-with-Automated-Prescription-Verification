<?php
include 'db.php';

$doctors   = [];
$hospitals = [];
$medicines = [];

$d = $conn->query("SELECT name FROM doctors");
while ($row = $d->fetch_assoc()) {
    $doctors[] = strtolower($row['name']);
}

$h = $conn->query("SELECT name FROM hospitals");
while ($row = $h->fetch_assoc()) {
    $hospitals[] = strtolower($row['name']);
}

$m = $conn->query("SELECT name FROM medicines");
while ($row = $m->fetch_assoc()) {
    $medicines[] = strtolower($row['name']);
}

header('Content-Type: application/json');
echo json_encode([
    "doctors"   => $doctors,
    "hospitals" => $hospitals,
    "medicines" => $medicines
]);
?>