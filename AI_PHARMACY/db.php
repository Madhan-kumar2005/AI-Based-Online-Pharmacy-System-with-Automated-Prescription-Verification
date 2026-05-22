<?php
$conn = new mysqli("127.0.0.1", "root", "Student@123@", "pharmacy_system");
if ($conn->connect_error) {
    die("DB Connection Failed: " . $conn->connect_error);
}

// ── Safe migrations: only ALTER if column doesn't already exist ──────────────

$migrations = [
    [
        "table"  => "pharmacists",
        "column" => "custom_password",
        "sql"    => "ALTER TABLE pharmacists ADD COLUMN custom_password VARCHAR(255) NULL DEFAULT NULL"
    ],
    [
        "table"  => "pharmacists",
        "column" => "is_first_login",
        "sql"    => "ALTER TABLE pharmacists ADD COLUMN is_first_login TINYINT(1) NOT NULL DEFAULT 1"
    ],
];

foreach ($migrations as $m) {
    $check = $conn->query(
        "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME   = '{$m['table']}'
           AND COLUMN_NAME  = '{$m['column']}'"
    );
    if ($check && $check->num_rows === 0) {
        $conn->query($m['sql']);
    }
}
?>