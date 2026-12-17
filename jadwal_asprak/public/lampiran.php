<?php
declare(strict_types=1);
require __DIR__ . '/fungsi.php';
session_start(['use_strict_mode' => true]);
$db = require __DIR__ . '/koneksi.php';
$akun = row('SELECT id_dosen,id_asisten FROM akun WHERE id_akun=?', [$_SESSION['akun'] ?? 0]);

// Jenis lampiran menentukan tabel dan siapa yang boleh mengaksesnya.
$jenis = $_GET['jenis'] ?? '';
$pilihan = [
    'izin' => [
        'tabel' => 'lampiran_laporan',
        'kunci' => 'id_lampiran_laporan',
        'induk' => 'id_laporan',
        'nama' => 'berkas',
        'lokasi' => 'lokasi',
        'relasi' => 'laporan_ketidakhadiran x JOIN jadwal_sesi j USING(id_jadwal)
                      JOIN sesi_praktikum s USING(id_sesi) JOIN kelas_praktikum k ON k.id_kelas=s.id_kelas',
        'akses_asprak' => 'x.id_asisten=?',
    ],
    'pelaksanaan' => [
        'tabel' => 'lampiran_pelaksanaan',
        'kunci' => 'id_lampiran_pelaksanaan',
        'induk' => 'id_pelaksanaan',
        'nama' => 'berkas',
        'lokasi' => 'lokasi',
        'relasi' => 'pelaksanaan_sesi x JOIN jadwal_sesi j USING(id_jadwal)
                      JOIN sesi_praktikum s USING(id_sesi) JOIN kelas_praktikum k USING(id_kelas)',
        'akses_asprak' => 'EXISTS (SELECT 1 FROM penugasan_asisten pa WHERE pa.id_kelas=k.id_kelas AND pa.id_asisten=?)',
    ],
    'modul' => [
        'tabel' => 'lampiran_modul',
        'kunci' => 'id_lampiran_modul',
        'induk' => 'id_modul',
        'nama' => 'nama_berkas',
        'lokasi' => 'lokasi_berkas',
        'relasi' => 'modul_praktikum x JOIN kelas_praktikum k USING(kode_mk) JOIN sesi_praktikum s USING(id_kelas)',
        'akses_asprak' => 'EXISTS (SELECT 1 FROM penugasan_asisten pa WHERE pa.id_kelas=k.id_kelas AND pa.id_asisten=?)',
    ],
];

if (!$akun || !is_string($jenis) || !isset($pilihan[$jenis])) {
    http_response_code(403);
    exit('Lampiran tidak tersedia untuk akunmu.');
}

$cfg = $pilihan[$jenis];
$dosen = $akun['id_dosen'] !== null;
$aktor = $dosen ? $akun['id_dosen'] : $akun['id_asisten'];
$akses = $dosen ? 'k.id_dosen=?' : $cfg['akses_asprak'];
extract($cfg, EXTR_SKIP);
$idSesi = (int) ($_GET['sesi'] ?? 0);
$indukId = (int) ($_GET['induk'] ?? 0);
$terkait = row("SELECT s.id_sesi FROM $relasi WHERE s.id_sesi=? AND x.$induk=? AND $akses LIMIT 1",
    [$idSesi, $indukId, $aktor]);

if (!$terkait) {
    http_response_code(403);
    exit('Lampiran tidak tersedia untuk sesi ini.');
}

// Berkas disimpan di luar folder public melalui nama acak buatan server.
$direktori = dirname(__DIR__) . '/storage/';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $path = null;
    try {
        pastikan(isset($_SESSION['token']) && hash_equals($_SESSION['token'], input('token')), 'Muat ulang sesi lalu coba lagi.');
        pastikan(($jenis !== 'modul' || $dosen) && ($jenis !== 'izin' || !$dosen), 'Akunmu hanya bisa melihat lampiran ini.');
        $file = $_FILES['berkas'] ?? [];
        pastikan(($file['error'] ?? null) === UPLOAD_ERR_OK && $file['size'] <= 2 * 1024 * 1024,
            'Pilih satu berkas PDF, JPG atau PNG maksimal 2 MB.');
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $ext = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'][$mime] ?? null;
        pastikan($ext !== null, 'Format berkas harus PDF, JPG, atau PNG.');
        $namaSimpan = bin2hex(random_bytes(20)) . '.' . $ext;
        $path = $direktori . $namaSimpan;
        pastikan(move_uploaded_file($file['tmp_name'], $path), 'Berkas gagal disimpan.');
        $namaBerkas = preg_replace('/[^a-zA-Z0-9._ -]/', '_', basename($file['name']));
        sql("INSERT INTO $tabel ($induk,$nama,$lokasi,tanggal_unggah) VALUES (?,?,?,CURRENT_DATE)",
            [$indukId, substr($namaBerkas, 0, 110), $namaSimpan]);
        $_SESSION['pesan'] = 'Lampiran berhasil diunggah.';
    } catch (Throwable $error) {
        if ($path !== null && is_file($path)) {
            unlink($path);
        }
        $_SESSION['pesan'] = $error instanceof DomainException ? $error->getMessage() : 'Lampiran gagal diproses.';
    }
    pindah('index.php?sesi=' . $idSesi);
}
// Unduhan hanya dilayani setelah akun dan hubungan berkas dengan sesi diperiksa.
$file = row("SELECT $nama AS nama,$lokasi AS lokasi FROM $tabel WHERE $kunci=? AND $induk=?",
    [(int) ($_GET['id'] ?? 0), $indukId]);
if (!$file || !preg_match('/^[a-f0-9]{40}\.(pdf|jpg|png)$/D', $file['lokasi']) || !is_file($direktori . $file['lokasi'])) {
    http_response_code(404);
    exit('Berkas belum tersedia.');
}
$unduh = preg_replace('/[^a-zA-Z0-9._ -]/', '_', $file['nama']);
header('X-Content-Type-Options: nosniff');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $unduh . '"');
readfile($direktori . $file['lokasi']);
