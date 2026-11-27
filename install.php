<?php
/**
 * install.php
 * Membuat database + tabel otomatis dari database.sql.
 * Dijalankan sekali saat aplikasi pertama kali dipasang / dipindah ke device lain.
 */
require_once __DIR__ . '/config.php';

$pesan  = null;
$sukses = false;
$sqlFile = APP_DIR . '/database.sql';

/** Pecah isi file .sql menjadi statement satuan. */
function pecah_sql($sql)
{
    $sql   = preg_replace('/^\s*--.*$/m', '', $sql);   // buang komentar
    $bagian = array_map('trim', explode(";\n", str_replace("\r\n", "\n", $sql) . "\n"));
    return array_values(array_filter($bagian, function ($s) {
        return $s !== '' && $s !== ';';
    }));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!is_file($sqlFile)) {
            throw new RuntimeException('File database.sql tidak ditemukan di folder aplikasi.');
        }

        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        foreach (pecah_sql(file_get_contents($sqlFile)) as $statement) {
            $pdo->exec(rtrim($statement, ";\n\t "));
        }

        // Pastikan folder upload ada & bisa ditulis oleh web server
        if (!is_dir(UPLOAD_DIR)) {
            @mkdir(UPLOAD_DIR, 0777, true);
        }
        @chmod(UPLOAD_DIR, 0777);

        $sukses = true;
        $pesan  = 'Database berhasil dibuat. Silakan login memakai <b>admin</b> / <b>admin123</b>.';
    } catch (Throwable $e) {
        $pesan = 'Gagal: ' . e($e->getMessage());
    }
}

// Cek apakah database sudah siap
$terpasang = false;
try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $terpasang = (bool) $pdo->query("SHOW TABLES LIKE 'barang'")->fetchColumn();
} catch (PDOException $e) {
    $terpasang = false;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pemasangan - Label Barang</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body class="layar-tengah">

<div class="kartu-auth">
    <h1 class="judul-auth">Pemasangan Aplikasi</h1>
    <p class="teks-kecil">Aplikasi Label Barang - sekali jalan saja.</p>

    <?php if ($pesan): ?>
        <div class="notif <?= $sukses ? 'notif-sukses' : 'notif-gagal' ?>"><?= $pesan ?></div>
    <?php endif; ?>

    <table class="tabel-info">
        <tr>
            <th>Server MySQL</th>
            <td><?= e(DB_HOST . ':' . DB_PORT) ?></td>
        </tr>
        <tr>
            <th>Database</th>
            <td><?= e(DB_NAME) ?></td>
        </tr>
        <tr>
            <th>Folder aplikasi</th>
            <td><?= e(APP_DIR) ?></td>
        </tr>
        <tr>
            <th>Alamat aplikasi</th>
            <td><?= e(base_url()) ?></td>
        </tr>
        <tr>
            <th>Status</th>
            <td>
                <?php if ($terpasang): ?>
                    <span class="badge badge-baik">Sudah terpasang</span>
                <?php else: ?>
                    <span class="badge badge-berat">Belum terpasang</span>
                <?php endif; ?>
            </td>
        </tr>
    </table>

    <?php if ($terpasang): ?>
        <a class="tombol tombol-utama tombol-blok" href="index.php">Masuk ke Aplikasi</a>
        <form method="post" class="mt-1"
              onsubmit="return confirm('Jalankan ulang database.sql? Tabel & data yang sudah ada tidak akan dihapus.')">
            <button type="submit" class="tombol tombol-netral tombol-blok">Jalankan Ulang database.sql</button>
        </form>
    <?php else: ?>
        <form method="post">
            <button type="submit" class="tombol tombol-utama tombol-blok">Pasang Sekarang</button>
        </form>
        <p class="teks-kecil mt-1">
            Kalau gagal, pastikan MySQL di XAMPP sudah menyala, lalu sesuaikan
            <code>DB_USER</code> / <code>DB_PASS</code> di file <code>config.php</code>.
        </p>
    <?php endif; ?>
</div>

</body>
</html>
