<?php
/**
 * qr.php - menampilkan QR Code sebuah barang sebagai gambar PNG.
 * Contoh: <img src="qr.php?kode=12.01...002">
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/qr.php';

$kode = trim((string) ($_GET['kode'] ?? ''));
$ukuran = min(12, max(3, (int) ($_GET['s'] ?? 6)));

$stmt = db()->prepare('SELECT kode_barang FROM barang WHERE kode_barang = ? LIMIT 1');
$stmt->execute([$kode]);
$barang = $stmt->fetch();

if (!$barang) {
    http_response_code(404);
    exit;
}

try {
    $file = buat_qr_file(qr_url($barang['kode_barang']), $ukuran);
} catch (Throwable $e) {
    http_response_code(500);
    exit;
}

header('Content-Type: image/png');
header('Content-Length: ' . filesize($file));
header('Cache-Control: private, max-age=3600');
readfile($file);
