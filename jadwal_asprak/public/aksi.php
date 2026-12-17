<?php
declare(strict_types=1);

// Pilih aksi sesuai formulir dan pastikan formulir berasal dari sesi pengguna.
$aksi = input('aksi');
pastikan(hash_equals($_SESSION['token'], input('token')), 'Muat ulang halaman lalu coba lagi.');

// Verifikasi sandi dengan hash di database sebelum mengubah sesi login.
if ($aksi === 'login') {
    $identitas = input('identitas') ?: input('email');
    $emailDosen = match (strtolower($identitas)) {
        'dosen-ilkom', 'dosen.ilkom@example.test' => 'dosen@example.test',
        'dosen-pilkom' => 'dosen.pilkom@example.test',
        default => null,
    };
    if ($emailDosen !== null) {
        $calonAkun = row('SELECT id_akun, sandi FROM akun WHERE email=? AND id_dosen IS NOT NULL', [$emailDosen]);
    } elseif (filter_var($identitas, FILTER_VALIDATE_EMAIL)) {
        $calonAkun = row('SELECT id_akun, sandi FROM akun WHERE email=?', [$identitas]);
    } else {
        $calonAkun = row('SELECT a.id_akun, a.sandi FROM akun a JOIN asisten_praktikum p USING(id_asisten) WHERE p.nim=?', [$identitas]);
    }
    pastikan($calonAkun !== null && password_verify(input('sandi'), $calonAkun['sandi']),
        'Nama pengguna, NIM, atau kata sandi salah.');
    session_regenerate_id(true);
    $_SESSION['akun'] = (int) $calonAkun['id_akun'];
    $_SESSION['token'] = bin2hex(random_bytes(32));
    pindah();
}
pastikan($akun !== null, 'Silakan masuk dulu.');
if ($aksi === 'keluar') {
    $_SESSION = [];
    session_destroy();
    pindah();
}

// Simpan perubahan dalam transaksi agar data terkait tidak tersimpan sebagian.
$db->begin_transaction();
try {
    // Urutkan perubahan penugasan dan jadwal lintas kelas sebelum memeriksa bentrok.
    if (in_array($aksi, ['tugas','lepas','buat','putusan','tetapkan','batalkan','laksana'], true)) {
        row("SELECT id_prodi FROM program_studi WHERE kode_prodi='ILKOM' FOR UPDATE");
    }
    // Penugasan dan pembuatan jadwal dibatasi ke kelas dosen pengampu.
    if (in_array($aksi, ['tugas', 'lepas', 'buat'], true)) {
        $kelas = (int) input('kelas');
        pastikan($dosen && row('SELECT id_kelas FROM kelas_praktikum WHERE id_kelas=? AND id_dosen=? FOR UPDATE',
            [$kelas, $akun['id_dosen']]) !== null, 'Kelas ini di luar akses akunmu.');
        if ($aksi === 'tugas') {
            $asisten = (int) input('asisten');
            pastikan(row('SELECT id_asisten FROM akun WHERE id_asisten=?', [$asisten]) !== null,
                'Pilih asisten yang sudah memiliki akun.');
            sql('INSERT INTO penugasan_asisten VALUES (?,?) ON DUPLICATE KEY UPDATE id_asisten=penugasan_asisten.id_asisten',
                [$kelas, $asisten]);
            foreach (rows("SELECT s.id_sesi,j.id_ruang,j.tanggal,j.jam_mulai,j.jam_selesai
                FROM sesi_praktikum s JOIN jadwal_sesi j USING(id_sesi)
                WHERE s.id_kelas=? AND s.status_sesi NOT IN ('batal','terlaksana')
                  AND j.nomor_versi_jadwal=(SELECT MAX(v.nomor_versi_jadwal)
                      FROM jadwal_sesi v WHERE v.id_sesi=s.id_sesi)", [$kelas]) as $aktifKelas) {
                pastikanJadwalTersedia($kelas, [$aktifKelas['id_ruang'], $aktifKelas['tanggal'],
                    $aktifKelas['jam_mulai'], $aktifKelas['jam_selesai']], $aktifKelas['id_sesi']);
            }
        } elseif ($aksi === 'lepas') {
            $asisten = (int) input('asisten');
            foreach (['laporan_ketidakhadiran', 'kehadiran_asisten', 'tanggapan_usulan_jadwal'] as $tabel) {
                pastikan(row("SELECT id_asisten FROM $tabel WHERE id_kelas=? AND id_asisten=? LIMIT 1",
                    [$kelas, $asisten]) === null, 'Penugasan ini memiliki riwayat kegiatan dan perlu dipertahankan.');
            }
            sql('DELETE FROM penugasan_asisten WHERE id_kelas=? AND id_asisten=?', [$kelas, $asisten]);
        } else {
            $nomor = (int) input('nomor');
            $topik = input('topik');
            pastikan($nomor > 0 && $topik !== '', 'Isi nomor pertemuan dan topik.');
            $waktu = jadwalInput();
            pastikanJadwalTersedia($kelas, $waktu);
            $baru = sql("INSERT INTO sesi_praktikum (id_kelas,nomor_pertemuan,topik,status_sesi)
                         VALUES (?,?,?,'terjadwal')", [$kelas, $nomor, $topik])->insert_id;
            sql('INSERT INTO jadwal_sesi (id_sesi,id_ruang,tanggal,jam_mulai,jam_selesai,nomor_versi_jadwal)
                VALUES (?,?,?,?,?,1)', [$baru, ...$waktu]);
        }
    } else {
        pastikan($sesi !== null, 'Sesi ini di luar akses akunmu.');
        row('SELECT id_kelas FROM kelas_praktikum WHERE id_kelas=? FOR UPDATE', [$sesi['id_kelas']]);
        $sesi = array_replace($sesi, row('SELECT * FROM sesi_praktikum WHERE id_sesi=? FOR UPDATE', [$sesi['id_sesi']]));
        $idSesi = $sesi['id_sesi'];
        $kelas = $sesi['id_kelas'];
        $jadwal = row('SELECT * FROM jadwal_sesi WHERE id_sesi=? ORDER BY nomor_versi_jadwal DESC LIMIT 1', [$idSesi]);
        $j = $jadwal['id_jadwal'];
        pastikan((int) input('jadwal') === (int) $j, 'Jadwal sudah berubah. Muat ulang halaman.');
        $aktif = !in_array($sesi['status_sesi'], ['batal','terlaksana'], true);
        $usulan = row('SELECT u.* FROM usulan_jadwal_baru u JOIN keputusan_sesi k USING(id_keputusan)
                       WHERE k.id_jadwal=? AND u.id_jadwal_hasil IS NULL AND k.id_keputusan=(SELECT MAX(k2.id_keputusan) FROM keputusan_sesi k2 WHERE k2.id_jadwal=k.id_jadwal) LIMIT 1', [$j]);
        if ($aksi === 'agenda') {
            // Urutan baru dihitung saat sesi terkunci agar dua agenda tidak mendapat nomor sama.
            $kegiatan = input('kegiatan');
            $durasi = (int) input('durasi');
            pastikan($dosen && $aktif && $kegiatan !== '' && $durasi > 0, 'Lengkapi agenda untuk sesi aktif.');
            $nomor = row('SELECT COALESCE(MAX(urutan),0)+1 AS berikutnya FROM agenda_sesi WHERE id_sesi=?', [$idSesi]);
            sql('INSERT INTO agenda_sesi (id_sesi,urutan,kegiatan,durasi_rencana) VALUES (?,?,?,?)',
                [$idSesi,$nomor['berikutnya'],$kegiatan,$durasi]);
        } elseif ($aksi === 'izin') {
            // Izin disimpan untuk versi jadwal yang sedang dibuka.
            pastikan(!$dosen && $aktif && input('alasan') !== '', 'Lengkapi alasan izin untuk jadwal aktif.');
            sql("INSERT INTO laporan_ketidakhadiran (id_jadwal,id_kelas,id_asisten,id_kategori_absen,alasan,waktu_pengajuan,status_laporan)
                 VALUES (?,?,?,?,?,NOW(),'diajukan')", [$j,$kelas,$akun['id_asisten'],(int)input('kategori'),input('alasan')]);
        } elseif ($aksi === 'tanggapi') {
            // Asprak boleh memperbarui respons selama usulan masih terbuka.
            pastikan(!$dosen && $aktif && $usulan !== null && (int)input('usulan') === (int)$usulan['id_usulan']
                && in_array(input('tersedia'), ['tersedia','tidak_tersedia'], true), 'Usulan tidak dapat ditanggapi.');
            sql('INSERT INTO tanggapan_usulan_jadwal (id_usulan,id_kelas,id_asisten,status_ketersediaan,waktu_tanggapan,catatan)
                 VALUES (?,?,?,?,NOW(),?) ON DUPLICATE KEY UPDATE status_ketersediaan=?,waktu_tanggapan=NOW(),catatan=?',
                 [$usulan['id_usulan'],$kelas,$akun['id_asisten'],input('tersedia'),input('catatan'),input('tersedia'),input('catatan')]);
        } elseif (in_array($aksi, ['putusan','tetapkan','batalkan'], true)) {
            // Keputusan dan versi jadwal baru hanya bisa ditetapkan dosen.
            pastikan($dosen && $aktif, 'Keputusan hanya dapat disimpan oleh dosen pengampu pada sesi aktif.');
            if ($aksi === 'batalkan') {
                pastikan(input('catatan') !== '', 'Isi alasan pembatalan.');
                sql("INSERT INTO keputusan_sesi (id_jadwal,id_dosen,jenis_keputusan,waktu_keputusan,catatan_dosen)
                     VALUES (?,?,'batal',NOW(),?)", [$j,$akun['id_dosen'],input('catatan')]);
                sql("UPDATE laporan_ketidakhadiran SET status_laporan='ditinjau' WHERE id_jadwal=?", [$j]);
                statusSesi($sesi, 'batal');
            } elseif ($aksi === 'tetapkan') {
                pastikan($usulan !== null && (int)input('usulan') === (int)$usulan['id_usulan'], 'Usulan sudah berubah.');
                $ada = row("SELECT id_tanggapan FROM tanggapan_usulan_jadwal WHERE id_usulan=? AND status_ketersediaan='tersedia' LIMIT 1", [$usulan['id_usulan']]);
                pastikan($ada !== null, 'Perlu minimal satu asprak yang menyatakan tersedia.');
                $waktu = [$usulan['id_ruang'],$usulan['tanggal_usulan_sesi'],$usulan['jam_mulai'],$usulan['jam_selesai']];
                pastikanJadwalTersedia($kelas, $waktu, $idSesi);
                $baru = sql('INSERT INTO jadwal_sesi (id_sesi,id_ruang,tanggal,jam_mulai,jam_selesai,nomor_versi_jadwal)
                    VALUES (?,?,?,?,?,?)', [$idSesi,$usulan['id_ruang'],$usulan['tanggal_usulan_sesi'],$usulan['jam_mulai'],
                    $usulan['jam_selesai'],(int)$jadwal['nomor_versi_jadwal']+1])->insert_id;
                sql('UPDATE usulan_jadwal_baru SET id_jadwal_hasil=? WHERE id_usulan=?', [$baru,$usulan['id_usulan']]);
                statusSesi($sesi, 'dijadwal_ulang');
            } else {
                $jenis = input('jenis');
                pastikan(in_array($jenis, ['tetap','batal','jadwal_ulang'], true), 'Pilih keputusan.');
                $jumlah = (int)row('SELECT COUNT(*) AS n FROM penugasan_asisten WHERE id_kelas=?', [$kelas])['n'];
                $izin = (int)row('SELECT COUNT(*) AS n FROM laporan_ketidakhadiran WHERE id_jadwal=?', [$j])['n'];
                pastikan($jumlah > 0 && $izin > 0 && ($jenis === 'tetap' ? $izin < $jumlah : $izin === $jumlah),
                    'Tetap berjalan jika masih ada asprak. Usulkan jadwal baru atau batalkan jika semua mengajukan izin.');
                $waktu = $jenis === 'jadwal_ulang' ? jadwalInput() : [];
                if ($waktu) {
                    pastikanJadwalTersedia($kelas, $waktu, $idSesi);
                }
                $keputusan = sql('INSERT INTO keputusan_sesi (id_jadwal,id_dosen,jenis_keputusan,waktu_keputusan,catatan_dosen)
                    VALUES (?,?,?,NOW(),?)', [$j,$akun['id_dosen'],$jenis,input('catatan')])->insert_id;
                sql("UPDATE laporan_ketidakhadiran SET status_laporan='ditinjau' WHERE id_jadwal=?", [$j]);
                if ($jenis === 'jadwal_ulang') {
                    sql('INSERT INTO usulan_jadwal_baru (id_keputusan,id_ruang,tanggal_usulan_sesi,jam_mulai,jam_selesai)
                        VALUES (?,?,?,?,?)', [$keputusan,...$waktu]);
                    statusSesi($sesi, 'menunggu_jadwal_baru');
                } else {
                    statusSesi($sesi, $jenis === 'batal' ? 'batal' : 'tetap_berjalan');
                }
            }
        } elseif ($aksi === 'laksana') {
            // Catat pelaksanaan, kehadiran, jurnal, dan modul untuk sesi yang sama.
            $jumlahIzin = (int)row('SELECT COUNT(*) AS n FROM laporan_ketidakhadiran WHERE id_jadwal=?', [$j])['n'];
            $jumlahAsprak = (int)row('SELECT COUNT(*) AS n FROM penugasan_asisten WHERE id_kelas=?', [$kelas])['n'];
            pastikan($aktif && $usulan === null && $jumlahAsprak > $jumlahIzin,
                'Sesi belum bisa dicatat sebagai terlaksana. Periksa ketersediaan asprak.');
            pastikan(!empty($_POST['hadir']) && is_array($_POST['hadir']), 'Pilih asprak yang hadir.');
            $mulai = input('mulai');
            $selesai = input('selesai');
            pastikan($mulai !== '' && $selesai >= $mulai && input('materi') !== '', 'Isi waktu dan ringkasan pelaksanaan.');
            $p = sql('INSERT INTO pelaksanaan_sesi (id_jadwal,waktu_mulai,waktu_selesai,catatan_pelaksanaan)
                      VALUES (?,?,?,?)', [$j,$mulai,$selesai,input('catatan')])->insert_id;
            foreach (rows('SELECT id_asisten FROM penugasan_asisten WHERE id_kelas=?', [$kelas]) as $a) {
                $hadir = in_array((string)$a['id_asisten'], (array)($_POST['hadir'] ?? []), true);
                sql('INSERT INTO kehadiran_asisten (id_pelaksanaan,id_kelas,id_asisten,status_hadir,waktu_hadir,keterangan)
                     VALUES (?,?,?,?,?,?)', [$p,$kelas,$a['id_asisten'],$hadir?'hadir':'tidak_hadir',$hadir?$mulai:null,'']);
            }
            sql('INSERT INTO jurnal_praktikum (id_pelaksanaan,ringkasan_materi,catatan_kegiatan,waktu_pencatatan)
                 VALUES (?,?,?,NOW())', [$p,input('materi'),input('catatan')]);
            foreach (array_unique((array)($_POST['modul'] ?? [])) as $modul) {
                sql('INSERT IGNORE INTO modul_sesi SELECT ?,m.id_modul FROM modul_praktikum m
                     JOIN kelas_praktikum k ON k.kode_mk=m.kode_mk WHERE k.id_kelas=? AND m.id_modul=?', [$idSesi,$kelas,(int)$modul]);
            }
            statusSesi($sesi, 'terlaksana');
        } elseif (in_array($aksi, ['kendala','tindak'], true)) {
            // Kendala serta tindak lanjut ditautkan ke pelaksanaan sesi.
            $p = row('SELECT id_pelaksanaan FROM pelaksanaan_sesi WHERE id_jadwal=?', [$j]);
            pastikan($p !== null, 'Catat pelaksanaan sesi terlebih dulu.');
            if ($aksi === 'kendala') {
                pastikan(input('deskripsi') !== '', 'Isi deskripsi kendala.');
                sql("INSERT INTO kendala_praktikum (id_pelaksanaan,id_kategori_kendala,deskripsi_kendala,waktu_dilaporkan,status)
                     VALUES (?,?,?,NOW(),'terbuka')", [$p['id_pelaksanaan'],(int)input('kategori'),input('deskripsi')]);
            } else {
                $kendala = (int)input('kendala');
                pastikan(row('SELECT id_kendala FROM kendala_praktikum WHERE id_kendala=? AND id_pelaksanaan=?',
                    [$kendala,$p['id_pelaksanaan']]) !== null && input('tindakan') !== '' && input('target') !== ''
                    && in_array(input('status'), ['diproses','selesai'], true), 'Lengkapi data tindak lanjut.');
                sql('INSERT INTO tindak_lanjut_kendala (id_kendala,tindakan,target_penyelesaian,status) VALUES (?,?,?,?)',
                    [$kendala,input('tindakan'),input('target'),input('status')]);
                sql('UPDATE kendala_praktikum SET status=? WHERE id_kendala=?', [input('status'),$kendala]);
            }
        } else {
            throw new DomainException('Aksi tidak tersedia.');
        }
    }
    $db->commit();
    $_SESSION['pesan'] = 'Data berhasil disimpan.';
    if ($idSesi) {
        pindah('index.php?sesi=' . $idSesi);
    }
    pindah(in_array($aksi, ['tugas','lepas'], true) ? 'index.php?menu=kelas' : 'index.php');
} catch (Throwable $error) {
    $db->rollback();
    throw $error;
}
