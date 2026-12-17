-- Siapkan database khusus untuk Jadwal Asprak dan tabel relasinya.
CREATE DATABASE IF NOT EXISTS jadwal_asprak CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE jadwal_asprak;

CREATE TABLE IF NOT EXISTS program_studi (
    id_prodi INT PRIMARY KEY AUTO_INCREMENT,
    nama_prodi VARCHAR(120) NOT NULL,
    kode_prodi VARCHAR(120) NOT NULL,
    UNIQUE(kode_prodi)
);

CREATE TABLE IF NOT EXISTS tahun_akademik (
    id_tahun_akademik INT PRIMARY KEY AUTO_INCREMENT,
    tahun_mulai INT NOT NULL,
    tahun_selesai INT NOT NULL,
    UNIQUE(tahun_mulai),
    CHECK(tahun_selesai > tahun_mulai)
);

CREATE TABLE IF NOT EXISTS semester (
    id_semester INT PRIMARY KEY AUTO_INCREMENT,
    id_tahun_akademik INT NOT NULL,
    semester VARCHAR(120) NOT NULL,
    tanggal_mulai DATE NOT NULL,
    tanggal_selesai DATE NOT NULL,
    FOREIGN KEY (id_tahun_akademik) REFERENCES tahun_akademik (id_tahun_akademik),
    UNIQUE(id_tahun_akademik, semester),
    CHECK(tanggal_selesai >= tanggal_mulai)
);

CREATE TABLE IF NOT EXISTS mata_kuliah (
    kode_mk VARCHAR(120) PRIMARY KEY,
    mata_kuliah VARCHAR(120) NOT NULL,
    jumlah_sks INT NOT NULL
);

CREATE TABLE IF NOT EXISTS dosen (
    id_dosen INT PRIMARY KEY AUTO_INCREMENT,
    dosen VARCHAR(120) NOT NULL,
    email VARCHAR(120) NOT NULL,
    UNIQUE(email)
);

CREATE TABLE IF NOT EXISTS asisten_praktikum (
    id_asisten INT PRIMARY KEY AUTO_INCREMENT,
    nim VARCHAR(120) NOT NULL,
    asisten VARCHAR(120) NOT NULL,
    email VARCHAR(120) NOT NULL,
    UNIQUE(nim),
    UNIQUE(email)
);

CREATE TABLE IF NOT EXISTS kelas_praktikum (
    id_kelas INT PRIMARY KEY AUTO_INCREMENT,
    id_prodi INT NOT NULL,
    id_semester INT NOT NULL,
    kode_mk VARCHAR(120) NOT NULL,
    id_dosen INT NOT NULL,
    kelas VARCHAR(120) NOT NULL,
    jumlah_peserta INT NOT NULL,
    FOREIGN KEY (id_prodi) REFERENCES program_studi (id_prodi),
    FOREIGN KEY (id_semester) REFERENCES semester (id_semester),
    FOREIGN KEY (kode_mk) REFERENCES mata_kuliah (kode_mk),
    FOREIGN KEY (id_dosen) REFERENCES dosen (id_dosen),
    UNIQUE(id_prodi, id_semester, kode_mk, kelas)
);

CREATE TABLE IF NOT EXISTS penugasan_asisten (
    id_kelas INT NOT NULL,
    id_asisten INT NOT NULL,
    PRIMARY KEY(id_kelas, id_asisten),
    FOREIGN KEY (id_kelas) REFERENCES kelas_praktikum (id_kelas),
    FOREIGN KEY (id_asisten) REFERENCES asisten_praktikum (id_asisten)
);

CREATE TABLE IF NOT EXISTS gedung (
    id_gedung INT PRIMARY KEY AUTO_INCREMENT,
    gedung VARCHAR(120) NOT NULL,
    lokasi VARCHAR(120) NOT NULL
);

CREATE TABLE IF NOT EXISTS ruang_praktikum (
    id_ruang INT PRIMARY KEY AUTO_INCREMENT,
    id_gedung INT NOT NULL,
    kode_ruang VARCHAR(120) NOT NULL,
    ruang VARCHAR(120) NOT NULL,
    kapasitas INT NOT NULL,
    FOREIGN KEY (id_gedung) REFERENCES gedung (id_gedung),
    UNIQUE(id_gedung, kode_ruang)
);

CREATE TABLE IF NOT EXISTS sesi_praktikum (
    id_sesi INT PRIMARY KEY AUTO_INCREMENT,
    id_kelas INT NOT NULL,
    nomor_pertemuan INT NOT NULL,
    topik VARCHAR(120) NOT NULL,
    status_sesi VARCHAR(120) NOT NULL,
    FOREIGN KEY (id_kelas) REFERENCES kelas_praktikum (id_kelas),
    UNIQUE(id_kelas, nomor_pertemuan)
);

CREATE TABLE IF NOT EXISTS agenda_sesi (
    id_agenda INT PRIMARY KEY AUTO_INCREMENT,
    id_sesi INT NOT NULL,
    urutan INT NOT NULL,
    kegiatan VARCHAR(120) NOT NULL,
    durasi_rencana INT NOT NULL,
    FOREIGN KEY (id_sesi) REFERENCES sesi_praktikum (id_sesi),
    UNIQUE(id_sesi, urutan)
);

CREATE TABLE IF NOT EXISTS modul_praktikum (
    id_modul INT PRIMARY KEY AUTO_INCREMENT,
    kode_mk VARCHAR(120) NOT NULL,
    judul VARCHAR(120) NOT NULL,
    deskripsi TEXT NOT NULL,
    FOREIGN KEY (kode_mk) REFERENCES mata_kuliah (kode_mk)
);

CREATE TABLE IF NOT EXISTS lampiran_modul (
    id_lampiran_modul INT PRIMARY KEY AUTO_INCREMENT,
    id_modul INT NOT NULL,
    nama_berkas VARCHAR(120) NOT NULL,
    lokasi_berkas VARCHAR(120) NOT NULL,
    tanggal_unggah DATE NOT NULL,
    FOREIGN KEY (id_modul) REFERENCES modul_praktikum (id_modul)
);

CREATE TABLE IF NOT EXISTS modul_sesi (
    id_sesi INT NOT NULL,
    id_modul INT NOT NULL,
    PRIMARY KEY(id_sesi, id_modul),
    FOREIGN KEY (id_sesi) REFERENCES sesi_praktikum (id_sesi),
    FOREIGN KEY (id_modul) REFERENCES modul_praktikum (id_modul)
);

CREATE TABLE IF NOT EXISTS kategori_ketidakhadiran (
    id_kategori_absen INT PRIMARY KEY AUTO_INCREMENT,
    kategori VARCHAR(120) NOT NULL,
    keterangan TEXT NOT NULL,
    UNIQUE(kategori)
);

CREATE TABLE IF NOT EXISTS jadwal_sesi (
    id_jadwal INT PRIMARY KEY AUTO_INCREMENT,
    id_sesi INT NOT NULL,
    id_ruang INT NOT NULL,
    tanggal DATE NOT NULL,
    jam_mulai TIME NOT NULL,
    jam_selesai TIME NOT NULL,
    nomor_versi_jadwal INT NOT NULL,
    FOREIGN KEY (id_sesi) REFERENCES sesi_praktikum (id_sesi),
    FOREIGN KEY (id_ruang) REFERENCES ruang_praktikum (id_ruang),
    UNIQUE(id_sesi, nomor_versi_jadwal),
    CHECK(jam_selesai > jam_mulai)
);

CREATE TABLE IF NOT EXISTS laporan_ketidakhadiran (
    id_laporan INT PRIMARY KEY AUTO_INCREMENT,
    id_jadwal INT NOT NULL,
    id_kelas INT NOT NULL,
    id_asisten INT NOT NULL,
    id_kategori_absen INT NOT NULL,
    alasan TEXT NOT NULL,
    waktu_pengajuan DATETIME NOT NULL,
    status_laporan VARCHAR(120) NOT NULL,
    FOREIGN KEY (id_jadwal) REFERENCES jadwal_sesi (id_jadwal),
    FOREIGN KEY (id_kategori_absen) REFERENCES kategori_ketidakhadiran (id_kategori_absen),
    FOREIGN KEY(id_kelas, id_asisten) REFERENCES penugasan_asisten(id_kelas, id_asisten),
    UNIQUE(id_jadwal, id_asisten)
);

CREATE TABLE IF NOT EXISTS lampiran_laporan (
    id_lampiran_laporan INT PRIMARY KEY AUTO_INCREMENT,
    id_laporan INT NOT NULL,
    berkas VARCHAR(120) NOT NULL,
    lokasi VARCHAR(120) NOT NULL,
    tanggal_unggah DATE NOT NULL,
    FOREIGN KEY (id_laporan) REFERENCES laporan_ketidakhadiran (id_laporan)
);

CREATE TABLE IF NOT EXISTS keputusan_sesi (
    id_keputusan INT PRIMARY KEY AUTO_INCREMENT,
    id_jadwal INT NOT NULL,
    id_dosen INT NOT NULL,
    jenis_keputusan VARCHAR(120) NOT NULL,
    waktu_keputusan DATETIME NOT NULL,
    catatan_dosen TEXT NOT NULL,
    FOREIGN KEY (id_jadwal) REFERENCES jadwal_sesi (id_jadwal),
    FOREIGN KEY (id_dosen) REFERENCES dosen (id_dosen)
);

CREATE TABLE IF NOT EXISTS usulan_jadwal_baru (
    id_usulan INT PRIMARY KEY AUTO_INCREMENT,
    id_keputusan INT NOT NULL,
    id_ruang INT NOT NULL,
    id_jadwal_hasil INT,
    tanggal_usulan_sesi DATE NOT NULL,
    jam_mulai TIME NOT NULL,
    jam_selesai TIME NOT NULL,
    FOREIGN KEY (id_keputusan) REFERENCES keputusan_sesi (id_keputusan),
    FOREIGN KEY (id_ruang) REFERENCES ruang_praktikum (id_ruang),
    FOREIGN KEY(id_jadwal_hasil) REFERENCES jadwal_sesi(id_jadwal),
    UNIQUE(id_jadwal_hasil),
    CHECK(jam_selesai > jam_mulai)
);

CREATE TABLE IF NOT EXISTS tanggapan_usulan_jadwal (
    id_tanggapan INT PRIMARY KEY AUTO_INCREMENT,
    id_usulan INT NOT NULL,
    id_kelas INT NOT NULL,
    id_asisten INT NOT NULL,
    status_ketersediaan VARCHAR(120) NOT NULL,
    waktu_tanggapan DATETIME NOT NULL,
    catatan TEXT NOT NULL,
    FOREIGN KEY (id_usulan) REFERENCES usulan_jadwal_baru (id_usulan),
    FOREIGN KEY(id_kelas, id_asisten) REFERENCES penugasan_asisten(id_kelas, id_asisten),
    UNIQUE(id_usulan, id_asisten)
);

CREATE TABLE IF NOT EXISTS riwayat_status_sesi (
    id_riwayat_status INT PRIMARY KEY AUTO_INCREMENT,
    id_sesi INT NOT NULL,
    status_sebelumnya VARCHAR(120) NOT NULL,
    status_baru VARCHAR(120) NOT NULL,
    waktu_perubahan DATETIME NOT NULL,
    FOREIGN KEY (id_sesi) REFERENCES sesi_praktikum (id_sesi)
);

CREATE TABLE IF NOT EXISTS pelaksanaan_sesi (
    id_pelaksanaan INT PRIMARY KEY AUTO_INCREMENT,
    id_jadwal INT NOT NULL,
    waktu_mulai DATETIME NOT NULL,
    waktu_selesai DATETIME NOT NULL,
    catatan_pelaksanaan TEXT NOT NULL,
    FOREIGN KEY (id_jadwal) REFERENCES jadwal_sesi (id_jadwal),
    UNIQUE(id_jadwal),
    CHECK(waktu_selesai >= waktu_mulai)
);

CREATE TABLE IF NOT EXISTS kehadiran_asisten (
    id_kehadiran INT PRIMARY KEY AUTO_INCREMENT,
    id_pelaksanaan INT NOT NULL,
    id_kelas INT NOT NULL,
    id_asisten INT NOT NULL,
    status_hadir VARCHAR(120) NOT NULL,
    waktu_hadir DATETIME,
    keterangan TEXT NOT NULL,
    FOREIGN KEY (id_pelaksanaan) REFERENCES pelaksanaan_sesi (id_pelaksanaan),
    FOREIGN KEY(id_kelas, id_asisten) REFERENCES penugasan_asisten(id_kelas, id_asisten),
    UNIQUE(id_pelaksanaan, id_asisten)
);

CREATE TABLE IF NOT EXISTS jurnal_praktikum (
    id_jurnal INT PRIMARY KEY AUTO_INCREMENT,
    id_pelaksanaan INT NOT NULL,
    ringkasan_materi TEXT NOT NULL,
    catatan_kegiatan TEXT NOT NULL,
    waktu_pencatatan DATETIME NOT NULL,
    FOREIGN KEY (id_pelaksanaan) REFERENCES pelaksanaan_sesi (id_pelaksanaan),
    UNIQUE(id_pelaksanaan)
);

CREATE TABLE IF NOT EXISTS kategori_kendala (
    id_kategori_kendala INT PRIMARY KEY AUTO_INCREMENT,
    kategori VARCHAR(120) NOT NULL,
    keterangan TEXT NOT NULL,
    UNIQUE(kategori)
);

CREATE TABLE IF NOT EXISTS kendala_praktikum (
    id_kendala INT PRIMARY KEY AUTO_INCREMENT,
    id_pelaksanaan INT NOT NULL,
    id_kategori_kendala INT NOT NULL,
    deskripsi_kendala TEXT NOT NULL,
    waktu_dilaporkan DATETIME NOT NULL,
    status VARCHAR(120) NOT NULL,
    FOREIGN KEY (id_pelaksanaan) REFERENCES pelaksanaan_sesi (id_pelaksanaan),
    FOREIGN KEY (id_kategori_kendala) REFERENCES kategori_kendala (id_kategori_kendala)
);

CREATE TABLE IF NOT EXISTS tindak_lanjut_kendala (
    id_tindak_lanjut INT PRIMARY KEY AUTO_INCREMENT,
    id_kendala INT NOT NULL,
    tindakan TEXT NOT NULL,
    target_penyelesaian DATE NOT NULL,
    status VARCHAR(120) NOT NULL,
    FOREIGN KEY (id_kendala) REFERENCES kendala_praktikum (id_kendala)
);

CREATE TABLE IF NOT EXISTS lampiran_pelaksanaan (
    id_lampiran_pelaksanaan INT PRIMARY KEY AUTO_INCREMENT,
    id_pelaksanaan INT NOT NULL,
    berkas VARCHAR(120) NOT NULL,
    lokasi VARCHAR(120) NOT NULL,
    tanggal_unggah DATE NOT NULL,
    FOREIGN KEY (id_pelaksanaan) REFERENCES pelaksanaan_sesi (id_pelaksanaan)
);

USE jadwal_asprak;
-- Masukkan contoh kelas dan akun dasar satu kali pada database baru.
DROP PROCEDURE IF EXISTS isi_demo_asprak;
-- Tanda // memisahkan definisi prosedur dari perintah SQL di dalamnya.
DELIMITER //
CREATE PROCEDURE isi_demo_asprak()
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;
    IF NOT EXISTS (SELECT 1 FROM dosen WHERE email='dosen@example.test') THEN
        START TRANSACTION;

INSERT INTO program_studi (id_prodi, nama_prodi, kode_prodi) VALUES
    (1, 'Ilmu Komputer', 'ILKOM'),
    (2, 'Pendidikan Ilmu Komputer', 'PILKOM');
INSERT INTO tahun_akademik VALUES (1, 2026, 2027);
INSERT INTO semester VALUES (1, 1, 'Ganjil', '2026-08-01', '2026-12-31');
INSERT INTO mata_kuliah VALUES ('BASDAT', 'Sistem Basis Data', 3);
INSERT INTO dosen VALUES
    (1, 'Dosen Demo Ilkom', 'dosen@example.test'),
    (2, 'Dosen Demo Pilkom', 'dosen.pilkom@example.test');
INSERT INTO asisten_praktikum VALUES
    (1, 'DEMO001', 'Rani', 'rani@example.test'),
    (2, 'DEMO002', 'Dimas', 'dimas@example.test'),
    (3, 'DEMO003', 'Sinta', 'sinta@example.test'),
    (4, 'DEMO004', 'Bagas', 'bagas@example.test');
INSERT INTO kelas_praktikum VALUES
    (1, 1, 1, 'BASDAT', 1, 'A', 20),
    (2, 2, 1, 'BASDAT', 2, 'A', 22);
INSERT INTO penugasan_asisten VALUES (1, 1), (1, 2), (2, 3), (2, 4);
INSERT INTO gedung VALUES (1, 'Gedung Demo', 'Kampus');
INSERT INTO ruang_praktikum VALUES (1, 1, 'LAB1', 'Lab Komputer 1', 30);
INSERT INTO sesi_praktikum VALUES (1, 1, 4, 'JOIN dan GROUP BY', 'terlaksana');
INSERT INTO agenda_sesi VALUES (1, 1, 1, 'Latihan kueri', 60);
INSERT INTO modul_praktikum VALUES
    (1, 'BASDAT', 'JOIN', 'Panduan penggabungan tabel'),
    (2, 'BASDAT', 'GROUP BY', 'Panduan agregasi');
INSERT INTO modul_sesi VALUES (1, 1), (1, 2);
INSERT INTO kategori_ketidakhadiran VALUES (1, 'Izin', 'Berhalangan hadir');
INSERT INTO jadwal_sesi VALUES
    (1, 1, 1, '2026-11-25', '10:00:00', '11:30:00', 1),
    (2, 1, 1, '2026-11-27', '13:00:00', '14:30:00', 2);
INSERT INTO laporan_ketidakhadiran VALUES
    (1, 1, 1, 1, 1, 'Berhalangan pada jadwal awal', '2026-11-24 08:00:00', 'ditinjau'),
    (2, 1, 1, 2, 1, 'Berhalangan pada jadwal awal', '2026-11-24 08:30:00', 'ditinjau');
INSERT INTO keputusan_sesi VALUES
    (1, 1, 1, 'jadwal_ulang', '2026-11-24 09:00:00', 'Usulkan jadwal Jumat');
INSERT INTO usulan_jadwal_baru VALUES
    (1, 1, 1, 2, '2026-11-27', '13:00:00', '14:30:00');
INSERT INTO tanggapan_usulan_jadwal VALUES
    (1, 1, 1, 1, 'tersedia', '2026-11-24 10:00:00', ''),
    (2, 1, 1, 2, 'tersedia', '2026-11-24 10:10:00', '');
INSERT INTO riwayat_status_sesi VALUES
    (1, 1, 'terjadwal', 'dijadwal_ulang', '2026-11-24 10:30:00'),
    (2, 1, 'dijadwal_ulang', 'terlaksana', '2026-11-27 14:30:00');
INSERT INTO pelaksanaan_sesi VALUES
    (1, 2, '2026-11-27 13:00:00', '2026-11-27 14:30:00', 'Sesi selesai');
INSERT INTO kehadiran_asisten VALUES
    (1, 1, 1, 1, 'hadir', '2026-11-27 12:55:00', ''),
    (2, 1, 1, 2, 'hadir', '2026-11-27 12:57:00', '');
INSERT INTO jurnal_praktikum VALUES
    (1, 1, 'JOIN dan GROUP BY', 'Latihan kueri lintas tabel', '2026-11-27 14:40:00');
        COMMIT;
    END IF;
END//
DELIMITER ;
CALL isi_demo_asprak();
DROP PROCEDURE isi_demo_asprak;

USE jadwal_asprak;
-- Buat akun koneksi web dengan hak terbatas pada database aplikasi.
CREATE USER IF NOT EXISTS 'jadwal_asprak_app'@'localhost' IDENTIFIED BY 'AsprakDemo!2026';
CREATE USER IF NOT EXISTS 'jadwal_asprak_app'@'127.0.0.1' IDENTIFIED BY 'AsprakDemo!2026';
GRANT SELECT, INSERT, UPDATE ON jadwal_asprak.* TO 'jadwal_asprak_app'@'localhost', 'jadwal_asprak_app'@'127.0.0.1';

-- Simpan hash sandi dan hubungkan setiap akun dengan dosen atau asisten.
CREATE TABLE IF NOT EXISTS akun (
    id_akun INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(120) NOT NULL UNIQUE,
    sandi VARCHAR(255) NOT NULL,
    id_dosen INT UNIQUE,
    id_asisten INT UNIQUE,
    CHECK ((id_dosen IS NULL) <> (id_asisten IS NULL)),
    FOREIGN KEY (id_dosen) REFERENCES dosen(id_dosen),
    FOREIGN KEY (id_asisten) REFERENCES asisten_praktikum(id_asisten)
);
INSERT IGNORE INTO akun (email, sandi, id_dosen) SELECT email, '$2y$10$Qr56d2yNA6/tFzv64jTMHurYKNme6OK1rOIdMlIKJHxXeNQiZpLT.', id_dosen FROM dosen WHERE email='dosen@example.test';
INSERT IGNORE INTO akun (email, sandi, id_dosen) SELECT email, '$2y$10$Qr56d2yNA6/tFzv64jTMHurYKNme6OK1rOIdMlIKJHxXeNQiZpLT.', id_dosen FROM dosen WHERE email='dosen.pilkom@example.test';
INSERT IGNORE INTO akun (email, sandi, id_asisten) SELECT email, '$2y$10$zdLStO9yH/DVLM3SuxN/3u5jXv2xcdxlj1m/MiB6wTBG0TD0AhRWC', id_asisten FROM asisten_praktikum WHERE email='rani@example.test';
INSERT IGNORE INTO akun (email, sandi, id_asisten) SELECT email, '$2y$10$zdLStO9yH/DVLM3SuxN/3u5jXv2xcdxlj1m/MiB6wTBG0TD0AhRWC', id_asisten FROM asisten_praktikum WHERE email IN ('sinta@example.test','bagas@example.test');
INSERT IGNORE INTO akun (email, sandi, id_asisten) SELECT email, '$2y$10$obytT8nvhLAJ8CkGrgHdnu2hf3vP96U86o4PgOEzl1cIsAaTl5cBa', id_asisten FROM asisten_praktikum WHERE email='dimas@example.test';
INSERT IGNORE INTO kategori_kendala (kategori,keterangan) VALUES ('Teknis','Masalah perangkat atau jaringan'),('Materi','Masalah pada materi praktikum');
GRANT DELETE ON jadwal_asprak.penugasan_asisten TO 'jadwal_asprak_app'@'localhost', 'jadwal_asprak_app'@'127.0.0.1';

USE jadwal_asprak;

DROP PROCEDURE IF EXISTS isi_data_presentasi_asprak;
DELIMITER //
CREATE PROCEDURE isi_data_presentasi_asprak()
BEGIN
    DECLARE i INT DEFAULT 1;
    DECLARE tahun_id INT;
    DECLARE semester_id INT;
    DECLARE dosen_id INT;
    DECLARE asisten_id INT;
    DECLARE kelas_id INT;
    DECLARE prodi_id INT;
    DECLARE gedung_id INT;
    DECLARE ruang_id INT;
    DECLARE sesi_id INT;
    DECLARE modul_id INT;
    DECLARE jadwal_awal INT;
    DECLARE jadwal_baru INT;
    DECLARE izin_id INT;
    DECLARE keputusan_id INT;
    DECLARE usulan_id INT;
    DECLARE pelaksanaan_id INT;
    DECLARE kendala_id INT;
    DECLARE kategori_izin INT;
    DECLARE kategori_lab INT;
    DECLARE hari DATE;
    DECLARE kode VARCHAR(120);
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF NOT EXISTS (SELECT 1 FROM mata_kuliah WHERE kode_mk='CONTOH-1') THEN
        START TRANSACTION;
        SELECT id_kategori_absen INTO kategori_izin FROM kategori_ketidakhadiran WHERE kategori='Izin';
        SELECT id_kategori_kendala INTO kategori_lab FROM kategori_kendala WHERE kategori='Teknis';
        INSERT IGNORE INTO kategori_ketidakhadiran (kategori,keterangan) VALUES
            ('Sakit','Berhalangan karena sakit'),('Akademik','Agenda akademik'),
            ('Keluarga','Keperluan keluarga'),('Lainnya','Alasan lain');
        INSERT IGNORE INTO kategori_kendala (kategori,keterangan) VALUES
            ('Ruang','Kendala fasilitas ruang'),('Perangkat lunak','Kendala aplikasi'),('Peserta','Kendala peserta');

        WHILE i <= 5 DO
            INSERT INTO tahun_akademik (tahun_mulai,tahun_selesai) VALUES (2019+i,2020+i)
                ON DUPLICATE KEY UPDATE id_tahun_akademik=LAST_INSERT_ID(id_tahun_akademik);
            SET tahun_id=LAST_INSERT_ID();
            INSERT INTO semester (id_tahun_akademik,semester,tanggal_mulai,tanggal_selesai)
            VALUES (tahun_id,'Ganjil',MAKEDATE(2019+i,215),MAKEDATE(2019+i,350));
            SET semester_id=LAST_INSERT_ID();
            SET kode=CONCAT('CONTOH-',i);
            INSERT INTO mata_kuliah VALUES (kode,CONCAT('Praktikum Arsip ',i),3);
            INSERT INTO dosen (dosen,email) VALUES (CONCAT('Dosen Arsip ',i),CONCAT('arsip-dosen-',i,'@example.test'));
            SET dosen_id=LAST_INSERT_ID();
            INSERT INTO asisten_praktikum (nim,asisten,email)
            VALUES (CONCAT('ARSIP',i),CONCAT('Asisten Arsip ',i),CONCAT('arsip-asprak-',i,'@example.test'));
            SET asisten_id=LAST_INSERT_ID();
            SELECT id_prodi INTO prodi_id FROM program_studi WHERE kode_prodi=IF(MOD(i,2)=0,'PILKOM','ILKOM');
            INSERT INTO kelas_praktikum (id_prodi,id_semester,kode_mk,id_dosen,kelas,jumlah_peserta)
            VALUES (prodi_id,semester_id,kode,dosen_id,'Arsip A',20),
                   (prodi_id,semester_id,kode,dosen_id,'Arsip B',22),
                   (prodi_id,semester_id,kode,dosen_id,'Arsip C',24),
                   (prodi_id,semester_id,kode,dosen_id,'Arsip D',26);
            INSERT INTO gedung (gedung,lokasi) VALUES (CONCAT('Gedung Arsip ',i),'Kampus demo');
            SET gedung_id=LAST_INSERT_ID();
            INSERT INTO ruang_praktikum (id_gedung,kode_ruang,ruang,kapasitas)
            VALUES (gedung_id,CONCAT('ARSIP-',i),CONCAT('Lab Arsip ',i),30);
            SET ruang_id=LAST_INSERT_ID();
            INSERT INTO modul_praktikum (kode_mk,judul,deskripsi) VALUES (kode,CONCAT('Modul Arsip ',i),'Data simulasi.');
            SET modul_id=LAST_INSERT_ID();

            BEGIN
                DECLARE n INT DEFAULT 1;
                WHILE n <= 4 DO
                    SELECT id_kelas INTO kelas_id FROM kelas_praktikum WHERE kode_mk=kode AND kelas=CONCAT('Arsip ',CHAR(64+n));
                    SET hari=DATE_ADD(MAKEDATE(2019+i,240),INTERVAL (n*2) DAY);
                    INSERT INTO penugasan_asisten VALUES (kelas_id,asisten_id);
                    INSERT INTO sesi_praktikum (id_kelas,nomor_pertemuan,topik,status_sesi)
                    VALUES (kelas_id,1,'Latihan praktikum arsip','terlaksana');
                    SET sesi_id=LAST_INSERT_ID();
                    INSERT INTO agenda_sesi (id_sesi,urutan,kegiatan,durasi_rencana) VALUES (sesi_id,1,'Latihan terarah',90);
                    INSERT INTO modul_sesi VALUES (sesi_id,modul_id);
                    INSERT INTO lampiran_modul (id_modul,nama_berkas,lokasi_berkas,tanggal_unggah)
                    VALUES (modul_id,CONCAT('Referensi arsip ',n),CONCAT('contoh/modul-',i,'-',n),hari);
                    INSERT INTO jadwal_sesi (id_sesi,id_ruang,tanggal,jam_mulai,jam_selesai,nomor_versi_jadwal)
                    VALUES (sesi_id,ruang_id,hari,'09:00','10:30',1);
                    SET jadwal_awal=LAST_INSERT_ID();
                    INSERT INTO laporan_ketidakhadiran (id_jadwal,id_kelas,id_asisten,id_kategori_absen,alasan,waktu_pengajuan,status_laporan)
                    VALUES (jadwal_awal,kelas_id,asisten_id,kategori_izin,'Ada kegiatan akademik pada jadwal awal',TIMESTAMP(hari,'07:00:00'),'ditinjau');
                    SET izin_id=LAST_INSERT_ID();
                    INSERT INTO lampiran_laporan (id_laporan,berkas,lokasi,tanggal_unggah)
                    VALUES (izin_id,'Catatan contoh',CONCAT('contoh/izin-',i,'-',n),hari);
                    INSERT INTO keputusan_sesi (id_jadwal,id_dosen,jenis_keputusan,waktu_keputusan,catatan_dosen)
                    VALUES (jadwal_awal,dosen_id,'jadwal_ulang',TIMESTAMP(hari,'07:30:00'),'Konfirmasi jadwal pengganti');
                    SET keputusan_id=LAST_INSERT_ID();
                    INSERT INTO jadwal_sesi (id_sesi,id_ruang,tanggal,jam_mulai,jam_selesai,nomor_versi_jadwal)
                    VALUES (sesi_id,ruang_id,DATE_ADD(hari,INTERVAL 1 DAY),'09:00','10:30',2);
                    SET jadwal_baru=LAST_INSERT_ID();
                    INSERT INTO usulan_jadwal_baru (id_keputusan,id_ruang,id_jadwal_hasil,tanggal_usulan_sesi,jam_mulai,jam_selesai)
                    VALUES (keputusan_id,ruang_id,jadwal_baru,DATE_ADD(hari,INTERVAL 1 DAY),'09:00','10:30');
                    SET usulan_id=LAST_INSERT_ID();
                    INSERT INTO tanggapan_usulan_jadwal (id_usulan,id_kelas,id_asisten,status_ketersediaan,waktu_tanggapan,catatan)
                    VALUES (usulan_id,kelas_id,asisten_id,'tersedia',TIMESTAMP(hari,'08:00:00'),'Bisa pada jadwal baru');
                    SET hari=DATE_ADD(hari,INTERVAL 1 DAY);
                    INSERT INTO riwayat_status_sesi (id_sesi,status_sebelumnya,status_baru,waktu_perubahan)
                    VALUES (sesi_id,'terjadwal','dijadwal_ulang',TIMESTAMP(DATE_SUB(hari,INTERVAL 1 DAY),'08:30:00')),
                           (sesi_id,'dijadwal_ulang','terlaksana',TIMESTAMP(hari,'10:30:00'));
                    INSERT INTO pelaksanaan_sesi (id_jadwal,waktu_mulai,waktu_selesai,catatan_pelaksanaan)
                    VALUES (jadwal_baru,TIMESTAMP(hari,'09:00:00'),TIMESTAMP(hari,'10:30:00'),'Sesi simulasi selesai');
                    SET pelaksanaan_id=LAST_INSERT_ID();
                    INSERT INTO kehadiran_asisten (id_pelaksanaan,id_kelas,id_asisten,status_hadir,waktu_hadir,keterangan)
                    VALUES (pelaksanaan_id,kelas_id,asisten_id,'hadir',TIMESTAMP(hari,'09:00:00'),'');
                    INSERT INTO jurnal_praktikum (id_pelaksanaan,ringkasan_materi,catatan_kegiatan,waktu_pencatatan)
                    VALUES (pelaksanaan_id,'Latihan materi','Pembahasan hasil latihan',TIMESTAMP(hari,'10:30:00'));
                    INSERT INTO kendala_praktikum (id_pelaksanaan,id_kategori_kendala,deskripsi_kendala,waktu_dilaporkan,status)
                    VALUES (pelaksanaan_id,kategori_lab,'Kendala perangkat saat latihan',TIMESTAMP(hari,'10:30:00'),'selesai');
                    SET kendala_id=LAST_INSERT_ID();
                    INSERT INTO tindak_lanjut_kendala (id_kendala,tindakan,target_penyelesaian,status)
                    VALUES (kendala_id,'Periksa perangkat dan ulangi uji',hari,'selesai');
                    INSERT INTO lampiran_pelaksanaan (id_pelaksanaan,berkas,lokasi,tanggal_unggah)
                    VALUES (pelaksanaan_id,'Catatan sesi simulasi',CONCAT('contoh/pelaksanaan-',i,'-',n),hari);
                    SET n=n+1;
                END WHILE;
            END;
            SET i=i+1;
        END WHILE;

        SELECT MIN(id_ruang) INTO ruang_id FROM ruang_praktikum;
        INSERT INTO sesi_praktikum (id_kelas,nomor_pertemuan,topik,status_sesi)
        SELECT k.id_kelas,99,'Demo Presentasi','terjadwal' FROM kelas_praktikum k
        JOIN dosen d USING (id_dosen)
        WHERE d.email IN ('dosen@example.test','dosen.pilkom@example.test') AND k.kode_mk='BASDAT' AND k.kelas='A'
        ON DUPLICATE KEY UPDATE id_sesi=sesi_praktikum.id_sesi;
        INSERT INTO jadwal_sesi (id_sesi,id_ruang,tanggal,jam_mulai,jam_selesai,nomor_versi_jadwal)
        SELECT s.id_sesi,ruang_id,DATE_ADD(CURRENT_DATE, INTERVAL 1 DAY),
               IF(p.kode_prodi='PILKOM','09:00','13:00'),IF(p.kode_prodi='PILKOM','10:30','14:30'),1
        FROM sesi_praktikum s JOIN kelas_praktikum k USING(id_kelas)
        JOIN program_studi p USING(id_prodi) JOIN dosen d USING(id_dosen)
        WHERE d.email IN ('dosen@example.test','dosen.pilkom@example.test')
          AND k.kode_mk='BASDAT' AND k.kelas='A' AND s.nomor_pertemuan=99
        ON DUPLICATE KEY UPDATE id_jadwal=jadwal_sesi.id_jadwal;
        -- Izin awal Dimas menyiapkan skenario demo.
        INSERT IGNORE INTO laporan_ketidakhadiran
            (id_jadwal,id_kelas,id_asisten,id_kategori_absen,alasan,waktu_pengajuan,status_laporan)
        SELECT j.id_jadwal,k.id_kelas,a.id_asisten,kategori_izin,'Ada agenda akademik',NOW(),'diajukan'
        FROM jadwal_sesi j JOIN sesi_praktikum s USING(id_sesi)
        JOIN kelas_praktikum k USING(id_kelas) JOIN dosen d USING(id_dosen)
        JOIN asisten_praktikum a ON a.email='dimas@example.test'
        WHERE d.email='dosen@example.test' AND s.nomor_pertemuan=99 AND j.nomor_versi_jadwal=1;
        COMMIT;
    END IF;
END//
DELIMITER ;
CALL isi_data_presentasi_asprak();
DROP PROCEDURE isi_data_presentasi_asprak;
