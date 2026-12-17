<?php
$programStudi = rows("SELECT DISTINCT p.id_prodi,p.nama_prodi
    FROM kelas_praktikum k JOIN program_studi p USING(id_prodi)
    WHERE $akses ORDER BY p.nama_prodi", [$aktor]);
$tampilkanFilter = count($programStudi) > 1;
$idProdiAkses = array_map('intval', array_column($programStudi, 'id_prodi'));
if (!$tampilkanFilter || !in_array($prodi, $idProdiAkses, true)) {
    $prodi = 0;
}
// Tampilkan satu baris per sesi dengan versi jadwal terakhir yang tersimpan.
$daftar = rows("SELECT s.*,k.kelas,m.mata_kuliah,p.kode_prodi,j.tanggal,j.jam_mulai,j.jam_selesai,r.ruang
    FROM sesi_praktikum s JOIN kelas_praktikum k USING(id_kelas) JOIN mata_kuliah m USING(kode_mk)
    JOIN program_studi p USING(id_prodi)
    LEFT JOIN jadwal_sesi j ON j.id_jadwal=(SELECT x.id_jadwal FROM jadwal_sesi x
        WHERE x.id_sesi=s.id_sesi ORDER BY nomor_versi_jadwal DESC LIMIT 1)
    LEFT JOIN ruang_praktikum r ON r.id_ruang=j.id_ruang
    WHERE $akses AND (?=0 OR p.id_prodi=?) ORDER BY j.tanggal DESC,j.jam_mulai", [$aktor,$prodi,$prodi]);
?>
<div class="page-intro">
    <div>
        <h1><?= e($judulHalaman) ?></h1>
        <p><?= $dosen ? 'Lihat sesi yang kamu ampu dan tangani perubahan jadwal.' : 'Lihat jadwal tugas, ajukan izin, dan tanggapi usulan jadwal.' ?></p>
    </div>
    <?php if ($dosen): ?>
        <a class="button" href="index.php?menu=kelas#tambah-jadwal">+ Tambah jadwal</a>
    <?php endif; ?>
</div>
<section>
    <div class="row section-head">
        <h2>Daftar sesi</h2>
        <?php if ($tampilkanFilter): ?>
            <form method="get">
                <label>Program studi
                    <select name="prodi">
                        <option value="0">Semua prodi</option>
                        <?php foreach ($programStudi as $p): ?>
                            <option value="<?= e($p['id_prodi']) ?>" <?= $prodi === (int) $p['id_prodi'] ? 'selected' : '' ?>><?= e($p['nama_prodi']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button class="quiet">Tampilkan</button>
            </form>
        <?php endif; ?>
    </div>
    <?php if (!$daftar): ?>
        <p class="empty"><?= $prodi ? 'Belum ada sesi untuk prodi ini.' : 'Belum ada sesi untuk akun ini.' ?></p>
    <?php else: ?>
        <div class="scroll">
            <table>
                <thead><tr><th scope="col">Sesi</th><th scope="col">Jadwal terbaru</th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($daftar as $item): ?>
                    <tr>
                        <td>
                            <strong><?= e($item['topik']) ?></strong>
                            <small>Pertemuan <?= e($item['nomor_pertemuan']) ?> · <?= e($item['mata_kuliah']) ?></small>
                            <small><?= e($item['kode_prodi']) ?> · Kelas <?= e($item['kelas']) ?></small>
                        </td>
                        <td>
                            <?= e(tanggalTampil($item['tanggal'])) ?>
                            <?php if ($item['tanggal']): ?>
                                <small><?= e(substr($item['jam_mulai'],0,5)) ?>–<?= e(substr($item['jam_selesai'],0,5)) ?> · <?= e($item['ruang']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?php lencanaStatus($item['status_sesi']); ?></td>
                        <td><a class="button quiet" href="?sesi=<?= e($item['id_sesi']) ?>">Buka sesi</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
