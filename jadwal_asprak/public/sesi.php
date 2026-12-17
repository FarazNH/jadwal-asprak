<?php
// Ambil riwayat jadwal dari yang terbaru dan daftar asisten kelas.
$riwayat = rows('SELECT j.*,r.ruang FROM jadwal_sesi j JOIN ruang_praktikum r USING(id_ruang)
                 WHERE j.id_sesi=? ORDER BY j.nomor_versi_jadwal DESC', [$idSesi]);
$jadwal = $riwayat[0] ?? null;
$asisten = rows('SELECT a.id_asisten,a.asisten FROM penugasan_asisten p JOIN asisten_praktikum a USING(id_asisten)
                WHERE p.id_kelas=? ORDER BY a.asisten', [$sesi['id_kelas']]);
$aktif = !in_array($sesi['status_sesi'], ['batal','terlaksana'], true);
?>
<p class="back"><a href="index.php">← Kembali ke daftar sesi</a></p>
<section class="detail-head">
    <div class="row">
        <div>
            <h1><?= e($sesi['topik']) ?></h1>
            <p><?= e($sesi['nama_prodi']) ?> · <?= e($sesi['mata_kuliah']) ?> · Kelas <?= e($sesi['kelas']) ?> · Pertemuan <?= e($sesi['nomor_pertemuan']) ?></p>
        </div>
        <?php lencanaStatus($sesi['status_sesi']); ?>
    </div>
<p>Asprak ditugaskan <strong><?= e(implode(', ',array_column($asisten,'asisten')) ?: 'Belum ada') ?></strong></p>
<div class="scroll"><table><thead><tr><th>Jadwal</th><th>Tanggal</th><th>Jam</th><th>Ruang</th></tr></thead><tbody>
<?php foreach ($riwayat as $item): ?>
<tr><td>Versi <?= e($item['nomor_versi_jadwal']) ?><?= $item === $jadwal ? ' · terbaru' : '' ?></td>
<td><?= e(tanggalTampil($item['tanggal'])) ?></td><td><?= e(substr($item['jam_mulai'],0,5)) ?>–<?= e(substr($item['jam_selesai'],0,5)) ?></td>
<td><?= e($item['ruang']) ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
</section>
<?php if (!$jadwal): return; endif;
$j = $jadwal['id_jadwal'];
// Dosen melihat izin kelasnya. Asisten hanya melihat laporannya sendiri.
$izin = rows('SELECT l.*,a.asisten,j.nomor_versi_jadwal FROM laporan_ketidakhadiran l
    JOIN asisten_praktikum a USING(id_asisten) JOIN jadwal_sesi j USING(id_jadwal)
    WHERE j.id_sesi=? AND (?=1 OR l.id_asisten=?) ORDER BY l.waktu_pengajuan DESC',
    [$idSesi,(int)$dosen,$akun['id_asisten']]);
$izinAktif = array_filter($izin,static fn($l) => (int)$l['id_jadwal'] === (int)$j);
$usulan = row('SELECT u.*,r.ruang FROM usulan_jadwal_baru u JOIN keputusan_sesi k USING(id_keputusan)
    JOIN ruang_praktikum r ON r.id_ruang=u.id_ruang WHERE k.id_jadwal=? AND u.id_jadwal_hasil IS NULL
    AND k.id_keputusan=(SELECT MAX(k2.id_keputusan) FROM keputusan_sesi k2 WHERE k2.id_jadwal=k.id_jadwal)', [$j]);
$ruang = rows('SELECT id_ruang,ruang FROM ruang_praktikum ORDER BY ruang');
?>
<section><h2><?= $dosen ? 'Laporan izin asprak' : 'Izin saya' ?></h2>
<?php if (!$izin): ?><p>Belum ada laporan izin.</p><?php endif; ?>
<?php foreach ($izin as $item): ?>
    <p><strong><?= e($item['asisten']) ?> · Versi <?= e($item['nomor_versi_jadwal']) ?></strong><br>
    <?= e($item['alasan']) ?><br><small><?= e($item['waktu_pengajuan']) ?> · <?= e($item['status_laporan']) ?></small></p>
    <?php lampiran('izin',$idSesi,(int)$item['id_laporan'],
        rows('SELECT id_lampiran_laporan AS id,berkas AS nama,lokasi FROM lampiran_laporan WHERE id_laporan=?',[$item['id_laporan']]),!$dosen); ?>
<?php endforeach; ?>
<?php foreach (rows('SELECT k.jenis_keputusan,k.catatan_dosen,j.nomor_versi_jadwal
    FROM keputusan_sesi k JOIN jadwal_sesi j USING(id_jadwal) WHERE j.id_sesi=? ORDER BY k.id_keputusan DESC', [$idSesi]) as $k): ?>
    <p>Keputusan versi <?= e($k['nomor_versi_jadwal']) ?> · <strong><?= e(str_replace('_',' ',$k['jenis_keputusan'])) ?></strong>
    <small><?= e($k['catatan_dosen']) ?></small></p>
<?php endforeach; ?>
<?php if (!$dosen && $aktif && !$izinAktif): ?>
    <?php jadwalForm('izin',$jadwal); ?>
    <label>Kategori<?php pilihan('kategori',rows('SELECT * FROM kategori_ketidakhadiran ORDER BY kategori'),'id_kategori_absen','kategori'); ?></label>
    <label>Alasan<textarea name="alasan" required></textarea></label><button>Ajukan izin</button></form>
<?php endif; ?>
<?php if ($dosen && $aktif && $izinAktif): ?>
    <?php $semuaIzin = count($izinAktif) === count($asisten); ?>
    <p><?= count($izinAktif) ?> dari <?= count($asisten) ?> asprak mengajukan izin untuk jadwal terbaru.</p>
    <details <?= $usulan === null ? 'open' : '' ?>><summary>Simpan keputusan sesi</summary>
    <?php if ($semuaIzin): ?>
        <?php jadwalForm('putusan',$jadwal); ?><input type="hidden" name="jenis" value="jadwal_ulang">
        <?php waktuForm($ruang); ?>
        <label>Catatan<input name="catatan"></label><button>Kirim usulan jadwal</button></form>
        <hr>
        <?php jadwalForm('putusan',$jadwal); ?><input type="hidden" name="jenis" value="batal">
        <label>Catatan pembatalan<input name="catatan" required></label><button class="danger">Batalkan sesi</button></form>
    <?php else: ?>
        <?php jadwalForm('putusan',$jadwal); ?><input type="hidden" name="jenis" value="tetap">
        <label>Catatan<input name="catatan"></label><button>Sesi tetap berjalan</button></form>
    <?php endif; ?>
    </details>
<?php endif; ?>
</section>
<!-- Usulan menampilkan tindakan yang berbeda untuk dosen dan asisten. -->
<?php if ($aktif && $usulan): ?>
    <section><h2>Usulan jadwal baru</h2>
    <p><?= e($usulan['tanggal_usulan_sesi']) ?> · <?= e($usulan['jam_mulai']) ?>–<?= e($usulan['jam_selesai']) ?> · <?= e($usulan['ruang']) ?></p>
    <?php
    $respons = rows('SELECT t.*,a.asisten FROM tanggapan_usulan_jadwal t JOIN asisten_praktikum a USING(id_asisten)
                     WHERE t.id_usulan=? AND (?=1 OR t.id_asisten=?)', [$usulan['id_usulan'],(int)$dosen,$akun['id_asisten']]);
    foreach ($respons as $r): ?>
        <p><?= e($r['asisten']) ?> · <?= e(str_replace('_',' ',$r['status_ketersediaan'])) ?> · <?= e($r['catatan']) ?></p>
    <?php endforeach; ?>
    <?php jadwalForm($dosen?'tetapkan':'tanggapi',$jadwal); ?>
    <input type="hidden" name="usulan" value="<?= e($usulan['id_usulan']) ?>">
    <?php if (!$dosen): ?>
        <label>Ketersediaan<select name="tersedia"><option value="tersedia">Bisa hadir</option><option value="tidak_tersedia">Tidak bisa hadir</option></select></label>
        <label>Catatan<input name="catatan"></label><button>Simpan tanggapan</button>
    <?php else: ?><button>Tetapkan jadwal baru</button><?php endif; ?>
    </form></section>
<?php endif; ?>
<?php
// Pelaksanaan dan modul ditampilkan setelah bagian izin dan penjadwalan.
$p = row('SELECT p.*,j.ringkasan_materi FROM pelaksanaan_sesi p LEFT JOIN jurnal_praktikum j USING(id_pelaksanaan)
          WHERE p.id_jadwal=?', [$j]);
$modul = rows('SELECT m.*,ms.id_sesi FROM modul_praktikum m LEFT JOIN modul_sesi ms
    ON ms.id_modul=m.id_modul AND ms.id_sesi=? WHERE m.kode_mk=? ORDER BY m.judul', [$idSesi,$sesi['kode_mk']]);
?>
<?php $agenda = rows('SELECT urutan,kegiatan,durasi_rencana FROM agenda_sesi WHERE id_sesi=? ORDER BY urutan', [$idSesi]); ?>
<section>
    <h2>Agenda sesi</h2>
    <?php if (!$agenda): ?><p>Belum ada agenda.</p><?php endif; ?>
    <?php foreach ($agenda as $kegiatan): ?>
        <p class="record"><?= e($kegiatan['urutan']) ?>. <?= e($kegiatan['kegiatan']) ?> · <?= e($kegiatan['durasi_rencana']) ?> menit</p>
    <?php endforeach; ?>
    <?php if ($dosen && $aktif): ?>
        <details>
            <summary>Tambah agenda</summary>
            <?php jadwalForm('agenda',$jadwal); ?>
                <label>Kegiatan<input name="kegiatan" maxlength="120" required></label>
                <label>Durasi (menit)<input type="number" name="durasi" min="1" required></label>
                <button>Simpan agenda</button>
            </form>
        </details>
    <?php endif; ?>
</section>
<?php if ($modul): ?>
    <section><h2>Modul praktikum</h2>
    <?php foreach ($modul as $m): ?>
        <p><strong><?= e($m['judul']) ?></strong> · <?= e($m['deskripsi']) ?></p>
        <?php lampiran('modul',$idSesi,(int)$m['id_modul'],
            rows('SELECT id_lampiran_modul AS id,nama_berkas AS nama,lokasi_berkas AS lokasi FROM lampiran_modul WHERE id_modul=?',[$m['id_modul']]),$dosen); ?>
    <?php endforeach; ?>
    </section>
<?php endif; ?>
<?php if ($aktif && !$usulan): ?>
    <section><details><summary>Catat pelaksanaan sesi</summary>
    <?php jadwalForm('laksana',$jadwal); ?>
    <label>Mulai<input type="datetime-local" name="mulai" required value="<?= e($jadwal['tanggal'].'T'.substr($jadwal['jam_mulai'],0,5)) ?>"></label>
    <label>Selesai<input type="datetime-local" name="selesai" required value="<?= e($jadwal['tanggal'].'T'.substr($jadwal['jam_selesai'],0,5)) ?>"></label>
    <label>Ringkasan materi<textarea name="materi" required></textarea></label>
    <label>Catatan<textarea name="catatan"></textarea></label>
    <fieldset><legend>Asprak yang hadir</legend>
    <?php foreach ($asisten as $a): ?>
        <label><span><input type="checkbox" name="hadir[]" value="<?= e($a['id_asisten']) ?>"> <?= e($a['asisten']) ?></span></label>
    <?php endforeach; ?>
    </fieldset><fieldset><legend>Modul yang digunakan</legend>
    <?php foreach ($modul as $m): ?>
        <label><span><input type="checkbox" name="modul[]" value="<?= e($m['id_modul']) ?>" <?= $m['id_sesi'] ? 'checked' : '' ?>> <?= e($m['judul']) ?></span></label>
    <?php endforeach; ?>
    </fieldset><button>Simpan pelaksanaan</button></form></details></section>
<?php elseif ($p): ?>
    <section><h2>Pelaksanaan dan kehadiran</h2>
    <p><?= e($p['waktu_mulai']) ?> sampai <?= e($p['waktu_selesai']) ?></p>
    <p><?= e($p['ringkasan_materi']) ?> · <?= e($p['catatan_pelaksanaan']) ?></p>
    <p>Modul <?= e(implode(', ',array_column(array_filter($modul,static fn($m) => $m['id_sesi'] !== null),'judul')) ?: 'Belum dicatat') ?></p>
    <?php foreach (rows('SELECT a.asisten,h.status_hadir FROM kehadiran_asisten h JOIN asisten_praktikum a USING(id_asisten)
                         WHERE id_pelaksanaan=?', [$p['id_pelaksanaan']]) as $h): ?>
        <p><?= e($h['asisten']) ?> · <?= e(str_replace('_',' ',$h['status_hadir'])) ?></p>
    <?php endforeach; ?>
    </section>
    <section><h2>Lampiran pelaksanaan</h2>
    <?php lampiran('pelaksanaan',$idSesi,(int)$p['id_pelaksanaan'],
        rows('SELECT id_lampiran_pelaksanaan AS id,berkas AS nama,lokasi FROM lampiran_pelaksanaan WHERE id_pelaksanaan=?',[$p['id_pelaksanaan']]),true); ?>
    </section>
    <section><h2>Kendala dan tindak lanjut</h2>
    <?php foreach (rows('SELECT k.*,c.kategori FROM kendala_praktikum k JOIN kategori_kendala c USING(id_kategori_kendala)
        WHERE id_pelaksanaan=?', [$p['id_pelaksanaan']]) as $k): ?>
        <h3><?= e($k['kategori']) ?> · <?= e($k['status']) ?></h3><p><?= e($k['deskripsi_kendala']) ?></p>
        <?php foreach (rows('SELECT * FROM tindak_lanjut_kendala WHERE id_kendala=? ORDER BY id_tindak_lanjut DESC',[$k['id_kendala']]) as $t): ?>
            <p><?= e($t['tindakan']) ?> · <?= e($t['target_penyelesaian']) ?> · <?= e($t['status']) ?></p>
        <?php endforeach; ?>
        <details><summary>Tambah tindak lanjut</summary>
        <?php jadwalForm('tindak',$jadwal); ?><input type="hidden" name="kendala" value="<?= e($k['id_kendala']) ?>">
        <label>Tindakan<input name="tindakan" required></label><label>Target<input name="target" type="date" required></label>
        <label>Status<select name="status"><option value="diproses">Diproses</option><option value="selesai">Selesai</option></select></label>
        <button>Simpan tindak lanjut</button></form></details>
    <?php endforeach; ?>
    <?php jadwalForm('kendala',$jadwal); ?>
    <label>Kategori<?php pilihan('kategori',rows('SELECT * FROM kategori_kendala'),'id_kategori_kendala','kategori'); ?></label>
    <label>Kendala<textarea name="deskripsi" required></textarea></label><button>Catat kendala</button></form>
    </section>
<?php endif; ?>
