<?php
declare(strict_types=1);
require __DIR__ . '/fungsi.php';
session_name('JADWALASPRAK');
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);
$_SESSION['token'] ??= bin2hex(random_bytes(32));
$db = require __DIR__ . '/koneksi.php';
// Hanya akun dosen yang dapat membuka laporan.
$akun = row('SELECT a.id_dosen,d.dosen AS nama FROM akun a JOIN dosen d USING(id_dosen) WHERE a.id_akun=?', [$_SESSION['akun'] ?? 0]);
if (!$akun || $akun['id_dosen'] === null) {
    http_response_code(403);
    exit('Halaman ini untuk dosen pengampu.');
}
$id = $akun['id_dosen'];
// Ketiga rekap menggunakan JOIN dan agregasi untuk kelas dosen aktif.
$laporan = [
    ['Pelaksanaan per prodi',['Prodi','Jumlah sesi','Terlaksana'],
     rows('SELECT p.nama_prodi, COUNT(DISTINCT s.id_sesi), COUNT(DISTINCT CASE WHEN pe.id_pelaksanaan IS NOT NULL THEN s.id_sesi END)
           FROM kelas_praktikum k JOIN program_studi p USING(id_prodi) LEFT JOIN sesi_praktikum s USING(id_kelas)
           LEFT JOIN jadwal_sesi j USING(id_sesi) LEFT JOIN pelaksanaan_sesi pe USING(id_jadwal)
           WHERE k.id_dosen=? GROUP BY p.id_prodi,p.nama_prodi', [$id])],
    ['Izin per asprak',['Asprak','Jumlah laporan'],
     rows('SELECT a.asisten,COUNT(l.id_laporan) FROM kelas_praktikum k JOIN penugasan_asisten pa USING(id_kelas)
           JOIN asisten_praktikum a USING(id_asisten) LEFT JOIN laporan_ketidakhadiran l
           ON l.id_kelas=k.id_kelas AND l.id_asisten=a.id_asisten WHERE k.id_dosen=?
           GROUP BY a.id_asisten,a.asisten', [$id])],
    ['Perubahan jadwal',['Topik','Tanggal awal','Tanggal baru','Tanggapan','Tersedia'],
     rows("SELECT s.topik,j.tanggal AS tanggal_awal,b.tanggal AS tanggal_baru,COUNT(t.id_tanggapan),
           SUM(CASE WHEN t.status_ketersediaan='tersedia' THEN 1 ELSE 0 END)
           FROM usulan_jadwal_baru u JOIN keputusan_sesi d USING(id_keputusan)
           JOIN jadwal_sesi j ON j.id_jadwal=d.id_jadwal JOIN jadwal_sesi b ON b.id_jadwal=u.id_jadwal_hasil
           JOIN sesi_praktikum s ON s.id_sesi=j.id_sesi JOIN kelas_praktikum k USING(id_kelas)
           LEFT JOIN tanggapan_usulan_jadwal t USING(id_usulan) WHERE k.id_dosen=?
           GROUP BY u.id_usulan,s.topik,j.tanggal,b.tanggal ORDER BY b.tanggal DESC", [$id])],
];
$dosen = true;
$judulHalaman = 'Rekap praktikum';
$bagianAktif = 'rekap';
require __DIR__ . '/kepala.php';
?>
<main class="shell">
    <div class="page-intro">
        <div><h1>Rekap praktikum</h1><p>Ringkasan kelas yang kamu ampu.</p></div>
    </div>
    <?php foreach ($laporan as [$judul,$kolom,$data]): ?>
        <section>
            <h2><?= e($judul) ?></h2>
            <?php if (!$data): ?>
                <p class="empty">Belum ada data untuk rekap ini.</p>
            <?php else: ?>
                <div class="scroll">
                    <table>
                        <thead><tr>
                            <?php foreach ($kolom as $k): ?><th scope="col"><?= e($k) ?></th><?php endforeach; ?>
                        </tr></thead>
                        <tbody>
                            <?php foreach ($data as $baris): ?>
                                <tr><?php foreach ($baris as $nilai): ?><td><?= e($nilai) ?></td><?php endforeach; ?></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
</main>
</body>
</html>
