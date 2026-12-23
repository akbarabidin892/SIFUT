link figma :(https://www.figma.com/design/fxYkyCIUvoZXrcjPGtWiyP/Untitled?node-id=1-3&t=K90JvH2TpynBrmb7-1)
NAMA KELOMPOK 4 :
-Aji Putra         202343500513 
-Akbar Abidin      202343500525 
-Tantia Amenda     202343500514 
-Vandhica Putra N  202343579040 

# SIFUT — Sistem Informasi Booking Lapangan Futsal (versi PHP murni)

Aplikasi booking lapangan futsal: penyewa melihat slot kosong, memesan, mengunggah bukti transfer; pengelola memverifikasi pembayaran dan memantau laporan. Dibangun dengan **HTML + CSS + JS + PHP (tanpa framework)** dan **MySQL**, mengikuti dokumen rancangan Kelompok 4 RPL (bab 1–7: aktor, SRS, class diagram, state machine, alur B1–B9).

> Catatan: dokumen asli menyebut Laravel 13. Sesuai permintaan tim, versi ini diporting ke **PHP murni** dengan struktur halaman `.php` per fitur. **Skema database, aturan bisnis, siklus status, dan alur fitur tetap identik** dengan dokumen. Penyesuaian kecil tercantum di bagian [Penyesuaian dari dokumen](#penyesuaian-dari-dokumen).

---

## 1. Prasyarat

- PHP **8.1+** (disarankan 8.3/8.4) dengan ekstensi: `pdo_mysql`, `mbstring`, `fileinfo`, `gd` (opsional, untuk pratinjau ukuran), `openssl`.
- MySQL **5.7+/8.x** atau MariaDB **10.6+** (bawaan Laragon sudah sesuai).
- Laragon / XAMPP, atau server web apa pun dengan PHP.

## 2. Instalasi di Laragon

1. Salin folder `sifut` ke `C:\laragon\www\` sehingga menjadi `C:\laragon\www\sifut`.
2. Start All di Laragon (Apache + MySQL hijau).
3. Buat database lalu impor skema + data demo:

   ```bash
   mysql -u root < C:\laragon\www\sifut\database\sifut_db.sql
   ```

   (atau buka `database/sifut_db.sql` di HeidiSQL dan jalankan.)
4. Kredensial database diatur di `config/config.php` (bawaan: host `127.0.0.1`, port `3306`, db `sifut_db`, user `root`, tanpa sandi — default Laragon). Bila perlu mengubah tanpa menyentuh file konfigurasi, salin `config/config.local.example.php` menjadi `config/config.local.php`.
5. Bangkitkan slot jadwal pertama (lihat bagian 4) atau tekan tombol **“Bangkitkan slot sekarang”** di dashboard admin.
6. Buka aplikasi: `http://sifut.test` (auto virtual host) atau `http://localhost/sifut/` (base URL terdeteksi otomatis).

### Memakai PHP bawaan tanpa Apache (uji cepat)

```bash
cd C:\laragon\www\sifut
php -S localhost:8080
```

Buka `http://localhost:8080`. (Folder `uploads/bukti` dilindungi `.htaccess` untuk Apache; pada server bawaan PHP, berkas bukti tetap hanya bisa diakses lewat `bukti.php` yang memeriksa hak akses — akses langsung hanya relevan saat pengembangan.)

## 3. Akun demo (kata sandi semua: `password123`)

| Peran | Email | Nomor HP |
|---|---|---|
| Admin pengelola | `admin@sifut.test` | — |
| Penyewa | `aji@sifut.test` | 6281234567890 (login juga bisa `081234567890`) |
| Penyewa | `tantia@sifut.test` | 6281298765432 |

Data demo sudah berisi 4 lapangan, 3 pesanan contoh (terkonfirmasi, menunggu verifikasi, menunggu pembayaran), dan notifikasi.

## 4. Tugas terjadwal (pengganti scheduler Laravel)

Dua skrip CLI di folder `cron/`:

| Skrip | Peran | Jadwal disarankan |
|---|---|---|
| `php cron/buat-jadwal.php` | Bangkitkan slot per 1 jam sampai H+14 (PembangkitJadwal) | harian, 00.10 |
| `php cron/batal-otomatis.php` | Batalkan pesanan yang melewati batas pembayaran (24 jam, tidak melewati jam main) | tiap 5 menit |

**Windows (Laragon):** buat dua task di Task Scheduler dengan Action `php.exe C:\laragon\www\sifut\cron\buat-jadwal.php`.
**Linux:** contoh crontab:

```cron
10 0 * * * php /var/www/sifut/cron/buat-jadwal.php
*/5 * * * * php /var/www/sifut/cron/batal-otomatis.php
```

Tanpa penjadwalan, admin masih bisa menjalankan keduanya manual dari tombol di dashboard.

## 5. Struktur proyek

```
sifut/
├── config/
│   ├── config.php               # konfigurasi aplikasi + koneksi DB
│   ├── config.local.example.php # contoh override lokal (opsional)
│   └── .htaccess                # tolak akses langsung
├── includes/
│   ├── auth.php                 # sesi, require_login/require_role, notifikasi
│   ├── db.php                   # koneksi PDO MySQL
│   ├── helpers.php              # escape, flash, CSRF, format, upload, pagination
│   ├── service-booking.php      # BookingService + BookingPolicy + PembangkitJadwal
│   └── partials/                # head publik, head admin, foot
├── assets/  (css / js / img)
├── cron/     (buat-jadwal.php, batal-otomatis.php)
├── database/ (sifut_db.sql)
├── uploads/
│   ├── bukti/   # bukti transfer — privat (.htaccess deny), disajikan lewat bukti.php
│   └── foto/    # foto lapangan — publik
├── logs/      (reset-sandi.log — tautan lupa sandi mode lokal)
├── index.php  masuk.php  daftar.php  lupa-sandi.php  atur-ulang-sandi.php  keluar.php
├── lapangan.php  lapangan-detail.php
├── booking-ringkasan.php  booking-simpan.php
├── riwayat.php  riwayat-detail.php  riwayat-batal.php  bukti-simpan.php  bukti.php
├── notifikasi.php
└── admin/  (index, lapangan + form/simpan/hapus, jadwal + toggle,
            verifikasi + detail/proses, laporan + ekspor, jalankan-perawatan)
```

## 6. Pemetaan alur dokumen → kode

| Alur | Halaman/logika |
|---|---|
| B1 Registrasi | `daftar.php` — validasi REQ-1.2, role selalu `penyewa`, no HP dinormalisasi ke `628…` |
| B2 Login (email/HP) | `masuk.php` — kolom dicari dari bentuk input, throttle 5/menit, redirect per role |
| B2 Lupa sandi | `lupa-sandi.php` + `atur-ulang-sandi.php` — token hash sekali pakai, 60 menit |
| B3 Daftar & cari lapangan | `lapangan.php` — filter lokasi/harga, urut harga, paginasi 9/halaman |
| B3 Jadwal slot | `lapangan-detail.php` — grid slot satu tanggal, slot lewat tak bisa dipilih |
| B4 Booking tanpa bentrok | `booking-ringkasan.php` cek awal, `booking-simpan.php` → `buat_booking()` **transaksi + `SELECT … FOR UPDATE`**, batas bayar `min(now+24jam, jam main)` |
| B5 Unggah bukti | `riwayat-detail.php` (rekening REQ-4.1 + hitung mundur) → `bukti-simpan.php` (JPG/PNG/WebP ≤2 MB, folder privat) → status `menunggu_verifikasi` |
| B6 Riwayat & batal | `riwayat.php`, `riwayat-batal.php` → `batalkan_booking()` — slot dilepas dalam transaksi yang sama |
| B6 Batal otomatis | `cron/batal-otomatis.php` → `jalankan_batal_otomatis()` |
| B7 CRUD lapangan | `admin/lapangan*.php` — harga 10rb–2jt, jam tutup > jam buka, soft delete ditolak bila ada pesanan aktif; edit jam operasional hanya menyentuh slot masa depan `tersedia` |
| B7 Jadwal | `admin/jadwal.php` + `jadwal-toggle.php` — tersedia ⇄ ditutup, slot terpesan ditolak |
| B8 Verifikasi | `admin/verifikasi*.php` → `verifikasi_booking()` — terima → `terkonfirmasi`; tolak → `dibatalkan` + slot dilepas + alasan wajib; dua admin tidak bisa memproses pesanan sama |
| B9 Laporan | `admin/laporan.php` — rekap per status berdasar **tanggal main**, pendapatan hanya `terkonfirmasi`; ekspor CSV (BOM + `;`) di `laporan-ekspor.php`, cetak/PDF via tombol Cetak |
| Siklus status | 4 status tersimpan; `Selesai` **dihitung** (`status_tampil`) saat slot berakhir |

## 7. Keamanan yang diterapkan

- Kata sandi di-hash `password_hash()`; pesan login generik (tidak membocorkan mana yang salah).
- Sesi `session_regenerate_id` saat login; logout lewat POST + CSRF.
- Token CSRF (`hash_equals`) pada **semua** form POST.
- Pembatalan/verifikasi/booking memakai transaksi + kunci baris; transisi status ilegal ditolak (`TransisiTidakSah`).
- `BookingPolicy`: penyewa hanya bisa melihat/mengunggah/membatalkan pesanannya sendiri — menebak `riwayat-detail.php?id=…` milik orang lain → 403.
- Bukti transfer disimpan di `uploads/bukti` (`.htaccess Require all denied`) dan hanya disajikan lewat `bukti.php` untuk pemilik pesanan atau admin.
- Semua keluaran HTML di-escape (`e()` = `htmlspecialchars`).

## 8. Penyesuaian dari dokumen

| Di dokumen (Laravel) | Versi PHP murni ini |
|---|---|
| Blade + Tailwind + Vite | CSS murni (`assets/css/style.css`), JS vanilla (`assets/js/app.js`), font Barlow Condensed + IBM Plex Sans (CDN Google Fonts, ada fallback bila offline) |
| Email SMTP / `MAIL_MAILER=log` | Notifikasi disimpan di tabel `notifikasis` tampil di ikon 🔔 penyewa; tautan reset sandi ditulis ke `logs/reset-sandi.log` |
| Ekspor PDF via dompdf | Ekspor CSV (REQ-8.2) + tombol **Cetak / PDF** (window.print, CSS @media print) |
| `php artisan` scheduler | Skrip CLI `cron/` + tombol manual di dashboard |
| Rute `/lapangan/{slug}` | `lapangan-detail.php?id=…` (slug tetap ada di tabel untuk pengembangan lanjutan) |
| `config/sifut.php` | `config/config.php` + override `config.local.php` |

Nilai yang mudah diubah pengelola ada di `config/config.php`: batas bayar 24 jam, jadwal H+14, durasi slot 1 jam, dan rekening tujuan transfer.

## 9. Pengujian singkat (sesuai bab 10 dokumen)

1. Registrasi akun baru → masuk → daftar lapangan muncul.
2. Pilih lapangan → tanggal → slot hijau → Pesan → ringkasan → Konfirmasi.
3. Halaman pesanan: rekening + hitung mundur muncul → unggah bukti → status “Menunggu Verifikasi”.
4. Masuk admin → Verifikasi → cek bukti → Terima → status penyewa berubah “Terkonfirmasi” + notifikasi 🔔.
5. Tolak bukti tanpa alasan → ditolak; dengan alasan → pesanan batal, slot kembali tersedia.
6. Pesan slot yang sama dari dua akun → yang kedua ditolak (“Slot ini sudah dipesan pengguna lain”).
7. Ubah `kedaluwarsa_pada` pesanan ke masa lalu → jalankan `php cron/batal-otomatis.php` → pesanan batal otomatis.
8. Laporan: pilih rentang → rekap + pendapatan → Ekspor CSV terbuka rapi di Excel.
