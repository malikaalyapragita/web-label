<?php
/**
 * cetak.php - membuat file PDF berisi label barang, disusun grid di kertas A4.
 * Dipanggil dari form di barang.php (POST).
 */
require_once __DIR__ . '/config.php';
wajib_login();
csrf_cek();

require_once __DIR__ . '/lib/fpdf/fpdf.php';
require_once __DIR__ . '/lib/qr.php';

// ---------------------------------------------------------------------
// Ambil daftar barang yang akan dicetak
// ---------------------------------------------------------------------
$mode = $_POST['mode'] ?? 'pilihan';

if ($mode === 'semua') {
    parse_str((string) ($_POST['filter'] ?? ''), $f);
    $where  = [];
    $params = [];

    if (trim($f['q'] ?? '') !== '') {
        $where[] = '(nama_barang LIKE ? OR kode_barang LIKE ? OR tempat LIKE ? OR merek LIKE ?)';
        $cari    = '%' . trim($f['q']) . '%';
        $params  = array_merge($params, [$cari, $cari, $cari, $cari]);
    }
    if (in_array($f['kondisi'] ?? '', PILIHAN_KONDISI, true)) {
        $where[]  = 'kondisi = ?';
        $params[] = $f['kondisi'];
    }
    if (ctype_digit((string) ($f['tahun'] ?? ''))) {
        $where[]  = 'tahun_pembelian = ?';
        $params[] = (int) $f['tahun'];
    }

    $sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    $stmt     = db()->prepare("SELECT * FROM barang $sqlWhere ORDER BY tahun_pembelian DESC, kode_barang ASC");
    $stmt->execute($params);
    $daftar = $stmt->fetchAll();
} else {
    $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['id'] ?? [])))));
    if (!$ids) {
        flash('Belum ada barang yang dipilih untuk dicetak.', 'gagal');
        redirect(base_url('barang.php'));
    }
    $tandaTanya = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare("SELECT * FROM barang WHERE id IN ($tandaTanya) ORDER BY tahun_pembelian DESC, kode_barang ASC");
    $stmt->execute($ids);
    $daftar = $stmt->fetchAll();
}

if (!$daftar) {
    flash('Tidak ada data barang yang cocok untuk dicetak.', 'gagal');
    redirect(base_url('barang.php'));
}

// ---------------------------------------------------------------------
// Ukuran label (dari Pengaturan) & perhitungan grid A4
// ---------------------------------------------------------------------
$LEBAR   = max(40, (float) setting('label_lebar', 90));
$TINGGI  = max(20, (float) setting('label_tinggi', 35));
$MARGIN_X = max(0, (float) setting('label_margin_x', 10));
$MARGIN_Y = max(0, (float) setting('label_margin_y', 10));
$JARAK_X  = max(0, (float) setting('label_jarak_x', 4));
$JARAK_Y  = max(0, (float) setting('label_jarak_y', 4));

const A4_LEBAR  = 210.0;
const A4_TINGGI = 297.0;

$kolom = (int) floor((A4_LEBAR  - 2 * $MARGIN_X + $JARAK_X) / ($LEBAR  + $JARAK_X));
$baris = (int) floor((A4_TINGGI - 2 * $MARGIN_Y + $JARAK_Y) / ($TINGGI + $JARAK_Y));

if ($kolom < 1 || $baris < 1) {
    flash('Ukuran label terlalu besar untuk kertas A4. Perkecil ukuran atau margin di halaman Pengaturan.', 'gagal');
    redirect(base_url('pengaturan.php'));
}

// Ratakan grid ke tengah kertas
$lebarGrid = $kolom * $LEBAR + ($kolom - 1) * $JARAK_X;
$mulaiX    = max($MARGIN_X, (A4_LEBAR - $lebarGrid) / 2);

// ---------------------------------------------------------------------
// Helper penulisan teks
// ---------------------------------------------------------------------

/** Ubah teks UTF-8 ke encoding yang dipahami font bawaan FPDF. */
function pdf_teks($teks)
{
    $hasil = @iconv('UTF-8', 'windows-1252//TRANSLIT', (string) $teks);
    return $hasil === false ? (string) $teks : $hasil;
}

/**
 * Pecah teks jadi beberapa baris agar muat pada lebar tertentu.
 * Selama $bolehPotong = false, kata tidak pernah dipotong di tengah -
 * dipakai supaya kode barang patah di tanda "-", bukan di tengah angka.
 * Mengembalikan null bila ada kata yang tidak muat dan pemotongan tidak diizinkan.
 */
function bungkus_teks(FPDF $pdf, $teks, $lebar, $bolehPotong = true)
{
    $kata  = preg_split('/\s+/', trim($teks));
    $baris = [];
    $aktif = '';

    foreach ($kata as $k) {
        if (!$bolehPotong && $pdf->GetStringWidth($k) > $lebar) {
            return null;
        }

        // Kata tunggal yang lebih panjang dari kolom: potong per karakter
        while ($pdf->GetStringWidth($k) > $lebar && strlen($k) > 1) {
            $potong = '';
            for ($i = 0; $i < strlen($k); $i++) {
                if ($pdf->GetStringWidth($potong . $k[$i]) > $lebar) {
                    break;
                }
                $potong .= $k[$i];
            }
            if ($potong === '') {
                $potong = $k[0];
            }
            if ($aktif !== '') {
                $baris[] = $aktif;
                $aktif   = '';
            }
            $baris[] = $potong;
            $k       = substr($k, strlen($potong));
        }

        $gabung = $aktif === '' ? $k : $aktif . ' ' . $k;
        if ($pdf->GetStringWidth($gabung) <= $lebar || $aktif === '') {
            $aktif = $gabung;
        } else {
            $baris[] = $aktif;
            $aktif   = $k;
        }
    }
    if ($aktif !== '') {
        $baris[] = $aktif;
    }
    return $baris ?: [''];
}

/**
 * Tulis teks di dalam kotak: ukuran font mengecil otomatis sampai muat,
 * dan boleh turun ke baris berikutnya (maksimal $maksBaris).
 */
function tulis_kotak(FPDF $pdf, $x, $y, $w, $h, $teks, $gaya = '', $maks = 8.0, $min = 3.2, $maksBaris = 1, $rata = 'C')
{
    $teks = trim(pdf_teks($teks));
    if ($teks === '') {
        return;
    }

    // Percobaan 1: kecilkan font sampai muat tanpa memotong kata di tengah.
    // Percobaan 2 (kalau tetap tidak muat): baru boleh dipotong per karakter.
    $terpilih = null;
    foreach ([false, true] as $bolehPotong) {
        for ($size = $maks; $size >= $min; $size -= 0.25) {
            $pdf->SetFont('Arial', $gaya, $size);
            $baris = bungkus_teks($pdf, $teks, $w, $bolehPotong);
            if ($baris === null) {
                continue;
            }
            $tinggi = count($baris) * $size * 0.3528 * 1.18;
            if (count($baris) <= $maksBaris && $tinggi <= $h) {
                $terpilih = [$size, $baris];
                break 2;
            }
        }
    }

    if ($terpilih === null) {
        // Tetap tampilkan walau harus dipangkas
        $pdf->SetFont('Arial', $gaya, $min);
        $baris    = array_slice(bungkus_teks($pdf, $teks, $w), 0, $maksBaris);
        $terpilih = [$min, $baris];
    }

    list($size, $baris) = $terpilih;
    $pdf->SetFont('Arial', $gaya, $size);

    $tinggiBaris = $size * 0.3528 * 1.18;
    $mulaiY      = $y + ($h - count($baris) * $tinggiBaris) / 2;

    foreach ($baris as $i => $isi) {
        $pdf->SetXY($x, $mulaiY + $i * $tinggiBaris);
        $pdf->Cell($w, $tinggiBaris, $isi, 0, 0, $rata);
    }
}

/** Tempel gambar di tengah kotak tanpa merusak proporsi. */
function gambar_pas(FPDF $pdf, $file, $x, $y, $w, $h)
{
    $ukuran = @getimagesize($file);
    if (!$ukuran || $ukuran[0] < 1 || $ukuran[1] < 1) {
        return;
    }
    $rasio = $ukuran[0] / $ukuran[1];

    $lebar  = $w;
    $tinggi = $w / $rasio;
    if ($tinggi > $h) {
        $tinggi = $h;
        $lebar  = $h * $rasio;
    }

    $pdf->Image($file, $x + ($w - $lebar) / 2, $y + ($h - $tinggi) / 2, $lebar, $tinggi);
}

// ---------------------------------------------------------------------
// Gambar satu label
// ---------------------------------------------------------------------
function gambar_label(FPDF $pdf, array $b, $x, $y, $w, $h, $logo, $instansi)
{
    $pad     = $h * 0.04;
    $lebarQr = min($h - 2 * $pad, $w * 0.26);
    $lebarLogo = $logo ? min($h * 0.62, $w * 0.20) : 0;

    $xLogo   = $x;
    $xTengah = $x + $lebarLogo;
    $lebarTengah = $w - $lebarLogo - $lebarQr;
    $xQr     = $x + $w - $lebarQr;

    // Bingkai luar + sekat kolom
    $pdf->SetDrawColor(30, 30, 30);
    $pdf->SetLineWidth(0.25);
    $pdf->Rect($x, $y, $w, $h);

    $pdf->SetLineWidth(0.15);
    if ($lebarLogo > 0) {
        $pdf->Line($xTengah, $y, $xTengah, $y + $h);
        gambar_pas($pdf, $logo, $xLogo + $pad, $y + $pad, $lebarLogo - 2 * $pad, $h - 2 * $pad);
    }
    $pdf->Line($xQr, $y, $xQr, $y + $h);

    // Pembagian baris pada kolom tengah
    $hKop   = $h * 0.26;
    $hMerek = $h * 0.20;
    $hNama  = $h * 0.28;
    $hBawah = $h - $hKop - $hMerek - $hNama;

    $yKop   = $y;
    $yMerek = $yKop + $hKop;
    $yNama  = $yMerek + $hMerek;
    $yBawah = $yNama + $hNama;

    $pdf->Line($xTengah, $yMerek, $xQr, $yMerek);
    $pdf->Line($xTengah, $yBawah, $xQr, $yBawah);

    // Sekat "Tahun" | "Kode Barang" pada baris bawah
    $lebarTahun = $lebarTengah * 0.24;
    $pdf->Line($xTengah + $lebarTahun, $yBawah, $xTengah + $lebarTahun, $y + $h);

    // ------------------------------- isi -------------------------------
    $pdf->SetTextColor(0, 0, 0);
    $isiX = $xTengah + $pad;
    $isiW = $lebarTengah - 2 * $pad;

    // Kop instansi
    tulis_kotak($pdf, $isiX, $yKop, $isiW, $hKop, $instansi, 'B', $h * 0.20, 3.2, 2);

    // Merek / jenis barang
    tulis_kotak($pdf, $isiX, $yMerek, $isiW, $hMerek, $b['merek'] ?: '-', '', $h * 0.17, 3.0, 1);

    // Nama barang
    tulis_kotak($pdf, $isiX, $yNama, $isiW, $hNama, $b['nama_barang'], 'B', $h * 0.24, 3.4, 2);

    // Tahun
    tulis_kotak($pdf, $xTengah, $yBawah, $lebarTahun, $hBawah, (string) ($b['tahun_pembelian'] ?: '-'), 'B', $h * 0.20, 3.0, 1);

    // Kode barang (boleh pecah 2 baris, biasanya di tanda "-")
    tulis_kotak(
        $pdf,
        $xTengah + $lebarTahun + $pad,
        $yBawah,
        $lebarTengah - $lebarTahun - 2 * $pad,
        $hBawah,
        $b['kode_barang'],
        'B',
        $h * 0.16,
        2.6,
        2
    );

    // QR Code
    try {
        $fileQr = buat_qr_file(qr_url($b['kode_barang']), 8);
        gambar_pas($pdf, $fileQr, $xQr + $pad, $y + $pad, $lebarQr - 2 * $pad, $h - 2 * $pad);
    } catch (Throwable $e) {
        tulis_kotak($pdf, $xQr, $y, $lebarQr, $h, 'QR gagal', '', 4, 3, 2);
    }
}

// ---------------------------------------------------------------------
// Susun PDF
// ---------------------------------------------------------------------
$logo     = logo_path();
$instansi = (string) setting('nama_instansi', '');

$pdf = new FPDF('P', 'mm', 'A4');
$pdf->SetTitle('Label Barang');
$pdf->SetAuthor($instansi);
$pdf->SetCreator('Aplikasi Label Barang');
$pdf->SetAutoPageBreak(false);
$pdf->SetMargins(0, 0, 0);

$perHalaman = $kolom * $baris;

foreach ($daftar as $i => $b) {
    $posisi = $i % $perHalaman;
    if ($posisi === 0) {
        $pdf->AddPage();
    }

    $kol = $posisi % $kolom;
    $bar = intdiv($posisi, $kolom);

    $x = $mulaiX  + $kol * ($LEBAR  + $JARAK_X);
    $y = $MARGIN_Y + $bar * ($TINGGI + $JARAK_Y);

    gambar_label($pdf, $b, $x, $y, $LEBAR, $TINGGI, $logo, $instansi);
}

$namaFile = 'label-barang-' . date('Ymd-His') . '.pdf';
$pdf->Output(isset($_POST['unduh']) ? 'D' : 'I', $namaFile);
