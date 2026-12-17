<?php
declare(strict_types=1);
// Baca sesi login, tentukan hak akses, dan arahkan formulir ke handler.
require __DIR__ . '/fungsi.php';

date_default_timezone_set('Asia/Jakarta');
session_name('JADWALASPRAK');
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);
$_SESSION['token'] ??= bin2hex(random_bytes(32));
$pesan = $_SESSION['pesan'] ?? '';
unset($_SESSION['pesan']);
$idSesi = (int) ($_GET['sesi'] ?? 0);
$prodi = (int) ($_GET['prodi'] ?? 0);
$menu = ($_GET['menu'] ?? '') === 'kelas' ? 'kelas' : 'jadwal';
$sesi = $akun = null;
$gagal = '';

try {
    $db = require __DIR__ . '/koneksi.php';
    if (isset($_SESSION['akun'])) {
        $akun = row('SELECT a.id_akun,a.id_dosen,a.id_asisten,COALESCE(d.dosen,p.asisten) AS nama
                     FROM akun a LEFT JOIN dosen d USING(id_dosen)
                     LEFT JOIN asisten_praktikum p USING(id_asisten) WHERE a.id_akun=?', [$_SESSION['akun']]);
    }
    $dosen = $akun !== null && $akun['id_dosen'] !== null;
    $akses = $dosen ? 'k.id_dosen=?'
        : 'EXISTS (SELECT 1 FROM penugasan_asisten pa WHERE pa.id_kelas=k.id_kelas AND pa.id_asisten=?)';
    $aktor = $dosen ? $akun['id_dosen'] : ($akun['id_asisten'] ?? null);
    if ($akun && $idSesi) {
        $sesi = row("SELECT s.*,k.kode_mk,k.kelas,m.mata_kuliah,p.nama_prodi FROM sesi_praktikum s
            JOIN kelas_praktikum k USING(id_kelas) JOIN mata_kuliah m USING(kode_mk)
            JOIN program_studi p USING(id_prodi) WHERE s.id_sesi=? AND $akses", [$idSesi,$aktor]);
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require __DIR__ . '/aksi.php';
    }
} catch (DomainException $error) {
    $gagal = $error->getMessage();
} catch (mysqli_sql_exception $error) {
    error_log($error->getMessage());
    $gagal = match ((int)$error->getCode()) {
        1062 => 'Data sudah tercatat. Gunakan pertemuan yang berbeda atau lihat riwayat sesi.',
        1045, 1049, 1146, 2002 => 'Cek MySQL Laragon dan jalankan skrip SQL sesuai MULAI-DI-SINI.txt.',
        default => 'Data gagal diproses. Rincian tersedia di log PHP.',
    };
    if (in_array((int)$error->getCode(), [1045,1049,1146,2002], true)) {
        $db = null;
    }
}

// Isian yang sama dipakai saat membuat jadwal dan mengusulkan jadwal baru.
function waktuForm(array $ruang): void
{
    ?>
    <label>Tanggal<input type="date" name="tanggal" required></label>
    <label>Mulai<input type="time" name="mulai" required></label>
    <label>Selesai<input type="time" name="selesai" required></label>
    <label>Ruang<?php pilihan('ruang',$ruang,'id_ruang','ruang'); ?></label>
    <?php
}

// Versi jadwal dikirim kembali agar perubahan yang sudah kedaluwarsa bisa ditolak.
function jadwalForm(string $aksi, array $jadwal): void
{
    form($aksi);
    echo '<input type="hidden" name="jadwal" value="' . e($jadwal['id_jadwal']) . '">';
}
$judulHalaman = $akun && $dosen ? 'Jadwal praktikum' : 'Jadwal saya';
if ($menu === 'kelas' && ($dosen ?? false)) {
    $judulHalaman = 'Kelas dan penugasan';
}
$bagianAktif = $idSesi || $menu !== 'kelas' ? 'jadwal' : 'kelas';
require __DIR__ . '/kepala.php';
?>
<main class="shell">
    <?php if ($gagal): ?>
        <p class="notice error" role="alert"><?= e($gagal) ?></p>
    <?php endif; ?>
    <?php if ($pesan): ?>
        <p class="notice" role="status"><?= e($pesan) ?></p>
    <?php endif; ?>

    <?php if (!isset($db)): ?>
        <section><h1>Database belum siap</h1><p>Pastikan MySQL sudah berjalan dan skrip pemasangan sudah diimpor.</p></section>
    <?php elseif (!$akun): ?>
        <!-- Halaman login ditampilkan sebelum data kelas dimuat. -->
        <div class="login-layout">
            <aside class="login-intro">
                <h1>Jadwal dan kehadiran praktikum</h1>
                <p>Kelola sesi, penugasan, dan izin asisten praktikum Ilkom dan Pilkom.</p>
                <div class="calendar-art" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i></div>
            </aside>
            <section class="login">
                <h2>Masuk ke akun</h2>
                <?php form('login'); ?>
                    <label>Email<input type="email" name="email" required autocomplete="username"></label>
                    <label>Kata sandi<input type="password" name="sandi" required autocomplete="current-password"></label>
                    <button>Masuk</button>
                </form>
            </section>
        </div>
    <?php elseif ($idSesi && !$sesi): ?>
        <section><h1>Sesi tidak tersedia</h1><p><a href="index.php">Kembali ke daftar jadwal</a></p></section>
    <?php elseif ($idSesi): ?>
        <?php require __DIR__ . '/sesi.php'; ?>
    <?php elseif ($menu === 'kelas' && $dosen): ?>
        <?php require __DIR__ . '/kelas.php'; ?>
    <?php else: ?>
        <?php require __DIR__ . '/jadwal.php'; ?>
    <?php endif; ?>
</main>
</body>
</html>
