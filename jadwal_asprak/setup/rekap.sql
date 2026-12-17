USE jadwal_asprak;

-- Laporan 1: jumlah sesi dan catatan pelaksanaan per prodi.
SELECT ps.nama_prodi, COUNT(DISTINCT sp.id_sesi) AS jumlah_sesi,
       COUNT(DISTINCT pe.id_pelaksanaan) AS jumlah_pelaksanaan
FROM program_studi ps
LEFT JOIN kelas_praktikum kp ON kp.id_prodi = ps.id_prodi
LEFT JOIN sesi_praktikum sp ON sp.id_kelas = kp.id_kelas
LEFT JOIN jadwal_sesi js ON js.id_sesi = sp.id_sesi
LEFT JOIN pelaksanaan_sesi pe ON pe.id_jadwal = js.id_jadwal
GROUP BY ps.id_prodi, ps.nama_prodi;

-- Laporan 2: jumlah izin per asisten.
SELECT ap.asisten, COUNT(lk.id_laporan) AS jumlah_izin
FROM asisten_praktikum ap
LEFT JOIN penugasan_asisten pa ON pa.id_asisten = ap.id_asisten
LEFT JOIN laporan_ketidakhadiran lk
    ON lk.id_asisten = pa.id_asisten AND lk.id_kelas = pa.id_kelas
GROUP BY ap.id_asisten, ap.asisten;

-- Laporan 3: perpindahan jadwal dan tanggapan ketersediaan asisten.
SELECT lama.tanggal AS tanggal_awal, baru.tanggal AS tanggal_baru,
       COUNT(t.id_tanggapan) AS jumlah_tanggapan,
       SUM(CASE WHEN t.status_ketersediaan = 'tersedia' THEN 1 ELSE 0 END) AS asisten_tersedia
FROM usulan_jadwal_baru u
JOIN keputusan_sesi k ON k.id_keputusan = u.id_keputusan
JOIN jadwal_sesi lama ON lama.id_jadwal = k.id_jadwal
JOIN jadwal_sesi baru ON baru.id_jadwal = u.id_jadwal_hasil
LEFT JOIN tanggapan_usulan_jadwal t ON t.id_usulan = u.id_usulan
GROUP BY u.id_usulan, lama.tanggal, baru.tanggal;
