# SI Kontrakan — Sistem Informasi Pengelolaan Rumah Kontrakan

Tugas Akhir Mata Kuliah **Framework Pemrograman Web** — Kelompok 2, Program Studi Informatika, Fakultas Ilmu Komputer, Universitas Singaperbangsa Karawang (2026).

Aplikasi berbasis web (Laravel) untuk mengelola operasional usaha sewa rumah kontrakan berskala **11 unit hunian (pintu) pada 9 lokasi** dengan model sewa bulanan atau tahunan. Sistem memfasilitasi pengelolaan properti, penyewa, kontrak sewa, verifikasi pembayaran, pelaporan & pencatatan biaya perbaikan/upgrade, kalender sewa, pengelolaan pengguna multi-peran, serta rekapitulasi laporan keuangan siap cetak **PDF (Dompdf)** dan **Excel (Laravel Excel)**.

---

## Teknologi Utama

| Lapisan | Teknologi |
| --- | --- |
| Backend | Laravel 13 (PHP 8.3+) |
| Database | MySQL / MariaDB (Laragon / XAMPP) atau SQLite |
| Frontend | Blade + Alpine.js + Tailwind CSS (Vite) |
| Autentikasi & Otorisasi | Laravel Breeze (Session) + Middleware `role` & `active` + Laravel Policy |
| Ekspor Laporan | `barryvdh/laravel-dompdf` (PDF) & `maatwebsite/excel` (Excel `.xlsx` & CSV) |

---

## Tiga Peran Pengguna (W2)

Sistem membagi hak akses secara tegas menggunakan **Middleware** dan **Laravel Policy** (mengembalikan `403 Forbidden` apabila mengakses URL yang bukan haknya secara langsung):

1. **Pemilik Kontrakan (`admin`):**
   - Mengelola akun pengguna & peran (**Kelola Pengguna** — tambah, ubah, nonaktifkan akun), master data **Lokasi (9 titik)** dan **Unit Kontrakan (11 pintu)**, **Pengeluaran Operasional Umum**, **Laporan Keuangan & Laba Bersih** (beserta ekspor PDF & Excel), **Log Aktivitas**, serta seluruh modul operasional.
2. **Pengelola / Petugas Operasional (`petugas`):**
   - Memiliki dashboard & menu operasional tersendiri: melihat info ketersediaan unit & **Kalender Sewa**, mendata **Penyewa & KTP**, memproses persetujuan **Kontrak Sewa**, memverifikasi bukti **Pembayaran** & mengirim pengingat WhatsApp (`wa.me`), serta menangani **Laporan Kerusakan / Perbaikan** beserta rincian biaya material/tukang. Dibatasi dari pengelolaan pengguna, mutasi master lokasi/unit, dan laporan kas pemilik.
3. **Penyewa (`penyewa`):**
   - Registrasi mandiri, melihat katalog **Informasi Unit Kontrakan** (lokasi, fasilitas, harga, tautan Google Maps), mengajukan kontrak sewa + unggah KTP, memantau masa aktif sewa & jadwal jatuh tempo, melihat rekening tujuan transfer & mengunggah bukti bayar, melaporkan kerusakan kamar beserta foto, serta menerima notifikasi perubahan status.

Login mendukung **Email**, **Username**, atau **Nomor WhatsApp** beserta kata sandi ter-hash, serta dilengkapi fitur ubah kata sandi pada menu Profil.

---

## Pemenuhan Spesifikasi Proyek Akhir (W1–W12 & Pilihan)

| Kode | Fitur | Implementasi pada SI Kontrakan | Status |
| --- | --- | --- | --- |
| **W1** | Login, logout & ubah sandi | Login via email / username / nomor WA + password hashed, logout sesi, ubah kata sandi di `/profile` | ✅ |
| **W2** | Tiga peran pengguna | `Pemilik (admin)`, `Pengelola (petugas)`, dan `Penyewa (penyewa)` dengan menu berbeda + proteksi Middleware & Policy (`403`) | ✅ |
| **W3** | Kelola pengguna | Modul `/admin/users`: tambah akun, ubah data/sandi, tentukan peran, serta aktifkan/nonaktifkan akun (`is_active`) | ✅ |
| **W4** | Dua+ data master | CRUD lengkap + validasi Form Request untuk **Lokasi** (`LokasiRequest`), **Unit** (`UnitRequest`), dan **Penyewa** (`PenyewaRequest`) | ✅ |
| **W5** | Transaksi berelasi | `KontrakSewa` ↔ `Unit` & `Penyewa` (`hasMany` detail `Pembayaran`); `Perbaikan` ↔ `Unit` & `Penyewa` (`hasMany` detail biaya `Pengeluaran`) | ✅ |
| **W6** | Status alur bertahap | Kontrak (`Diajukan` → `Aktif` / `Ditolak` → `Selesai`) & Perbaikan (`Dilaporkan` → `Diproses` → `Selesai` / `Ditolak`) oleh peran berhak | ✅ |
| **W7** | Pencarian, filter, paginasi | Tersedia pencarian kata kunci (`q`), filter status & rentang tanggal/bulan, serta paginasi di seluruh daftar transaksi | ✅ |
| **W8** | Dashboard per peran | Dashboard khusus Pemilik (unit, kas, kalender sewa, status & hari ini), Pengelola (antrean verifikasi & perbaikan), dan Penyewa | ✅ |
| **W9** | Laporan PDF & Excel | Rekap per periode (`dari_tanggal`–`sampai_tanggal` / bulanan), filter lokasi & unit, daftar tunggakan aktif, unduh **PDF (Dompdf)** & **Excel (`.xlsx`)** | ✅ |
| **W10** | Unggah berkas | Unggah foto KTP, dokumen perjanjian PDF, bukti transfer bayar, dan foto kerusakan dengan validasi tipe MIME & ukuran | ✅ |
| **W11** | Data contoh (Seeder/Factory) | Seeder & Factory memuat akun tiap peran + **32 data kontrak sewa** & **60+ data pembayaran** fiktif (tanpa memakai data asli mitra) | ✅ |
| **W12** | Repositori & README | Dokumentasi instalasi lengkap, struktur skema, dan daftar akun uji tiap peran | ✅ |
| **P1** | Grafik di dashboard | Grafik batang perbandingan arus kas masuk vs keluar 6 bulan terakhir di Dashboard Pemilik | ✅ |
| **P2** | Notifikasi perubahan status | Notifikasi di dalam aplikasi (`/notifikasi` + badge sidebar) saat kontrak, pembayaran, atau perbaikan berubah status | ✅ |
| **P3** | Log aktivitas pengguna | Pencatatan otomatis aktivitas autentikasi & transaksi pada menu `/admin/log-aktivitas` | ✅ |
| **P4** | Feature test otomatis | Suite PHPUnit Feature Test mencakup autentikasi 3 peran, batas akses 403, kelola user, alur transaksi, dan ekspor PDF/Excel | ✅ |

---

## Cara Instalasi & Menjalankan Secara Lokal

Prasyarat: **PHP 8.3+** (ekstensi `pdo_mysql`/`pdo_sqlite`, `gd`, `zip`, `mbstring`, `xml` aktif), **Composer**, **Node.js & NPM**, serta **MySQL/MariaDB** (Laragon / XAMPP).

```bash
git clone https://github.com/Faajar/si-kontrakan.git
cd si-kontrakan
composer install
cp .env.example .env
php artisan key:generate
```

Sesuaikan konfigurasi database pada file `.env` (buat database terlebih dahulu di MySQL/Laragon, misalnya `si_kontrakan`):

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=si_kontrakan
DB_USERNAME=root
DB_PASSWORD=
```

Jalankan migrasi beserta data contoh (seeder), tautkan storage, build aset frontend, lalu nyalakan server:

```bash
php artisan migrate --seed
php artisan storage:link
npm install && npm run build
php artisan serve
```

Buka **http://localhost:8000** di browser.

---

## Akun Uji Pengembangan Lokal (Dari Seeder)

Seluruh data pada seeder merupakan **data simulasi/contoh pengembangan** dan bukan data pribadi mitra asli:

| Peran | Email | Username | No. WhatsApp | Kata Sandi |
| --- | --- | --- | --- | --- |
| **Pemilik (Admin)** | `admin@kontrakan.test` | `admin` | `081100000001` | `password` |
| **Pengelola (Petugas)** | `petugas@kontrakan.test` | `petugas` | `081100000002` | `password` |
| **Penyewa 1** | `penyewa@kontrakan.test` | `penyewa` | `081200000001` | `password` |
| **Penyewa 2** | `siti@kontrakan.test` | `penyewa2` | `081200000002` | `password` |

---

## Menjalankan Pengujian Otomatis (Test Suite)

```bash
php artisan test
```

---

## Anggota Kelompok 2

- Lacinta Theo Gracia Hutasoit (2410631170078)
- Rois Alif Pradipa (2410631170107)
- Fajar (2410631170018)
- Nadya Febriana Rachmadanty
