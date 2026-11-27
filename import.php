<?php
/**
 * import.php - impor data barang massal dari file Excel (.xlsx) atau CSV.
 */
require_once __DIR__ . '/config.php';
wajib_login();
require_once __DIR__ . '/lib/baca_tabel.php';

// ---------------------------------------------------------------------
// Unduh file contoh
// ---------------------------------------------------------------------
if (isset($_GET['template'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="template-import-barang.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // BOM supaya Excel membaca UTF-8 dengan benar
    fputcsv($out, ['Kode Barang', 'Nama Barang', 'Merek/Jenis', 'Tahun', 'Asal Usul', 'Kondisi', 'Harga', 'Tempat']);
    fputcsv($out, ['', 'Hikvision 2MP PoE', 'CCTV / Kamera Pengawas', '2025', 'Belanja Modal', 'Baik', '2750000', 'Ruang Server']);
    fputcsv($out, ['', 'Laptop ThinkPad E14', 'Lenovo / Laptop', '2025', 'Hibah', 'Rusak Ringan', '12500000', 'Ruang Kepala Dinas']);
    fclose($out);
    exit;
}

// Padanan nama kolom di file -> kolom database
$petaKolom = [
    'kode_barang'     => ['kode', 'kodebarang', 'kode barang', 'no register', 'noregister'],
    'nama_barang'     => ['nama', 'namabarang', 'nama barang', 'uraian', 'uraian barang'],
    'merek'           => ['merek', 'merk', 'jenis', 'merekjenis', 'merek jenis', 'merk/jenis', 'merek/jenis', 'jenis barang'],
    'tahun_pembelian' => ['tahun', 'tahunpembelian', 'tahun pembelian', 'tahun perolehan'],
    'asal_usul'       => ['asal', 'asalusul', 'asal usul', 'asal-usul', 'sumber', 'sumber dana'],
    'kondisi'         => ['kondisi', 'kondisibarang', 'kondisi barang', 'keadaan'],
    'harga'           => ['harga', 'nilai', 'nilaiperolehan', 'nilai perolehan', 'harga satuan'],
    'tempat'          => ['tempat', 'lokasi', 'tempatbarang', 'tempat barang', 'ruangan', 'ruang'],
];

/** Samakan bentuk teks judul kolom supaya mudah dicocokkan. */
function normalkan($teks)
{
    $teks = strtolower(trim((string) $teks));
    $teks = str_replace(['_', '-', '.', '  '], [' ', ' ', ' ', ' '], $teks);
    return trim(preg_replace('/\s+/', ' ', $teks));
}

/** Cocokkan nilai ke salah satu pilihan dropdown, kembalikan null bila tidak cocok. */
function cocokkan_pilihan($nilai, array $pilihan)
{
    $nilai = normalkan($nilai);
    if ($nilai === '') {
        return null;
    }
    foreach ($pilihan as $opsi) {
        if (normalkan($opsi) === $nilai) {
            return $opsi;
        }
    }
    return null;
}

$hasil = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $duplikat = ($_POST['duplikat'] ?? 'lewati') === 'timpa' ? 'timpa' : 'lewati';

    try {
        $berkas = $_FILES['berkas'] ?? null;
        if (!$berkas || $berkas['error'] !== UPLOAD_ERR_OK) {
            $pesanUpload = [
                UPLOAD_ERR_INI_SIZE   => 'Ukuran file melebihi batas upload server.',
                UPLOAD_ERR_FORM_SIZE  => 'Ukuran file terlalu besar.',
                UPLOAD_ERR_PARTIAL    => 'File hanya terunggah sebagian, coba ulangi.',
                UPLOAD_ERR_NO_FILE    => 'Belum ada file yang dipilih.',
                UPLOAD_ERR_NO_TMP_DIR => 'Folder sementara server tidak tersedia.',
                UPLOAD_ERR_CANT_WRITE => 'Server gagal menyimpan file.',
            ];
            throw new RuntimeException($pesanUpload[$berkas['error'] ?? UPLOAD_ERR_NO_FILE] ?? 'Gagal mengunggah file.');
        }

        $ext = strtolower(pathinfo($berkas['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'csv', 'txt', 'xls'], true)) {
            throw new RuntimeException('Format file harus .xlsx atau .csv.');
        }

        // Simpan sementara di folder uploads supaya proses baca stabil
        if (!is_dir(UPLOAD_DIR)) {
            mkdir(UPLOAD_DIR, 0775, true);
        }
        $tujuan = UPLOAD_DIR . DIRECTORY_SEPARATOR . 'import-' . date('Ymd-His') . '.' . $ext;
        if (!move_uploaded_file($berkas['tmp_name'], $tujuan)) {
            throw new RuntimeException('Gagal memindahkan file yang diunggah.');
        }

        try {
            $baris = baca_tabel($tujuan, $ext);
        } finally {
            @unlink($tujuan);
        }

        if (count($baris) < 2) {
            throw new RuntimeException('File tidak berisi data (minimal 1 baris judul kolom + 1 baris data).');
        }

        // -------- petakan judul kolom --------
        $judulKolom = array_shift($baris);
        $indeks     = [];
        foreach ($judulKolom as $i => $judul) {
            $bersih = normalkan($judul);
            foreach ($petaKolom as $kolom => $padanan) {
                if (!isset($indeks[$kolom]) && in_array($bersih, $padanan, true)) {
                    $indeks[$kolom] = $i;
                    break;
                }
            }
        }
        if (!isset($indeks['nama_barang'])) {
            throw new RuntimeException(
                'Kolom <b>Nama Barang</b> tidak ditemukan pada baris pertama file. '
                . 'Pastikan baris pertama berisi judul kolom - unduh file contoh di bawah sebagai acuan.'
            );
        }

        // -------- proses tiap baris --------
        $stmtCek   = db()->prepare('SELECT id FROM barang WHERE kode_barang = ? LIMIT 1');
        $stmtTimpa = db()->prepare(
            'UPDATE barang SET nama_barang = ?, merek = ?, tahun_pembelian = ?, asal_usul = ?,
                    kondisi = ?, harga = ?, tempat = ? WHERE id = ?'
        );

        $hasil = ['masuk' => 0, 'diperbarui' => 0, 'dilewati' => 0, 'gagal' => []];

        db()->beginTransaction();
        foreach ($baris as $nomor => $isi) {
            $barisKe = $nomor + 2; // +1 judul, +1 karena mulai dari 1
            $ambil   = function ($kolom) use ($isi, $indeks) {
                return isset($indeks[$kolom]) ? trim((string) ($isi[$indeks[$kolom]] ?? '')) : '';
            };

            $nama = $ambil('nama_barang');
            if ($nama === '') {
                $hasil['dilewati']++;
                continue; // baris kosong
            }

            $kode  = $ambil('kode_barang');
            $tahun = preg_replace('/\D/', '', $ambil('tahun_pembelian'));
            $harga = (float) str_replace([',', '.', ' ', 'Rp', 'rp'], '', $ambil('harga'));

            $data = [
                'kode_barang'     => $kode,
                'nama_barang'     => mb_substr($nama, 0, 150),
                'merek'           => mb_substr($ambil('merek'), 0, 150),
                'tahun_pembelian' => strlen($tahun) === 4 ? $tahun : '',
                'asal_usul'       => cocokkan_pilihan($ambil('asal_usul'), PILIHAN_ASAL) ?? 'Belanja Modal',
                'kondisi'         => cocokkan_pilihan($ambil('kondisi'), PILIHAN_KONDISI) ?? 'Baik',
                'harga'           => $harga,
                'tempat'          => mb_substr($ambil('tempat'), 0, 150),
            ];

            try {
                if ($kode !== '') {
                    $stmtCek->execute([$kode]);
                    $adaId = $stmtCek->fetchColumn();

                    if ($adaId) {
                        if ($duplikat === 'timpa') {
                            $stmtTimpa->execute([
                                $data['nama_barang'],
                                $data['merek'] !== '' ? $data['merek'] : null,
                                $data['tahun_pembelian'] !== '' ? (int) $data['tahun_pembelian'] : null,
                                $data['asal_usul'],
                                $data['kondisi'],
                                $data['harga'],
                                $data['tempat'] !== '' ? $data['tempat'] : null,
                                $adaId,
                            ]);
                            $hasil['diperbarui']++;
                        } else {
                            $hasil['dilewati']++;
                        }
                        continue;
                    }
                }

                simpan_barang_baru($data, prefix_kode($data['tahun_pembelian']));
                $hasil['masuk']++;
            } catch (Throwable $ex) {
                $hasil['gagal'][] = ['baris' => $barisKe, 'nama' => $nama, 'alasan' => $ex->getMessage()];
            }
        }
        db()->commit();
    } catch (Throwable $ex) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        $error = $ex->getMessage();
        $hasil = null;
    }
}

$judul   = 'Import Excel/CSV';
$halaman = 'import';
require_once __DIR__ . '/header.php';
?>

<div class="kepala-halaman">
    <h1>Import Data Barang</h1>
    <a class="tombol tombol-netral" href="import.php?template=1">Unduh File Contoh (.csv)</a>
</div>

<?php if ($error): ?>
    <div class="notif notif-gagal"><?= $error ?></div>
<?php endif; ?>

<?php if ($hasil): ?>
    <div class="notif notif-sukses">
        Import selesai -
        <b><?= $hasil['masuk'] ?></b> barang baru,
        <b><?= $hasil['diperbarui'] ?></b> diperbarui,
        <b><?= $hasil['dilewati'] ?></b> dilewati,
        <b><?= count($hasil['gagal']) ?></b> gagal.
        <a href="barang.php">Lihat data barang &rarr;</a>
    </div>

    <?php if ($hasil['gagal']): ?>
        <div class="kartu">
            <h2>Baris yang Gagal</h2>
            <div class="gulir-x">
            <table class="tabel">
                <thead><tr><th>Baris</th><th>Nama Barang</th><th>Alasan</th></tr></thead>
                <tbody>
                <?php foreach ($hasil['gagal'] as $g): ?>
                    <tr>
                        <td><?= (int) $g['baris'] ?></td>
                        <td><?= e($g['nama']) ?></td>
                        <td class="teks-kecil"><?= e($g['alasan']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="kartu">
    <?= csrf_field() ?>

    <div class="kolom">
        <label for="berkas">Pilih file Excel (.xlsx) atau CSV</label>
        <input type="file" id="berkas" name="berkas" accept=".xlsx,.csv,.txt" required>
        <small class="petunjuk">Baris pertama file harus berisi judul kolom.</small>
    </div>

    <div class="kolom">
        <label>Kalau kode barang sudah ada di database</label>
        <div class="pilihan-mode">
            <label class="radio">
                <input type="radio" name="duplikat" value="lewati" checked>
                <span><strong>Lewati</strong><br><small>Data lama dibiarkan apa adanya</small></span>
            </label>
            <label class="radio">
                <input type="radio" name="duplikat" value="timpa">
                <span><strong>Timpa</strong><br><small>Data lama diperbarui isi file</small></span>
            </label>
        </div>
    </div>

    <button type="submit" class="tombol tombol-utama">Proses Import</button>
</form>

<div class="kartu">
    <h2>Format Kolom yang Dikenali</h2>
    <p class="teks-kecil">Urutan kolom bebas - sistem mencocokkan lewat judul kolom di baris pertama.</p>
    <div class="gulir-x">
    <table class="tabel">
        <thead><tr><th>Kolom</th><th>Judul yang diterima</th><th>Keterangan</th></tr></thead>
        <tbody>
            <tr><td><b>Nama Barang</b></td><td>Nama, Nama Barang, Uraian</td><td>Wajib ada</td></tr>
            <tr><td>Kode Barang</td><td>Kode, Kode Barang, No Register</td><td>Kosongkan &rarr; digenerate otomatis</td></tr>
            <tr><td>Merek / Jenis</td><td>Merek, Merk, Jenis, Merek/Jenis</td><td>-</td></tr>
            <tr><td>Tahun</td><td>Tahun, Tahun Pembelian, Tahun Perolehan</td><td>4 digit angka</td></tr>
            <tr><td>Asal Usul</td><td>Asal, Asal Usul, Sumber Dana</td><td>Belanja Modal / Hibah / Pembelian</td></tr>
            <tr><td>Kondisi</td><td>Kondisi, Kondisi Barang, Keadaan</td><td>Baik / Rusak Ringan / Rusak Berat</td></tr>
            <tr><td>Harga</td><td>Harga, Nilai, Nilai Perolehan</td><td>Angka, titik/koma diabaikan</td></tr>
            <tr><td>Tempat</td><td>Tempat, Lokasi, Ruangan</td><td>-</td></tr>
        </tbody>
    </table>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
