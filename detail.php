<?php
/**
 * detail.php - halaman yang terbuka saat QR Code pada label discan.
 * Bisa diakses tanpa login supaya siapa pun yang memegang label bisa mengecek data.
 */
require_once __DIR__ . '/config.php';

$kode = trim((string) ($_GET['kode'] ?? ''));

$stmt = db()->prepare('SELECT * FROM barang WHERE kode_barang = ? LIMIT 1');
$stmt->execute([$kode]);
$barang = $stmt->fetch();

$kelasKondisi = [
    'Baik'         => 'badge-baik',
    'Rusak Ringan' => 'badge-ringan',
    'Rusak Berat'  => 'badge-berat',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $barang ? e($barang['nama_barang']) : 'Barang Tidak Ditemukan' ?> - Data Barang</title>
<link rel="stylesheet" href="<?= e(base_url('assets/style.css')) ?>">
</head>
<body class="layar-tengah">

<div class="kartu-detail">

    <div class="kop-detail">
        <?php if ($src = logo_url()): ?>
            <img src="<?= e($src) ?>" alt="Logo">
        <?php endif; ?>
        <div>
            <small><?= e(setting('nama_pemda', '')) ?></small>
            <strong><?= e(setting('nama_instansi', '')) ?></strong>
        </div>
    </div>

    <?php if (!$barang): ?>

        <div class="notif notif-gagal">
            Data barang dengan kode <b><?= e($kode) ?></b> tidak ditemukan.
        </div>
        <p class="teks-kecil">
            Kemungkinan barang sudah dihapus dari daftar inventaris, atau QR Code pada label kurang jelas terbaca.
        </p>

    <?php else: ?>

        <h1 class="judul-detail"><?= e($barang['nama_barang']) ?></h1>
        <p class="subjudul-detail"><?= e($barang['merek'] ?: 'Tanpa keterangan merek / jenis') ?></p>

        <div class="qr-detail">
            <img src="<?= e(base_url('qr.php?kode=' . urlencode($barang['kode_barang']))) ?>" alt="QR Code">
        </div>

        <table class="tabel-info">
            <tr>
                <th>Kode Barang</th>
                <td><code class="kode"><?= e($barang['kode_barang']) ?></code></td>
            </tr>
            <tr>
                <th>Tahun Pembelian</th>
                <td><?= e($barang['tahun_pembelian'] ?: '-') ?></td>
            </tr>
            <tr>
                <th>Asal Usul</th>
                <td><?= e($barang['asal_usul']) ?></td>
            </tr>
            <tr>
                <th>Kondisi</th>
                <td>
                    <span class="badge <?= $kelasKondisi[$barang['kondisi']] ?? '' ?>"><?= e($barang['kondisi']) ?></span>
                </td>
            </tr>
            <tr>
                <th>Harga Perolehan</th>
                <td><?= rupiah($barang['harga']) ?></td>
            </tr>
            <tr>
                <th>Tempat Barang</th>
                <td><?= e($barang['tempat'] ?: '-') ?></td>
            </tr>
            <tr>
                <th>Terakhir Diperbarui</th>
                <td><?= e(date('d/m/Y H:i', strtotime($barang['updated_at']))) ?></td>
            </tr>
        </table>

        <?php if (is_login()): ?>
            <div class="grup-tombol mt-1">
                <a class="tombol tombol-utama" href="<?= e(base_url('form.php?id=' . (int) $barang['id'])) ?>">Ubah Data</a>
                <a class="tombol tombol-netral" href="<?= e(base_url('barang.php')) ?>">Daftar Barang</a>
            </div>
        <?php endif; ?>

    <?php endif; ?>

    <p class="teks-kecil rata-tengah mt-1">
        <?= e(setting('nama_instansi', '')) ?> &middot; Aplikasi Label Barang
    </p>
</div>

</body>
</html>
