<?php
/**
 * pengaturan.php - kop instansi, logo, format kode barang, ukuran label, dan ganti password.
 */
require_once __DIR__ . '/config.php';
wajib_login();
require_once __DIR__ . '/lib/qr.php';

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $aksi = $_POST['aksi'] ?? 'umum';

    try {
        // ------------------------------------------------------------------
        if ($aksi === 'password') {
            $lama    = (string) ($_POST['password_lama'] ?? '');
            $baru    = (string) ($_POST['password_baru'] ?? '');
            $ulangi  = (string) ($_POST['password_ulangi'] ?? '');

            $stmt = db()->prepare('SELECT password FROM users WHERE id = ?');
            $stmt->execute([$_SESSION['user_id']]);
            $hash = $stmt->fetchColumn();

            if (!password_verify($lama, $hash)) {
                throw new RuntimeException('Password lama tidak cocok.');
            }
            if (mb_strlen($baru) < 6) {
                throw new RuntimeException('Password baru minimal 6 karakter.');
            }
            if ($baru !== $ulangi) {
                throw new RuntimeException('Konfirmasi password baru tidak sama.');
            }

            db()->prepare('UPDATE users SET password = ? WHERE id = ?')
                ->execute([password_hash($baru, PASSWORD_DEFAULT), $_SESSION['user_id']]);

            flash('Password berhasil diganti.');
            redirect(base_url('pengaturan.php'));
        }

        // ------------------------------------------------------------------
        $simpan = [
            'nama_instansi'  => trim((string) ($_POST['nama_instansi'] ?? '')),
            'nama_pemda'     => trim((string) ($_POST['nama_pemda'] ?? '')),
            'base_url'       => rtrim(trim((string) ($_POST['base_url'] ?? '')), '/'),
            'prefix_kode'    => trim((string) ($_POST['prefix_kode'] ?? '')),
            'digit_urut'     => max(1, min(8, (int) ($_POST['digit_urut'] ?? 3))),
            'label_lebar'    => max(40, min(200, (float) ($_POST['label_lebar'] ?? 90))),
            'label_tinggi'   => max(20, min(280, (float) ($_POST['label_tinggi'] ?? 35))),
            'label_margin_x' => max(0, min(50, (float) ($_POST['label_margin_x'] ?? 10))),
            'label_margin_y' => max(0, min(50, (float) ($_POST['label_margin_y'] ?? 10))),
            'label_jarak_x'  => max(0, min(30, (float) ($_POST['label_jarak_x'] ?? 4))),
            'label_jarak_y'  => max(0, min(30, (float) ($_POST['label_jarak_y'] ?? 4))),

            'qr_arah'            => in_array($_POST['qr_arah'] ?? '', ['detail', 'sheet'], true)
                                        ? $_POST['qr_arah'] : 'detail',
            'gsheet_webhook_url' => trim((string) ($_POST['gsheet_webhook_url'] ?? '')),
            'gsheet_secret'      => trim((string) ($_POST['gsheet_secret'] ?? '')),
            'gsheet_id'          => trim((string) ($_POST['gsheet_id'] ?? '')),
            'gsheet_gid'         => trim((string) ($_POST['gsheet_gid'] ?? '0')),
        ];

        if ($simpan['base_url'] !== '' && !preg_match('~^https?://~i', $simpan['base_url'])) {
            throw new RuntimeException('Alamat aplikasi harus diawali http:// atau https://');
        }

        // ---------------------------- logo ----------------------------
        if (!empty($_FILES['logo']['name']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $info = @getimagesize($_FILES['logo']['tmp_name']);
            $tipe = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg', IMAGETYPE_GIF => 'gif'];

            if (!$info || !isset($tipe[$info[2]])) {
                throw new RuntimeException('Logo harus berupa gambar PNG, JPG, atau GIF.');
            }
            if ($_FILES['logo']['size'] > 3 * 1024 * 1024) {
                throw new RuntimeException('Ukuran file logo maksimal 3 MB.');
            }

            if (!is_dir(UPLOAD_DIR)) {
                mkdir(UPLOAD_DIR, 0775, true);
            }
            $namaFile = 'logo-' . time() . '.' . $tipe[$info[2]];
            if (!move_uploaded_file($_FILES['logo']['tmp_name'], UPLOAD_DIR . DIRECTORY_SEPARATOR . $namaFile)) {
                throw new RuntimeException('Gagal menyimpan file logo.');
            }

            // Bersihkan logo lama hasil unggahan sebelumnya
            $lama = UPLOAD_DIR . DIRECTORY_SEPARATOR . basename((string) setting('logo', ''));
            if (is_file($lama) && strpos(basename($lama), 'logo-') === 0) {
                @unlink($lama);
            }
            $simpan['logo'] = $namaFile;
        }

        setting_save($simpan);

        // QR memakai alamat baru -> buang cache QR lama
        foreach (glob(folder_cache_qr() . DIRECTORY_SEPARATOR . '*.png') ?: [] as $f) {
            @unlink($f);
        }

        flash('Pengaturan berhasil disimpan.');
        redirect(base_url('pengaturan.php'));
    } catch (Throwable $ex) {
        $error = $ex->getMessage();
    }
}

$judul   = 'Pengaturan';
$halaman = 'pengaturan';
require_once __DIR__ . '/header.php';

// Perkiraan jumlah label per halaman A4
$lw = (float) setting('label_lebar', 90);
$lh = (float) setting('label_tinggi', 35);
$mx = (float) setting('label_margin_x', 10);
$my = (float) setting('label_margin_y', 10);
$jx = (float) setting('label_jarak_x', 4);
$jy = (float) setting('label_jarak_y', 4);
$kolomA4 = max(0, (int) floor((210 - 2 * $mx + $jx) / ($lw + $jx)));
$barisA4 = max(0, (int) floor((297 - 2 * $my + $jy) / ($lh + $jy)));
?>

<div class="kepala-halaman">
    <h1>Pengaturan</h1>
</div>

<?php if ($error): ?>
    <div class="notif notif-gagal"><?= e($error) ?></div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="kartu">
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="umum">

    <h2>Identitas Instansi</h2>
    <div class="grid-2">
        <div class="kolom">
            <label for="nama_pemda">Nama Pemerintah Daerah</label>
            <input type="text" id="nama_pemda" name="nama_pemda" value="<?= e(setting('nama_pemda')) ?>">
            <small class="petunjuk">Tampil di halaman web, tidak dicetak di label.</small>
        </div>
        <div class="kolom">
            <label for="nama_instansi">Nama Instansi / Dinas</label>
            <input type="text" id="nama_instansi" name="nama_instansi" value="<?= e(setting('nama_instansi')) ?>">
            <small class="petunjuk">Ini yang dicetak sebagai kop di setiap label.</small>
        </div>
    </div>

    <div class="kolom">
        <label for="logo">Logo Instansi</label>
        <div class="baris-logo">
            <?php if ($src = logo_url()): ?>
                <img class="pratinjau-logo" src="<?= e($src) ?>" alt="Logo saat ini">
            <?php else: ?>
                <div class="pratinjau-logo kosong">Belum ada logo</div>
            <?php endif; ?>
            <div>
                <input type="file" id="logo" name="logo" accept="image/png,image/jpeg,image/gif">
                <small class="petunjuk">
                    PNG/JPG maksimal 3 MB. Disarankan gambar persegi beresolusi tinggi (minimal 500&times;500 px)
                    agar tajam saat dicetak. Kosongkan kalau tidak ingin mengganti.
                </small>
            </div>
        </div>
    </div>

    <hr>

    <h2>Kode Barang</h2>
    <div class="grid-2">
        <div class="kolom">
            <label for="prefix_kode">Prefix Kode Bawaan</label>
            <input type="text" id="prefix_kode" name="prefix_kode" value="<?= e(setting('prefix_kode')) ?>">
            <small class="petunjuk">
                Tulis <code>{TAHUN}</code> di posisi tahun perolehan. Contoh hasil:
                <code><?= e(prefix_kode(date('Y'))) ?><?= str_repeat('0', max(0, (int) setting('digit_urut', 3) - 1)) ?>1</code>
            </small>
        </div>
        <div class="kolom">
            <label for="digit_urut">Jumlah Digit Nomor Urut</label>
            <input type="number" id="digit_urut" name="digit_urut" min="1" max="8"
                   value="<?= e(setting('digit_urut', 3)) ?>">
            <small class="petunjuk">3 digit &rarr; 001, 002, 003 &hellip;</small>
        </div>
    </div>

    <hr>

    <h2>QR Code</h2>
    <div class="kolom">
        <label for="base_url">Alamat Aplikasi untuk QR Code</label>
        <input type="url" id="base_url" name="base_url" value="<?= e(setting('base_url')) ?>"
               placeholder="<?= e(base_url()) ?>">
        <small class="petunjuk">
            <b>Penting:</b> alamat ini dicetak permanen di dalam QR pada stiker.
            Kosongkan selama masih uji coba (otomatis mengikuti alamat yang sedang dibuka:
            <code><?= e(base_url()) ?></code>).
            Sebelum cetak massal, isi dengan alamat tetap - misal
            <code>http://192.168.1.10/web-label</code> untuk jaringan kantor.
            Mengubah nilai ini akan membuat ulang semua QR Code.
        </small>
    </div>

    <hr>

    <h2>Google Sheets</h2>
    <div class="kolom">
        <label for="qr_arah">QR Code Diarahkan Ke</label>
        <select id="qr_arah" name="qr_arah">
            <option value="detail" <?= setting('qr_arah', 'detail') === 'detail' ? 'selected' : '' ?>>
                Halaman Detail Barang (bawaan)
            </option>
            <option value="sheet" <?= setting('qr_arah') === 'sheet' ? 'selected' : '' ?>>
                Google Sheets (baris data barang)
            </option>
        </select>
        <small class="petunjuk">
            Pilih "Google Sheets" hanya setelah 3 kolom di bawah ini diisi dan sudah dicoba berhasil.
            Barang yang belum pernah tersinkron akan otomatis fallback ke halaman detail.
        </small>
    </div>
    <div class="grid-2">
        <div class="kolom">
            <label for="gsheet_webhook_url">URL Apps Script (Web App)</label>
            <input type="url" id="gsheet_webhook_url" name="gsheet_webhook_url"
                   value="<?= e(setting('gsheet_webhook_url')) ?>"
                   placeholder="https://script.google.com/macros/s/xxxxx/exec">
            <small class="petunjuk">Didapat setelah deploy Apps Script sebagai Web App. Lihat panduan APPS_SCRIPT.md.</small>
        </div>
        <div class="kolom">
            <label for="gsheet_secret">Kode Rahasia (Secret)</label>
            <input type="text" id="gsheet_secret" name="gsheet_secret" value="<?= e(setting('gsheet_secret')) ?>"
                   placeholder="bebas, harus sama persis dengan yang ditulis di Apps Script">
        </div>
        <div class="kolom">
            <label for="gsheet_id">ID Spreadsheet</label>
            <input type="text" id="gsheet_id" name="gsheet_id" value="<?= e(setting('gsheet_id')) ?>"
                   placeholder="1AbCDeFGhijKLmNoPQRstuVWxyz...">
            <small class="petunjuk">Bagian panjang di URL spreadsheet: docs.google.com/spreadsheets/d/<b>ID_INI</b>/edit</small>
        </div>
        <div class="kolom">
            <label for="gsheet_gid">GID Sheet/Tab</label>
            <input type="text" id="gsheet_gid" name="gsheet_gid" value="<?= e(setting('gsheet_gid', '0')) ?>"
                   placeholder="0">
            <small class="petunjuk">Angka setelah <code>gid=</code> di URL saat tab sheet dibuka. Tab pertama biasanya 0.</small>
        </div>
    </div>

    <hr>

    <h2>Ukuran Label</h2>
    <div class="grid-3">
        <div class="kolom">
            <label for="label_lebar">Lebar Label (mm)</label>
            <input type="number" id="label_lebar" name="label_lebar" step="0.5" min="40" max="200"
                   value="<?= e(setting('label_lebar', 90)) ?>">
        </div>
        <div class="kolom">
            <label for="label_tinggi">Tinggi Label (mm)</label>
            <input type="number" id="label_tinggi" name="label_tinggi" step="0.5" min="20" max="280"
                   value="<?= e(setting('label_tinggi', 35)) ?>">
        </div>
        <div class="kolom">
            <label>Muat di A4</label>
            <div class="nilai-info"><?= $kolomA4 ?> kolom &times; <?= $barisA4 ?> baris = <b><?= $kolomA4 * $barisA4 ?> label</b> per halaman</div>
        </div>
        <div class="kolom">
            <label for="label_margin_x">Margin Kiri/Kanan (mm)</label>
            <input type="number" id="label_margin_x" name="label_margin_x" step="0.5" min="0" max="50"
                   value="<?= e(setting('label_margin_x', 10)) ?>">
        </div>
        <div class="kolom">
            <label for="label_margin_y">Margin Atas (mm)</label>
            <input type="number" id="label_margin_y" name="label_margin_y" step="0.5" min="0" max="50"
                   value="<?= e(setting('label_margin_y', 10)) ?>">
        </div>
        <div class="kolom">
            <label for="label_jarak_x">Jarak Antar Label (mm)</label>
            <div class="grid-2 rapat">
                <input type="number" id="label_jarak_x" name="label_jarak_x" step="0.5" min="0" max="30"
                       value="<?= e(setting('label_jarak_x', 4)) ?>" title="Jarak mendatar">
                <input type="number" name="label_jarak_y" step="0.5" min="0" max="30"
                       value="<?= e(setting('label_jarak_y', 4)) ?>" title="Jarak menurun">
            </div>
            <small class="petunjuk">Mendatar &amp; menurun.</small>
        </div>
    </div>

    <button type="submit" class="tombol tombol-utama">Simpan Pengaturan</button>
</form>

<form method="post" class="kartu kartu-sempit">
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="password">

    <h2>Ganti Password</h2>
    <div class="kolom">
        <label for="password_lama">Password Sekarang</label>
        <input type="password" id="password_lama" name="password_lama" required autocomplete="current-password">
    </div>
    <div class="kolom">
        <label for="password_baru">Password Baru</label>
        <input type="password" id="password_baru" name="password_baru" required minlength="6" autocomplete="new-password">
    </div>
    <div class="kolom">
        <label for="password_ulangi">Ulangi Password Baru</label>
        <input type="password" id="password_ulangi" name="password_ulangi" required minlength="6" autocomplete="new-password">
    </div>
    <button type="submit" class="tombol tombol-utama">Ganti Password</button>
</form>

<?php require_once __DIR__ . '/footer.php'; ?>