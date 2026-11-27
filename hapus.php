<?php
/**
 * hapus.php - konfirmasi lalu hapus satu barang.
 */
require_once __DIR__ . '/config.php';
wajib_login();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = db()->prepare('SELECT * FROM barang WHERE id = ?');
$stmt->execute([$id]);
$barang = $stmt->fetch();

if (!$barang) {
    flash('Data barang tidak ditemukan.', 'gagal');
    redirect(base_url('barang.php'));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    db()->prepare('DELETE FROM barang WHERE id = ?')->execute([$id]);
    flash('Barang <b>' . e($barang['nama_barang']) . '</b> berhasil dihapus.');
    redirect(base_url('barang.php'));
}

$judul   = 'Hapus Barang';
$halaman = 'barang';
require_once __DIR__ . '/header.php';
?>

<div class="kartu kartu-sempit">
    <h1>Hapus Barang?</h1>
    <p>Data berikut akan dihapus permanen dan tidak bisa dikembalikan.</p>

    <table class="tabel-info">
        <tr><th>Kode Barang</th><td><code class="kode"><?= e($barang['kode_barang']) ?></code></td></tr>
        <tr><th>Nama Barang</th><td><?= e($barang['nama_barang']) ?></td></tr>
        <tr><th>Merek / Jenis</th><td><?= e($barang['merek'] ?: '-') ?></td></tr>
        <tr><th>Tempat</th><td><?= e($barang['tempat'] ?: '-') ?></td></tr>
    </table>

    <form method="post" class="grup-tombol mt-1">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $barang['id'] ?>">
        <button type="submit" class="tombol tombol-bahaya">Ya, Hapus</button>
        <a class="tombol tombol-netral" href="barang.php">Batal</a>
    </form>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
