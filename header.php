<?php
/**
 * header.php - kerangka halaman dengan sidebar (khusus halaman yang butuh login).
 * Variabel opsional sebelum include: $judul, $halaman
 */
require_once __DIR__ . '/config.php';
wajib_login();

$judul   = isset($judul) ? $judul : 'Label Barang';
$halaman = isset($halaman) ? $halaman : '';

// [label, file, path ikon SVG]
$menu = [
    'barang' => [
        'Data Barang', 'barang.php',
        'M3 5h18M3 12h18M3 19h18',
    ],
    'form' => [
        'Tambah Barang', 'form.php',
        'M12 5v14M5 12h14',
    ],
    'import' => [
        'Import Excel/CSV', 'import.php',
        'M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2',
    ],
    'pengaturan' => [
        'Pengaturan', 'pengaturan.php',
        'M12 15a3 3 0 100-6 3 3 0 000 6zM19.4 15a1.7 1.7 0 00.3 1.9l.1.1a2 2 0 11-2.8 2.8l-.1-.1a1.7 1.7 0 00-1.9-.3 1.7 1.7 0 00-1 1.5V21a2 2 0 11-4 0v-.1A1.7 1.7 0 008.9 19a1.7 1.7 0 00-1.9.4l-.1.1a2 2 0 11-2.8-2.8l.1-.1a1.7 1.7 0 00.3-1.9 1.7 1.7 0 00-1.5-1H3a2 2 0 110-4h.1A1.7 1.7 0 004.6 8.9a1.7 1.7 0 00-.4-1.9l-.1-.1a2 2 0 112.8-2.8l.1.1a1.7 1.7 0 001.9.3H9a1.7 1.7 0 001-1.5V3a2 2 0 114 0v.1a1.7 1.7 0 001 1.5 1.7 1.7 0 001.9-.3l.1-.1a2 2 0 112.8 2.8l-.1.1a1.7 1.7 0 00-.3 1.9V9a1.7 1.7 0 001.5 1H21a2 2 0 110 4h-.1a1.7 1.7 0 00-1.5 1z',
    ],
];

$notif = flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul) ?> - Label Barang</title>
<link rel="stylesheet" href="<?= e(base_url('assets/style.css')) ?>">
</head>
<body>

<div class="tata-letak">

    <aside class="sisi" id="sisi">
        <a class="merek" href="<?= e(base_url('barang.php')) ?>">
            <?php if ($src = logo_url()): ?>
                <img src="<?= e($src) ?>" alt="Logo">
            <?php endif; ?>
            <span>
                <strong>Label Barang</strong>
                <small><?= e(setting('nama_instansi', 'Instansi')) ?></small>
            </span>
        </a>

        <nav class="menu">
            <?php foreach ($menu as $kunci => $item): ?>
                <a href="<?= e(base_url($item[1])) ?>" class="<?= $halaman === $kunci ? 'aktif' : '' ?>">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= e($item[2]) ?>"/></svg>
                    <?= e($item[0]) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="sisi-kaki">
            <a href="<?= e(base_url('logout.php')) ?>" class="keluar">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9"/>
                </svg>
                Keluar
            </a>
        </div>
    </aside>

    <div class="tirai" id="tirai" hidden></div>

    <div class="utama">
        <header class="bar-atas">
            <button type="button" class="tombol-menu" id="tombol-menu"
                    aria-label="Buka menu" aria-controls="sisi" aria-expanded="false">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <span class="judul-bar"><?= e($judul) ?></span>
        </header>

        <main class="pembungkus konten">
        <?php if ($notif): ?>
            <div class="notif notif-<?= e($notif['tipe']) ?>"><?= $notif['pesan'] ?></div>
        <?php endif; ?>
