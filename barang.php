<?php
/**
 * barang.php - daftar barang, pencarian, dan pemilihan barang untuk dicetak.
 */
require_once __DIR__ . '/config.php';

$judul   = 'Data Barang';
$halaman = 'barang';

// ------------------------- filter & pencarian -------------------------
$q       = trim($_GET['q'] ?? '');
$kondisi = $_GET['kondisi'] ?? '';
$tahun   = $_GET['tahun'] ?? '';
$hal     = max(1, (int) ($_GET['hal'] ?? 1));
$perHal  = 25;

$where  = [];
$params = [];

if ($q !== '') {
    // Cari berdasarkan nama / kode / tempat
    $where[]  = '(nama_barang LIKE ? OR kode_barang LIKE ? OR tempat LIKE ? OR merek LIKE ?)';
    $cari     = '%' . $q . '%';
    $params   = array_merge($params, [$cari, $cari, $cari, $cari]);
}
if (in_array($kondisi, PILIHAN_KONDISI, true)) {
    $where[]  = 'kondisi = ?';
    $params[] = $kondisi;
}
if ($tahun !== '' && ctype_digit($tahun)) {
    $where[]  = 'tahun_pembelian = ?';
    $params[] = (int) $tahun;
}

$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

require_once __DIR__ . '/header.php';

$stmt = db()->prepare("SELECT COUNT(*) FROM barang $sqlWhere");
$stmt->execute($params);
$total     = (int) $stmt->fetchColumn();
$totalHal  = max(1, (int) ceil($total / $perHal));
$hal       = min($hal, $totalHal);
$offset    = ($hal - 1) * $perHal;

$stmt = db()->prepare(
    "SELECT * FROM barang $sqlWhere ORDER BY tahun_pembelian DESC, kode_barang ASC LIMIT $perHal OFFSET $offset"
);
$stmt->execute($params);
$daftar = $stmt->fetchAll();

// Ringkasan
$ringkas = db()->query(
    "SELECT COUNT(*) AS jml,
            COALESCE(SUM(harga), 0) AS nilai,
            SUM(kondisi = 'Baik') AS baik,
            SUM(kondisi <> 'Baik') AS rusak
       FROM barang"
)->fetch();

$daftarTahun = db()->query(
    'SELECT DISTINCT tahun_pembelian FROM barang
      WHERE tahun_pembelian IS NOT NULL ORDER BY tahun_pembelian DESC'
)->fetchAll(PDO::FETCH_COLUMN);

/** Bangun URL halaman ini dengan sebagian parameter diganti. */
function url_filter(array $ganti = [])
{
    $p = array_merge(['q' => $_GET['q'] ?? '', 'kondisi' => $_GET['kondisi'] ?? '', 'tahun' => $_GET['tahun'] ?? ''], $ganti);
    return 'barang.php?' . http_build_query(array_filter($p, function ($v) { return $v !== '' && $v !== null; }));
}
?>

<div class="ringkasan">
    <div class="kotak-ringkas">
        <span class="angka"><?= number_format((int) $ringkas['jml'], 0, ',', '.') ?></span>
        <span class="teks-kecil">Total Barang</span>
    </div>
    <div class="kotak-ringkas">
        <span class="angka"><?= number_format((int) $ringkas['baik'], 0, ',', '.') ?></span>
        <span class="teks-kecil">Kondisi Baik</span>
    </div>
    <div class="kotak-ringkas">
        <span class="angka"><?= number_format((int) $ringkas['rusak'], 0, ',', '.') ?></span>
        <span class="teks-kecil">Perlu Perhatian</span>
    </div>
    <div class="kotak-ringkas">
        <span class="angka kecil"><?= rupiah($ringkas['nilai']) ?></span>
        <span class="teks-kecil">Total Nilai Aset</span>
    </div>
</div>

<form class="baris-cari" method="get" action="barang.php">
    <input type="search" name="q" value="<?= e($q) ?>"
           placeholder="Cari nama, kode, merek, atau tempat barang&hellip;">

    <select name="kondisi">
        <option value="">Semua Kondisi</option>
        <?php foreach (PILIHAN_KONDISI as $opsi): ?>
            <option value="<?= e($opsi) ?>" <?= $kondisi === $opsi ? 'selected' : '' ?>><?= e($opsi) ?></option>
        <?php endforeach; ?>
    </select>

    <select name="tahun">
        <option value="">Semua Tahun</option>
        <?php foreach ($daftarTahun as $th): ?>
            <option value="<?= e($th) ?>" <?= (string) $tahun === (string) $th ? 'selected' : '' ?>><?= e($th) ?></option>
        <?php endforeach; ?>
    </select>

    <button type="submit" class="tombol tombol-utama">Cari</button>
    <?php if ($q !== '' || $kondisi !== '' || $tahun !== ''): ?>
        <a class="tombol tombol-netral" href="barang.php">Reset</a>
    <?php endif; ?>
</form>

<form method="post" action="cetak.php" target="_blank" id="form-cetak">
    <?= csrf_field() ?>
    <input type="hidden" name="filter" value="<?= e(http_build_query(['q' => $q, 'kondisi' => $kondisi, 'tahun' => $tahun])) ?>">

    <div class="baris-aksi">
        <div class="teks-kecil">
            <?php if ($total > 0): ?>
                Menampilkan <b><?= $offset + 1 ?>-<?= min($offset + $perHal, $total) ?></b>
                dari <b><?= $total ?></b> barang
            <?php else: ?>
                Tidak ada barang yang cocok
            <?php endif; ?>
            <?php if ($q !== ''): ?>untuk &ldquo;<?= e($q) ?>&rdquo;<?php endif; ?>
            &middot; <span id="jml-pilih">0</span> dipilih
            <?php if ($daftar): ?>
                <label class="pilih-semua-hp">
                    <input type="checkbox" class="pilih-semua"> Pilih semua di halaman ini
                </label>
            <?php endif; ?>
        </div>
        <div class="grup-tombol">
            <button type="submit" name="mode" value="pilihan" class="tombol tombol-utama">Cetak Label Terpilih</button>
            <button type="submit" name="mode" value="semua" class="tombol tombol-netral"
                    onclick="return confirm('Cetak label untuk semua <?= $total ?> barang hasil pencarian?')">
                Cetak Semua Hasil
            </button>
            <a class="tombol tombol-netral" href="form.php">+ Tambah</a>
        </div>
    </div>

    <div class="bungkus-tabel">
    <table class="tabel tabel-data">
        <thead>
        <tr>
            <th class="kolom-centang"><input type="checkbox" class="pilih-semua" title="Pilih semua di halaman ini"></th>
            <th class="kolom-kode">Kode Barang</th>
            <th>Nama Barang</th>
            <th>Merek / Jenis</th>
            <th class="rata-tengah">Tahun</th>
            <th>Tempat</th>
            <th class="rata-tengah">Kondisi</th>
            <th class="rata-kanan">Harga</th>
            <th class="rata-tengah">Aksi</th>
        </tr>
        </thead>
        <tbody>
        <?php if (!$daftar): ?>
            <tr><td colspan="9" class="kosong">
                Belum ada data barang.
                <a href="form.php">Tambah manual</a> atau <a href="import.php">import dari Excel/CSV</a>.
            </td></tr>
        <?php endif; ?>

        <?php foreach ($daftar as $b): ?>
            <tr>
                <td class="kolom-centang">
                    <input type="checkbox" class="pilih" name="id[]" value="<?= (int) $b['id'] ?>">
                </td>
                <td class="kolom-kode sel-kode" data-label="Kode Barang"><code class="kode"><?= e($b['kode_barang']) ?></code></td>
                <td class="sel-nama" data-label="Nama Barang"><strong><?= e($b['nama_barang']) ?></strong></td>
                <td class="sel-merek" data-label="Merek / Jenis"><?= e($b['merek'] ?: '-') ?></td>
                <td class="rata-tengah sel-data" data-label="Tahun"><?= e($b['tahun_pembelian'] ?: '-') ?></td>
                <td class="sel-data" data-label="Tempat"><?= e($b['tempat'] ?: '-') ?></td>
                <td class="rata-tengah sel-data" data-label="Kondisi">
                    <span class="badge <?= $b['kondisi'] === 'Baik' ? 'badge-baik' : ($b['kondisi'] === 'Rusak Ringan' ? 'badge-ringan' : 'badge-berat') ?>">
                        <?= e($b['kondisi']) ?>
                    </span>
                </td>
                <td class="rata-kanan sel-data" data-label="Harga"><?= rupiah($b['harga']) ?></td>
                <td class="rata-tengah nowrap sel-aksi">
                    <a class="tautan-aksi" href="detail.php?kode=<?= urlencode($b['kode_barang']) ?>" target="_blank">Lihat</a>
                    <a class="tautan-aksi" href="form.php?id=<?= (int) $b['id'] ?>">Ubah</a>
                    <a class="tautan-aksi bahaya" href="hapus.php?id=<?= (int) $b['id'] ?>">Hapus</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</form>

<?php if ($totalHal > 1): ?>
<nav class="halaman" aria-label="Navigasi halaman">
    <?php if ($hal > 1): ?>
        <a href="<?= e(url_filter(['hal' => $hal - 1])) ?>" aria-label="Halaman sebelumnya">&lsaquo;</a>
    <?php else: ?>
        <span class="mati" aria-hidden="true">&lsaquo;</span>
    <?php endif; ?>

    <?php for ($i = 1; $i <= $totalHal; $i++): ?>
        <?php if ($i === 1 || $i === $totalHal || abs($i - $hal) <= 2): ?>
            <a href="<?= e(url_filter(['hal' => $i])) ?>"
               class="<?= $i === $hal ? 'aktif' : '' ?>"
               <?= $i === $hal ? 'aria-current="page"' : '' ?>><?= $i ?></a>
        <?php elseif (abs($i - $hal) === 3): ?>
            <span class="titik">&hellip;</span>
        <?php endif; ?>
    <?php endfor; ?>

    <?php if ($hal < $totalHal): ?>
        <a href="<?= e(url_filter(['hal' => $hal + 1])) ?>" aria-label="Halaman berikutnya">&rsaquo;</a>
    <?php else: ?>
        <span class="mati" aria-hidden="true">&rsaquo;</span>
    <?php endif; ?>
</nav>
<?php endif; ?>

<script>
(function () {
    // Ada dua kotak "pilih semua": di kepala tabel (desktop) dan di atas daftar (HP)
    var semua  = Array.prototype.slice.call(document.querySelectorAll('.pilih-semua'));
    var kotak  = Array.prototype.slice.call(document.querySelectorAll('.pilih'));
    var jumlah = document.getElementById('jml-pilih');

    if (!kotak.length) {
        return;
    }

    function perbarui() {
        var n = kotak.filter(function (c) { return c.checked; }).length;
        jumlah.textContent = n;
        semua.forEach(function (s) {
            s.checked = n > 0 && n === kotak.length;
            s.indeterminate = n > 0 && n < kotak.length;
        });
    }

    semua.forEach(function (s) {
        s.addEventListener('change', function () {
            kotak.forEach(function (c) { c.checked = s.checked; });
            perbarui();
        });
    });
    kotak.forEach(function (c) { c.addEventListener('change', perbarui); });

    document.getElementById('form-cetak').addEventListener('submit', function (ev) {
        var tombol = ev.submitter;
        if (tombol && tombol.value === 'pilihan' && !kotak.some(function (c) { return c.checked; })) {
            ev.preventDefault();
            alert('Centang dulu barang yang mau dicetak labelnya.');
        }
    });
})();
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
