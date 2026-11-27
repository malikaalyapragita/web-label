<?php
/**
 * form.php - tambah / ubah data barang.
 */
require_once __DIR__ . '/config.php';
wajib_login();

$id     = (int) ($_GET['id'] ?? 0);
$edit   = $id > 0;
$error  = null;

// Nilai awal (sekaligus daftar kolom yang boleh diisi dari form)
$data = [
    'kode_barang'     => '',
    'nama_barang'     => '',
    'merek'           => '',
    'tahun_pembelian' => date('Y'),
    'asal_usul'       => 'Belanja Modal',
    'kondisi'         => 'Baik',
    'harga'           => '',
    'tempat'          => '',
];
$kolomForm = array_keys($data);

if ($edit) {
    $stmt = db()->prepare('SELECT * FROM barang WHERE id = ?');
    $stmt->execute([$id]);
    $baris = $stmt->fetch();
    if (!$baris) {
        flash('Data barang tidak ditemukan.', 'gagal');
        redirect(base_url('barang.php'));
    }
    $data = array_merge($data, $baris);
}

$modeKode = $_POST['mode_kode'] ?? ($edit ? 'manual' : 'otomatis');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();

    foreach ($kolomForm as $kolom) {
        $data[$kolom] = trim((string) ($_POST[$kolom] ?? ''));
    }
    $prefixInput = trim((string) ($_POST['prefix_kode'] ?? ''));
    // Harga boleh diketik "2.750.000" atau "2750000"
    $data['harga'] = (float) str_replace([',', '.', ' ', 'Rp'], '', $data['harga']);

    if ($data['nama_barang'] === '') {
        $error = 'Nama barang wajib diisi.';
    } elseif (!in_array($data['asal_usul'], PILIHAN_ASAL, true)) {
        $error = 'Asal usul tidak valid.';
    } elseif (!in_array($data['kondisi'], PILIHAN_KONDISI, true)) {
        $error = 'Kondisi barang tidak valid.';
    } elseif ($data['tahun_pembelian'] !== '' && !preg_match('/^\d{4}$/', $data['tahun_pembelian'])) {
        $error = 'Tahun pembelian harus 4 digit angka.';
    } elseif ($modeKode === 'manual' && $data['kode_barang'] === '') {
        $error = 'Kode barang wajib diisi kalau memilih mode manual.';
    }

    if (!$error) {
        try {
            if ($edit) {
                $stmt = db()->prepare(
                    'UPDATE barang SET kode_barang = ?, nama_barang = ?, merek = ?, tahun_pembelian = ?,
                            asal_usul = ?, kondisi = ?, harga = ?, tempat = ?
                      WHERE id = ?'
                );
                $stmt->execute([
                    $data['kode_barang'],
                    $data['nama_barang'],
                    $data['merek'] !== '' ? $data['merek'] : null,
                    $data['tahun_pembelian'] !== '' ? (int) $data['tahun_pembelian'] : null,
                    $data['asal_usul'],
                    $data['kondisi'],
                    $data['harga'],
                    $data['tempat'] !== '' ? $data['tempat'] : null,
                    $id,
                ]);
                flash('Data barang <b>' . e($data['nama_barang']) . '</b> berhasil diperbarui.');
            } else {
                if ($modeKode === 'otomatis') {
                    $data['kode_barang'] = '';
                }
                $prefix = $prefixInput !== ''
                    ? str_replace(['{TAHUN}', '{tahun}'], $data['tahun_pembelian'] ?: date('Y'), $prefixInput)
                    : prefix_kode($data['tahun_pembelian']);

                $kode = simpan_barang_baru($data, $prefix);
                flash('Barang tersimpan dengan kode <b>' . e($kode) . '</b>.');
            }
            redirect(base_url('barang.php'));
        } catch (PDOException $ex) {
            $error = $ex->errorInfo[1] == 1062
                ? 'Kode barang <b>' . e($data['kode_barang']) . '</b> sudah dipakai barang lain.'
                : 'Gagal menyimpan: ' . e($ex->getMessage());
        } catch (Throwable $ex) {
            $error = e($ex->getMessage());
        }
    }
}

$judul   = $edit ? 'Ubah Barang' : 'Tambah Barang';
$halaman = $edit ? 'barang' : 'form';
require_once __DIR__ . '/header.php';

$prefixNilai = $_POST['prefix_kode'] ?? prefix_kode($data['tahun_pembelian']);
?>

<div class="kepala-halaman">
    <h1><?= e($judul) ?></h1>
    <a class="tombol tombol-netral" href="barang.php">&larr; Kembali</a>
</div>

<?php if ($error): ?>
    <div class="notif notif-gagal"><?= $error ?></div>
<?php endif; ?>

<form method="post" class="kartu">
    <?= csrf_field() ?>

    <?php if (!$edit): ?>
    <fieldset class="grup">
        <legend>Kode Barang</legend>

        <div class="pilihan-mode">
            <label class="radio">
                <input type="radio" name="mode_kode" value="otomatis" <?= $modeKode === 'otomatis' ? 'checked' : '' ?>>
                <span><strong>Otomatis</strong><br><small>Nomor urut dilanjutkan sistem</small></span>
            </label>
            <label class="radio">
                <input type="radio" name="mode_kode" value="manual" <?= $modeKode === 'manual' ? 'checked' : '' ?>>
                <span><strong>Manual</strong><br><small>Ketik sendiri kode lengkapnya</small></span>
            </label>
        </div>

        <div class="kolom" data-mode="otomatis">
            <label for="prefix_kode">Prefix Kode <small>(tulis <code>{TAHUN}</code> untuk menyisipkan tahun pembelian)</small></label>
            <input type="text" id="prefix_kode" name="prefix_kode" value="<?= e($prefixNilai) ?>">
            <small class="petunjuk">
                Nomor urut <?= (int) setting('digit_urut', 3) ?> digit ditambahkan otomatis di belakang prefix,
                dihitung dari kode terakhir dengan prefix yang sama.
            </small>
        </div>
    </fieldset>
    <?php endif; ?>

    <div class="grid-2">
        <div class="kolom" data-mode="manual" <?= $edit ? '' : 'hidden' ?>>
            <label for="kode_barang">Kode Barang <?= $edit ? '' : '<span class="wajib">*</span>' ?></label>
            <input type="text" id="kode_barang" name="kode_barang" value="<?= e($data['kode_barang']) ?>">
        </div>

        <div class="kolom">
            <label for="nama_barang">Nama Barang <span class="wajib">*</span></label>
            <input type="text" id="nama_barang" name="nama_barang" required
                   value="<?= e($data['nama_barang']) ?>" placeholder="contoh: Hikvision 2MP PoE">
        </div>

        <div class="kolom">
            <label for="merek">Merek / Jenis Barang</label>
            <input type="text" id="merek" name="merek" value="<?= e($data['merek']) ?>"
                   placeholder="contoh: CCTV / Kamera Pengawas">
        </div>

        <div class="kolom">
            <label for="tahun_pembelian">Tahun Pembelian</label>
            <input type="number" id="tahun_pembelian" name="tahun_pembelian" min="1900" max="2999"
                   value="<?= e($data['tahun_pembelian']) ?>">
        </div>

        <div class="kolom">
            <label for="asal_usul">Asal Usul</label>
            <select id="asal_usul" name="asal_usul">
                <?php foreach (PILIHAN_ASAL as $opsi): ?>
                    <option value="<?= e($opsi) ?>" <?= $data['asal_usul'] === $opsi ? 'selected' : '' ?>><?= e($opsi) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="kolom">
            <label for="kondisi">Kondisi Barang</label>
            <select id="kondisi" name="kondisi">
                <?php foreach (PILIHAN_KONDISI as $opsi): ?>
                    <option value="<?= e($opsi) ?>" <?= $data['kondisi'] === $opsi ? 'selected' : '' ?>><?= e($opsi) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="kolom">
            <label for="harga">Harga (Rp)</label>
            <input type="text" id="harga" name="harga" inputmode="numeric"
                   value="<?= e($data['harga'] !== '' ? (string) (int) $data['harga'] : '') ?>" placeholder="2750000">
        </div>

        <div class="kolom">
            <label for="tempat">Tempat Barang</label>
            <input type="text" id="tempat" name="tempat" value="<?= e($data['tempat']) ?>"
                   placeholder="contoh: Ruang Server">
        </div>
    </div>

    <div class="grup-tombol mt-1">
        <button type="submit" class="tombol tombol-utama"><?= $edit ? 'Simpan Perubahan' : 'Simpan Barang' ?></button>
        <a class="tombol tombol-netral" href="barang.php">Batal</a>
    </div>
</form>

<?php if (!$edit): ?>
<script>
(function () {
    var radio  = document.querySelectorAll('input[name="mode_kode"]');
    var bagian = document.querySelectorAll('[data-mode]');
    var kode   = document.getElementById('kode_barang');

    function terapkan() {
        var mode = document.querySelector('input[name="mode_kode"]:checked').value;
        bagian.forEach(function (el) { el.hidden = el.dataset.mode !== mode; });
        kode.required = mode === 'manual';
    }
    radio.forEach(function (r) { r.addEventListener('change', terapkan); });
    terapkan();
})();
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/footer.php'; ?>
