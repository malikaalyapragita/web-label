# Aplikasi Label Barang

Aplikasi pencatatan inventaris barang + cetak label ber-QR Code, dibuat dengan
PHP native dan MySQL. Berjalan di XAMPP tanpa Composer / koneksi internet.

---

## 1. Cara Menjalankan

1. Nyalakan **Apache** dan **MySQL** di XAMPP.
2. Taruh folder ini di `htdocs` (sudah benar kalau berada di `htdocs/web-label`).
3. Buka `http://localhost/web-label/install.php` lalu klik **Pasang Sekarang**.
   Database `db_label_barang` beserta tabel dan data contohnya dibuat otomatis.
   *(Alternatif: import file `database.sql` lewat phpMyAdmin.)*
4. Buka `http://localhost/web-label/` dan login.

| Username | Password   |
|----------|------------|
| `admin`  | `admin123` |

> Ganti password lewat menu **Pengaturan** setelah login pertama.

Kalau MySQL Anda memakai user/password selain `root` tanpa password,
sesuaikan `DB_USER` / `DB_PASS` di bagian atas file `config.php`.

---

## 2. Alur Pemakaian

```
Login
  └─> Data Barang
        ├─ Tambah Barang (satu per satu)   ─┐
        ├─ Import Excel/CSV (banyak)       ─┴─> data masuk database
        ├─ Cari: nama / kode / merek / tempat
        └─ Centang barang ──> "Cetak Label Terpilih" ──> PDF A4 ──> print
                                                            │
                              QR di label discan ───────────┘
                                     └─> detail.php (data lengkap, tanpa login)
```

---

## 3. Kode Barang Otomatis

Kode disusun dari **prefix** + **nomor urut**:

```
12.01.33.71.050301.00000.00000.2025 - 1.3.2.05.01.05.  003
└──────────────── prefix ──────────────────────────┘  └urut┘
```

- Prefix bawaan diatur di **Pengaturan**. Tulis `{TAHUN}` di posisi tahun
  perolehan - nilainya diganti otomatis sesuai tahun pembelian barang.
- Nomor urut dihitung **per prefix**, jadi tiap tahun punya urutan sendiri
  (2024 punya 001, 002, …; 2025 juga mulai dari 001 lagi).
- Saat menambah barang, prefix masih bisa diubah per-barang, atau pilih mode
  **Manual** untuk mengetik kode lengkap sendiri.
- Kode barang bersifat unik - sistem menolak kalau sudah dipakai barang lain.

---

## 4. QR Code - Wajib Dibaca Sebelum Cetak Massal

QR pada label berisi **alamat halaman detail barang**, misalnya:

```
http://192.168.1.10/web-label/detail.php?kode=12.01.33.71...05.003
```

Alamat ini **ikut tercetak permanen di stiker**, jadi tentukan dulu sebelum
cetak banyak. Atur di **Pengaturan → Alamat Aplikasi untuk QR Code**:

| Kondisi | Isi kolom Alamat Aplikasi |
|---|---|
| Masih uji coba di satu komputer | Kosongkan (otomatis ikut alamat yang dibuka) |
| Dipakai sekantor lewat WiFi | `http://192.168.1.10/web-label` - IP komputer server, **buat IP-nya statis** |
| Sudah di hosting/domain | `https://domain-anda.go.id/web-label` |

Kalau dibiarkan kosong lalu labelnya dicetak, QR akan berisi `http://localhost`
dan **tidak bisa dibuka dari HP**. Mengubah nilai ini otomatis membuat ulang
semua QR Code.

Cara melihat IP komputer server: `ipconfig` (Windows) atau `ifconfig | grep inet` (Mac/Linux).

---

## 5. Import Excel / CSV

- Format yang didukung: **`.xlsx`** dan **`.csv`**.
  Untuk `.xls` (Excel lama), buka di Excel lalu *Save As* ke `.xlsx`.
- **Baris pertama wajib berisi judul kolom.** Urutan kolom bebas.
- Unduh contoh format lewat tombol **Unduh File Contoh (.csv)** di halaman Import.
- Untuk uji coba, tersedia **`sample-data.csv`** di folder aplikasi berisi 17 baris
  data inventaris perpustakaan (15 baris tanpa kode barang supaya digenerate
  otomatis + 2 baris dengan kode manual).

Judul kolom yang dikenali (tidak sensitif huruf besar/kecil):

| Kolom database | Judul yang diterima di file |
|---|---|
| Nama Barang **(wajib)** | Nama, Nama Barang, Uraian |
| Kode Barang | Kode, Kode Barang, No Register |
| Merek / Jenis | Merek, Merk, Jenis, Merek/Jenis |
| Tahun | Tahun, Tahun Pembelian, Tahun Perolehan |
| Asal Usul | Asal, Asal Usul, Sumber Dana |
| Kondisi | Kondisi, Kondisi Barang, Keadaan |
| Harga | Harga, Nilai, Nilai Perolehan |
| Tempat | Tempat, Lokasi, Ruangan |

Catatan:
- **Kode Barang dikosongkan** → digenerate otomatis oleh sistem.
- Harga boleh ditulis `2.750.000` atau `2750000`.
- Asal usul / kondisi yang tidak dikenali diisi nilai bawaan
  (*Belanja Modal* / *Baik*), bukan ditolak.
- Pilihan **Timpa** hanya bekerja untuk baris yang **ada kode barangnya**.
  Baris tanpa kode selalu dianggap barang baru - mengimpor file yang sama dua
  kali tanpa kolom kode akan menghasilkan data ganda.

---

## 6. Ukuran Label

Diatur di **Pengaturan → Ukuran Label**. Bawaannya **90 × 35 mm**, muat
**2 kolom × 7 baris = 14 label per halaman A4**. Jumlah label per halaman
dihitung ulang otomatis setiap ukuran diubah, dan grid selalu ditata di
tengah kertas.

Saat mencetak dari browser, pilih **Skala: 100% / Ukuran Asli** (jangan
"Fit to page") supaya ukuran label di kertas tepat.

---

## 7. Struktur File

```
web-label/
├── config.php          Koneksi database + helper (path & URL otomatis)
├── database.sql        Skema database + data awal
├── install.php         Pemasangan database sekali klik
│
├── index.php           Halaman login
├── logout.php
├── header.php          Kerangka atas halaman (menu)
├── footer.php
│
├── barang.php          Daftar barang, pencarian, pilih untuk dicetak
├── form.php            Tambah / ubah barang
├── hapus.php           Konfirmasi hapus
├── import.php          Import Excel/CSV + unduh file contoh
├── cetak.php           Generate PDF label (grid A4)
├── detail.php          Halaman hasil scan QR (bisa diakses tanpa login)
├── qr.php              Gambar QR Code sebuah barang
├── pengaturan.php      Kop instansi, logo, kode, ukuran label, ganti password
│
├── assets/
│   ├── style.css
│   └── logo.png        Logo instansi (placeholder - ganti di Pengaturan)
├── lib/
│   ├── fpdf/           Pembuat PDF
│   ├── phpqrcode.php   Pembuat QR Code
│   ├── qr.php          Pembungkus QR + cache
│   └── baca_tabel.php  Pembaca .xlsx & .csv (tanpa Composer)
└── uploads/            Logo hasil unggahan + cache QR (harus bisa ditulis)
```

Semua path file dan URL dideteksi otomatis, jadi folder ini bisa dipindah ke
komputer, folder, atau hosting lain tanpa mengubah kode - cukup jalankan
`install.php` lagi di tempat baru.

---

## 8. Mengganti Logo

Logo bawaan hanya **placeholder**. Ganti lewat **Pengaturan → Logo Instansi**:
unggah PNG/JPG, disarankan gambar persegi minimal 500 × 500 px agar tajam saat
dicetak. PNG dengan latar transparan didukung.

---

## 9. Kalau Ada Masalah

| Gejala | Penyebab & solusi |
|---|---|
| Terlempar terus ke `install.php` | MySQL belum menyala, atau `DB_USER`/`DB_PASS` di `config.php` belum sesuai |
| QR gagal muncul / label tanpa QR | Folder `uploads/` tidak bisa ditulis web server. Beri izin tulis pada folder tersebut |
| QR discan "tidak bisa dibuka" di HP | Alamat di QR masih `localhost`. Isi **Alamat Aplikasi** di Pengaturan dengan IP server, lalu cetak ulang label |
| File `.xls` ditolak | Simpan ulang sebagai `.xlsx` atau `.csv` lewat Excel |
| Label kepotong saat dicetak | Di dialog print browser, set skala **100%**, bukan "Fit to page" |
| Ukuran label di kertas tidak pas | Sesuaikan Lebar/Tinggi label di Pengaturan, cetak 1 halaman uji, ukur dengan penggaris |
