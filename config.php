<?php
/**
 * config.php
 * Konfigurasi database, koneksi, dan helper yang dipakai semua halaman.
 *
 * Semua path (file & URL) dideteksi otomatis, jadi folder ini bisa dipindah
 * ke device / folder / hosting lain tanpa mengubah kode.
 */

// ---------------------------------------------------------------------
// Koneksi database - ubah bagian ini kalau MySQL Anda pakai user/password lain
// ---------------------------------------------------------------------
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'db_label_barang');

// ---------------------------------------------------------------------
// Path folder (otomatis, jangan diubah)
// ---------------------------------------------------------------------
define('APP_DIR',     __DIR__);                          // folder aplikasi
define('UPLOAD_DIR',  APP_DIR . DIRECTORY_SEPARATOR . 'uploads');
define('ASSET_DIR',   APP_DIR . DIRECTORY_SEPARATOR . 'assets');

date_default_timezone_set('Asia/Jakarta');
mb_internal_encoding('UTF-8');

if (session_status() === PHP_SESSION_NONE) {
    session_name('LABELBARANG');
    session_start();
}

// ---------------------------------------------------------------------
// Koneksi PDO
// ---------------------------------------------------------------------
/** @return PDO */
function db()
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        // Database belum ada / belum diimport -> arahkan ke installer
        if (basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'install.php') {
            header('Location: install.php');
            exit;
        }
        throw $e;
    }
    return $pdo;
}

// ---------------------------------------------------------------------
// URL dinamis
// ---------------------------------------------------------------------

/**
 * URL dasar aplikasi, dideteksi otomatis dari request.
 * Bisa dipaksa lewat Pengaturan (dipakai untuk QR Code agar tetap valid
 * walau label dicetak dari komputer lain).
 */
function base_url($path = '')
{
    static $auto = null;

    if ($auto === null) {
        $https  = (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off')
               || (($_SERVER['SERVER_PORT'] ?? '') == 443);
        $scheme = $https ? 'https' : 'http';
        $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $dir    = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        $dir    = ($dir === '/' || $dir === '.') ? '' : rtrim($dir, '/');
        $auto   = $scheme . '://' . $host . $dir;
    }

    return rtrim($auto, '/') . '/' . ltrim($path, '/');
}

/**
 * URL yang ditanam di dalam QR Code. Memakai base_url dari Pengaturan bila diisi,
 * kalau kosong ikut alamat yang sedang dibuka.
 */
function qr_url($kode_barang)
{
    $override = trim((string) setting('base_url', ''));
    $root     = $override !== '' ? rtrim($override, '/') : rtrim(base_url(), '/');
    return $root . '/detail.php?kode=' . rawurlencode($kode_barang);
}

// ---------------------------------------------------------------------
// Pengaturan
// ---------------------------------------------------------------------
function setting($key, $default = '')
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (db()->query('SELECT nama_key, nilai FROM pengaturan') as $row) {
                $cache[$row['nama_key']] = $row['nilai'];
            }
        } catch (PDOException $e) {
            $cache = [];
        }
    }
    return array_key_exists($key, $cache) && $cache[$key] !== null ? $cache[$key] : $default;
}

function setting_save(array $data)
{
    $stmt = db()->prepare(
        'INSERT INTO pengaturan (nama_key, nilai) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)'
    );
    foreach ($data as $key => $value) {
        $stmt->execute([$key, $value]);
    }
}

/** Path file logo di disk, null bila tidak ada. */
function logo_path()
{
    $file = trim((string) setting('logo', 'logo.png'));
    if ($file === '') {
        return null;
    }
    foreach ([UPLOAD_DIR, ASSET_DIR] as $dir) {
        $full = $dir . DIRECTORY_SEPARATOR . basename($file);
        if (is_file($full)) {
            return $full;
        }
    }
    return null;
}

/** URL logo untuk ditampilkan di halaman web. */
function logo_url()
{
    $path = logo_path();
    if ($path === null) {
        return null;
    }
    $folder = basename(dirname($path));
    return base_url($folder . '/' . basename($path)) . '?v=' . filemtime($path);
}

// ---------------------------------------------------------------------
// Autentikasi
// ---------------------------------------------------------------------
function is_login()
{
    return !empty($_SESSION['user_id']);
}

function wajib_login()
{
    if (!is_login()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? null;
        header('Location: ' . base_url('index.php'));
        exit;
    }
}

// ---------------------------------------------------------------------
// Keamanan form (CSRF)
// ---------------------------------------------------------------------
function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="_csrf" value="' . csrf_token() . '">';
}

function csrf_cek()
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }
    $token = $_POST['_csrf'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(400);
        exit('Sesi form sudah kedaluwarsa. Silakan muat ulang halaman lalu ulangi.');
    }
}

// ---------------------------------------------------------------------
// Helper tampilan
// ---------------------------------------------------------------------
function e($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function rupiah($angka)
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

function flash($pesan = null, $tipe = 'sukses')
{
    if ($pesan !== null) {
        $_SESSION['flash'] = ['pesan' => $pesan, 'tipe' => $tipe];
        return null;
    }
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $data = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $data;
}

function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

// ---------------------------------------------------------------------
// Kode barang
// ---------------------------------------------------------------------

/** Ganti placeholder {TAHUN} pada prefix dengan tahun pembelian. */
function prefix_kode($tahun = null)
{
    $prefix = (string) setting('prefix_kode', '');
    $tahun  = $tahun ? (string) $tahun : date('Y');
    return str_replace(['{TAHUN}', '{tahun}'], $tahun, $prefix);
}

/**
 * Buat kode barang berikutnya: prefix + nomor urut (angka terakhir + 1).
 * Nomor urut dihitung per-prefix, jadi tiap tahun / jenis barang punya urutan sendiri.
 */
function kode_berikutnya($prefix)
{
    $digit = max(1, (int) setting('digit_urut', 3));
    $like  = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $prefix) . '%';

    $stmt = db()->prepare(
        'SELECT MAX(CAST(SUBSTRING(kode_barang, ?) AS UNSIGNED)) AS urut
           FROM barang
          WHERE kode_barang LIKE ?'
    );
    $stmt->execute([mb_strlen($prefix) + 1, $like]);
    $urut = (int) $stmt->fetchColumn();

    return $prefix . str_pad($urut + 1, $digit, '0', STR_PAD_LEFT);
}

/** Simpan barang baru; kode kosong = digenerate otomatis (aman dari bentrok). */
function simpan_barang_baru(array $data, $prefix = null)
{
    $kolom = 'kode_barang, nama_barang, merek, tahun_pembelian, asal_usul, kondisi, harga, tempat';
    $stmt  = db()->prepare("INSERT INTO barang ($kolom) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");

    $otomatis = trim((string) ($data['kode_barang'] ?? '')) === '';
    $prefix   = $prefix !== null ? $prefix : prefix_kode($data['tahun_pembelian'] ?? null);

    // Kalau kode digenerate, ulangi bila ada yang menyerobot nomor urut yang sama.
    for ($percobaan = 0; $percobaan < 10; $percobaan++) {
        $kode = $otomatis ? kode_berikutnya($prefix) : trim($data['kode_barang']);
        try {
            $stmt->execute([
                $kode,
                $data['nama_barang'],
                $data['merek'] !== '' ? $data['merek'] : null,
                $data['tahun_pembelian'] !== '' ? (int) $data['tahun_pembelian'] : null,
                $data['asal_usul'],
                $data['kondisi'],
                (float) $data['harga'],
                $data['tempat'] !== '' ? $data['tempat'] : null,
            ]);
            return $kode;
        } catch (PDOException $e) {
            $duplikat = $e->errorInfo[1] == 1062;
            if (!$duplikat || !$otomatis) {
                throw $e;
            }
        }
    }
    throw new RuntimeException('Gagal membuat kode barang otomatis, silakan coba lagi.');
}

// Daftar pilihan dropdown
const PILIHAN_ASAL   = ['Belanja Modal', 'Hibah', 'Pembelian'];
const PILIHAN_KONDISI = ['Baik', 'Rusak Ringan', 'Rusak Berat'];
