<?php
// Bagian kepala dan navigasi dipakai di dashboard, detail sesi, serta rekap.
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judulHalaman ?? 'Masuk') ?> · Jadwal Asprak</title>
    <link rel="stylesheet" href="gaya.css">
</head>
<body>
<header class="site-header">
    <div class="shell masthead">
        <a class="brand" href="index.php">
            <span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
            <span>Jadwal Asprak<small>Ilkom &amp; Pilkom</small></span>
        </a>
        <?php if ($akun): ?>
            <div class="profile">
                <div><strong><?= e($akun['nama']) ?></strong><small><?= $dosen ? 'Dosen' : 'Asisten praktikum' ?></small></div>
                <?php form('keluar'); ?><button class="quiet">Keluar</button></form>
            </div>
        <?php endif; ?>
    </div>
    <?php if ($akun): ?>
        <nav class="shell nav" aria-label="Menu utama">
            <a href="index.php" <?= $bagianAktif === 'jadwal' ? 'aria-current="page"' : '' ?>><?= $dosen ? 'Jadwal praktikum' : 'Jadwal saya' ?></a>
            <?php if ($dosen): ?>
                <a href="index.php?menu=kelas" <?= $bagianAktif === 'kelas' ? 'aria-current="page"' : '' ?>>Kelas dan penugasan</a>
                <a href="laporan.php" <?= $bagianAktif === 'rekap' ? 'aria-current="page"' : '' ?>>Rekap</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</header>
