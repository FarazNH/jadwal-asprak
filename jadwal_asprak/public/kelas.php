<?php
// Daftar ini hanya memuat kelas milik dosen yang sedang masuk.
$kelas = rows("SELECT k.id_kelas, k.kelas, m.mata_kuliah, p.kode_prodi,
    CONCAT(m.mata_kuliah,' · ',p.kode_prodi,' · Kelas ',k.kelas) AS label
    FROM kelas_praktikum k JOIN mata_kuliah m USING(kode_mk) JOIN program_studi p USING(id_prodi)
    WHERE k.id_dosen=? ORDER BY p.kode_prodi,k.kelas", [$aktor]);
$asistenTersedia = rows("SELECT id_asisten,CONCAT(asisten,' · ',nim) AS label FROM asisten_praktikum JOIN akun USING(id_asisten) ORDER BY asisten");
?>
<div class="page-intro">
    <div>
        <h1>Kelas dan penugasan</h1>
        <p>Atur asisten untuk kelas yang kamu ampu dan buat jadwal sesi.</p>
    </div>
    <?php if ($kelas): ?><a class="button" href="#tambah-jadwal">+ Tambah jadwal</a><?php endif; ?>
</div>
<?php if (!$kelas): ?>
    <section><p class="empty">Belum ada kelas yang diampu akun ini.</p></section>
<?php else: ?>
    <div class="class-grid">
    <?php foreach ($kelas as $item): ?>
        <section>
            <span class="badge"><?= e($item['kode_prodi']) ?> · Kelas <?= e($item['kelas']) ?></span>
            <h2><?= e($item['mata_kuliah']) ?></h2>
            <h3>Asisten yang ditugaskan</h3>
            <?php $anggota = rows('SELECT a.id_asisten,a.asisten FROM penugasan_asisten p
                JOIN asisten_praktikum a USING(id_asisten) WHERE p.id_kelas=? ORDER BY a.asisten', [$item['id_kelas']]); ?>
            <?php if (!$anggota): ?><p class="empty">Belum ada asisten.</p><?php endif; ?>
            <ul class="roster">
            <?php foreach ($anggota as $orang): ?>
                <li>
                    <strong><?= e($orang['asisten']) ?></strong>
                    <?php form('lepas'); ?>
                        <input type="hidden" name="kelas" value="<?= e($item['id_kelas']) ?>">
                        <input type="hidden" name="asisten" value="<?= e($orang['id_asisten']) ?>">
                        <button class="danger quiet" aria-label="Lepas penugasan <?= e($orang['asisten']) ?>">Lepas</button>
                    </form>
                </li>
            <?php endforeach; ?>
            </ul>
            <details>
                <summary>Tambah asisten</summary>
                <?php form('tugas'); ?>
                    <input type="hidden" name="kelas" value="<?= e($item['id_kelas']) ?>">
                    <label>Asisten<?php pilihan('asisten',$asistenTersedia,'id_asisten','label'); ?></label>
                    <button>Simpan penugasan</button>
                </form>
            </details>
        </section>
    <?php endforeach; ?>
    </div>
    <!-- Formulir jadwal diakses lewat tombol di bagian atas halaman. -->
    <section id="tambah-jadwal">
        <h2>Tambah jadwal praktikum</h2>
        <?php form('buat'); ?>
            <label>Kelas<?php pilihan('kelas',$kelas,'id_kelas','label'); ?></label>
            <label>Pertemuan<input type="number" name="nomor" min="1" required></label>
            <label>Topik<input name="topik" maxlength="120" required></label>
            <?php waktuForm(rows('SELECT id_ruang,ruang FROM ruang_praktikum ORDER BY ruang')); ?>
            <button>Simpan jadwal</button>
        </form>
    </section>
<?php endif; ?>
