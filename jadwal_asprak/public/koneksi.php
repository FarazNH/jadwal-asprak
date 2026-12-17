<?php
declare(strict_types=1);

// Buka koneksi MySQL dengan akun aplikasi yang dibuat oleh pasang.sql.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = new mysqli(
    '127.0.0.1',
    'jadwal_asprak_app',
    'AsprakDemo!2026',
    'jadwal_asprak',
    3306
);
$db->set_charset('utf8mb4');
return $db;
