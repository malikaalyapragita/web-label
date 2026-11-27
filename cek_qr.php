<?php
/**
 * cek_qr.php - alat diagnosa "QR gagal".
 * Taruh file ini di folder web-label/ (sejajar dengan config.php),
 * buka lewat browser, lalu HAPUS setelah selesai (jangan dibiarkan di server).
 */

header('Content-Type: text/plain; charset=utf-8');

define('APP_DIR', __DIR__);
define('UPLOAD_DIR', APP_DIR . '/uploads');

echo "=== CEK LINGKUNGAN ===\n";
echo "PHP version : " . PHP_VERSION . "\n";
echo "GD aktif    : " . (extension_loaded('gd') ? 'YA' : 'TIDAK ADA <-- ini penyebabnya kalau TIDAK ADA') . "\n";
echo "open_basedir: " . (ini_get('open_basedir') ?: '(tidak dibatasi)') . "\n\n";

echo "=== CEK FOLDER uploads/ ===\n";
$uploads = UPLOAD_DIR;
echo "Path        : $uploads\n";
echo "Ada?        : " . (is_dir($uploads) ? 'ya' : 'TIDAK ADA') . "\n";
echo "Writable?   : " . (is_writable($uploads) ? 'ya' : 'TIDAK BISA DITULIS <-- kemungkinan penyebab') . "\n";
echo "Owner/perm  : " . (function_exists('posix_getpwuid') && file_exists($uploads)
        ? (posix_getpwuid(fileowner($uploads))['name'] ?? fileowner($uploads))
        : substr(sprintf('%o', @fileperms($uploads)), -4)) . "\n\n";

echo "=== CEK FOLDER uploads/qr/ ===\n";
$qrDir = $uploads . '/qr';
echo "Path        : $qrDir\n";
echo "Ada?        : " . (is_dir($qrDir) ? 'ya' : 'tidak ada (akan dicoba dibuat)') . "\n";
if (!is_dir($qrDir)) {
    $ok = @mkdir($qrDir, 0777, true);
    echo "mkdir()     : " . ($ok ? 'berhasil' : 'GAGAL <-- kemungkinan penyebab') . "\n";
}
echo "Writable?   : " . (is_writable($qrDir) ? 'ya' : 'TIDAK BISA DITULIS <-- kemungkinan penyebab') . "\n";
echo "Perm        : " . substr(sprintf('%o', @fileperms($qrDir)), -4) . "\n\n";

echo "=== TES TULIS FILE BIASA ===\n";
$testFile = $qrDir . '/_tes_tulis.txt';
$hasil = @file_put_contents($testFile, 'tes');
if ($hasil === false) {
    echo "GAGAL menulis file biasa ke uploads/qr/.\n";
    echo "Penyebab   : izin folder (permission) atau kepemilikan (ownership) salah.\n";
    echo "Solusi     : set folder 'uploads' dan 'uploads/qr' agar bisa ditulis oleh user PHP/web server,\n";
    echo "             misalnya lewat SSH/hosting panel: chmod -R 775 uploads (atau 777 kalau terpaksa),\n";
    echo "             lalu pastikan ownership foldernya sama dengan user PHP (mis. www-data / cpanel user).\n\n";
} else {
    echo "Berhasil menulis file biasa. (" . $hasil . " bytes)\n";
    @unlink($testFile);
    echo "\n";
}

echo "=== TES GENERATE QR SUNGGUHAN ===\n";
require_once APP_DIR . '/lib/qr.php';
try {
    $file = buat_qr_file('tes-diagnosa-' . time(), 8);
    if (is_file($file) && filesize($file) > 0) {
        echo "BERHASIL membuat QR: $file (" . filesize($file) . " bytes)\n";
        echo "-> Kalau ini berhasil tapi item tertentu masih 'QR gagal' saat cetak,\n";
        echo "   kemungkinan besar disk penuh / kuota hosting habis saat item itu dicetak,\n";
        echo "   atau nama filenya sempat konflik. Coba cetak ulang item itu saja.\n";
    } else {
        echo "GAGAL: file tidak terbentuk meski tidak ada exception.\n";
    }
} catch (Throwable $e) {
    echo "GAGAL dengan pesan asli: " . $e->getMessage() . "\n";
    echo "(Inilah pesan yang selama ini disembunyikan jadi cuma 'QR gagal' di label cetak)\n";
}

echo "\n=== SELESAI ===\n";
echo "Setelah selesai, HAPUS file cek_qr.php ini dari server untuk keamanan.\n";
