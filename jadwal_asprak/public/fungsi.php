<?php
declare(strict_types=1);

// Amankan isi teks sebelum ditampilkan di HTML.
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Jalankan kueri dengan parameter terpisah dari perintah SQL.
function sql(string $query, array $params = []): mysqli_stmt
{
    global $db;
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    return $stmt;
}

// Gunakan rows untuk daftar dan row untuk satu record.
function rows(string $query, array $params = []): array
{
    return sql($query, $params)->get_result()->fetch_all(MYSQLI_ASSOC);
}

function row(string $query, array $params = []): ?array
{
    return sql($query, $params)->get_result()->fetch_assoc();
}

// Ambil nilai teks dari formulir.
function input(string $key): string
{
    return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
}

// Hentikan aksi dan tampilkan pesan jika syaratnya gagal.
function pastikan(bool $ok, string $pesan): void
{
    if (!$ok) {
        throw new DomainException($pesan);
    }
}

// Arahkan browser setelah menyimpan agar refresh tidak mengirim ulang formulir.
function pindah(string $url = 'index.php'): never
{
    header('Location: ' . $url, true, 303);
    exit;
}

// Setiap formulir POST membawa nama aksi dan token sesi.
function form(string $aksi): void
{
    $tujuan = $aksi === 'keluar' ? ' action="index.php"' : '';
    echo '<form method="post"' . $tujuan . '><input type="hidden" name="token" value="' . e($_SESSION['token']) .
         '"><input type="hidden" name="aksi" value="' . e($aksi) . '">';
}

// Cetak daftar pilihan dari hasil kueri.
function pilihan(string $nama, array $data, string $kunci, string $label): void
{
    echo '<select name="' . e($nama) . '" required><option value="">Pilih</option>';
    foreach ($data as $item) {
        echo '<option value="' . e($item[$kunci]) . '">' . e($item[$label]) . '</option>';
    }
    echo '</select>';
}

// Baca tanggal dan jam, lalu pastikan urutan waktunya masuk akal.
function jadwalInput(): array
{
    $tanggal = input('tanggal');
    $awal = input('mulai');
    $akhir = input('selesai');
    $ruang = (int) input('ruang');
    $hari = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);
    pastikan((bool) $hari && $hari->format('Y-m-d') === $tanggal
        && preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $awal) === 1
        && preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $akhir) === 1
        && $akhir > $awal && $ruang > 0, 'Isi tanggal, ruang dan jam yang valid.');
    return [$ruang, $tanggal, $awal, $akhir];
}

// Bandingkan dengan versi terakhir setiap sesi yang masih aktif.
function pastikanJadwalTersedia(int $kelas, array $waktu, int $abaikanSesi = 0): void
{
    [$ruang, $tanggal, $awal, $akhir] = $waktu;
    $bentrok = row("SELECT s.topik
        FROM jadwal_sesi j JOIN sesi_praktikum s USING(id_sesi)
        JOIN kelas_praktikum k USING(id_kelas)
        JOIN kelas_praktikum tujuan ON tujuan.id_kelas=?
        WHERE j.tanggal=? AND j.jam_mulai<? AND j.jam_selesai>?
          AND s.id_sesi<>? AND s.status_sesi NOT IN ('batal','terlaksana')
          AND j.nomor_versi_jadwal=(SELECT MAX(v.nomor_versi_jadwal)
              FROM jadwal_sesi v WHERE v.id_sesi=s.id_sesi)
          AND (j.id_ruang=? OR k.id_kelas=tujuan.id_kelas OR k.id_dosen=tujuan.id_dosen
              OR EXISTS (
                  SELECT 1 FROM penugasan_asisten p JOIN penugasan_asisten q USING(id_asisten)
                  WHERE p.id_kelas=k.id_kelas AND q.id_kelas=tujuan.id_kelas
              ))
        LIMIT 1", [$kelas,$tanggal,$akhir,$awal,$abaikanSesi,$ruang]);
    pastikan($bentrok === null, 'Jadwal bertabrakan dengan sesi aktif lain pada ruang, kelas, dosen, atau asisten. Pilih waktu lain.');
}

// Simpan status baru dan jejak perubahannya.
function statusSesi(array $sesi, string $status): void
{
    if ($sesi['status_sesi'] === $status) {
        return;
    }
    sql('UPDATE sesi_praktikum SET status_sesi=? WHERE id_sesi=?', [$status, $sesi['id_sesi']]);
    sql('INSERT INTO riwayat_status_sesi (id_sesi,status_sebelumnya,status_baru,waktu_perubahan)
         VALUES (?,?,?,NOW())', [$sesi['id_sesi'], $sesi['status_sesi'], $status]);
}

// Tampilkan tautan unduh dan formulir unggah sesuai izin akun.
function lampiran(string $jenis, int $sesi, int $induk, array $berkas, bool $unggah): void
{
    $url = 'lampiran.php?' . http_build_query(['jenis' => $jenis, 'sesi' => $sesi, 'induk' => $induk]);
    foreach ($berkas as $item) {
        if (preg_match('/^[a-f0-9]{40}\.(pdf|jpg|png)$/D', $item['lokasi'])) {
            echo '<p><a href="' . e($url . '&id=' . $item['id']) . '">' . e($item['nama']) . '</a></p>';
        }
    }
    if ($unggah) {
        echo '<details><summary>Lampiran</summary><form method="post" enctype="multipart/form-data" action="' . e($url) . '">';
        echo '<input type="hidden" name="token" value="' . e($_SESSION['token']) . '">';
        echo '<label>PDF, JPG atau PNG maksimal 2 MB<input name="berkas" type="file" accept=".pdf,.jpg,.jpeg,.png" required></label>';
        echo '<button>Unggah</button></form></details>';
    }
}

// Format tanggal lokal untuk tampilan. Nilai dalam database tetap berbentuk DATE.
function tanggalTampil(?string $tanggal): string
{
    if ($tanggal === null) {
        return 'Belum ditetapkan';
    }
    $bulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    [$tahun,$nomor,$hari] = explode('-', $tanggal);
    return (int) $hari . ' ' . $bulan[(int) $nomor - 1] . ' ' . $tahun;
}

// Warna status melengkapi label teks agar sesi lebih cepat dibaca.
function lencanaStatus(string $status): void
{
    [$label, $warna] = match ($status) {
        'terjadwal' => ['Terjadwal', ''],
        'tetap_berjalan' => ['Tetap berjalan', 'hijau'],
        'menunggu_jadwal_baru' => ['Menunggu jadwal baru', 'kuning'],
        'dijadwal_ulang' => ['Dijadwalkan ulang', ''],
        'terlaksana' => ['Terlaksana', 'hijau'],
        'batal' => ['Dibatalkan', 'merah'],
        default => [ucfirst(str_replace('_', ' ', $status)), ''],
    };
    echo '<span class="badge ' . e($warna) . '">' . e($label) . '</span>';
}
