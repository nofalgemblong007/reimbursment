# Klaimku — PT Pukka Indonusa (Laravel + Tailwind CSS)

Aplikasi Reimbursement 4 Portal (**Karyawan**, **Atasan**, **Finance**, dan **Pengelola / Super Admin**) menggunakan **Laravel (12/13)**, **Tailwind CSS v4 (pre-built di `public/build`)**, dan **MySQL / SQLite (Laragon 6)**.

---

## 1. Cara Menjalankan di Laragon 6 (Windows)

### Cara Tercepat (Langsung Jalan — Sudah Termasuk `vendor`, `public/build`, dan Database SQLite Ter-seed)
1. Ekstrak file `klaimku-laravel.zip` ke dalam folder `C:\laragon\www\klaimku-laravel`.
2. Klik **Start All** pada Laragon (atau jalankan di terminal Laragon):
   ```bash
   cd C:\laragon\www\klaimku-laravel
   php artisan storage:link
   php artisan serve
   ```
3. Buka di browser: `http://127.0.0.1:8000` atau virtual host Laragon `http://klaimku-laravel.test`.

### Cara Menggunakan Database MySQL Laragon
1. Buka **HeidiSQL / phpMyAdmin** di Laragon, buat database baru bernama `klaimku`.
2. Buka file `.env`, sesuaikan bagian database menjadi:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=klaimku
   DB_USERNAME=root
   DB_PASSWORD=
   ```
3. Jalankan migrasi dan seeder di Terminal Laragon:
   ```bash
   php artisan migrate:fresh --seed
   php artisan storage:link
   ```

> **Catatan PHP Laragon 6 & Laravel 13:**
> Laravel 13 mensyaratkan minimal PHP 8.3, sedangkan Laragon 6 bawaan standar menggunakan PHP 8.1/8.2. Project ini diset mendukung `"php": "^8.2|^8.3|^8.4"` dan `"laravel/framework": "^12.0|^13.0"` serta menyertakan CSS Tailwind yang sudah di-build di `public/build`, sehingga langsung berjalan baik di Laragon 6 standar (PHP 8.2) maupun Laragon yang sudah di-upgrade ke PHP 8.3/8.4.

---

## 2. Daftar Akun Pengujian (Otomatis Mengarahkan ke Portal Sesuai Role)

Pada halaman `/login`, pengguna cukup memasukkan **Username atau NIK** dan **Password** (tanpa memilih portal). Sistem secara otomatis mendeteksi role akun dan mengarahkan langsung ke dashboard portal masing-masing.

Password seluruh akun pengujian: **`Demo@12345`**

| Portal Tujuan Otomatis | Username | NIK | Nama | Divisi | Status |
|---|---|---|---|---|---|
| **Portal Karyawan** | `andi.demo` | `PKK001` | Andi Pratama | `SALES-JKT` | Aktif (Atasan: Budi Santoso) |
| **Portal Karyawan** | `dina.demo` | `PKK002` | Dina Lestari | `SALES-JKT` | Aktif (Atasan: Budi Santoso) |
| **Portal Karyawan** | `sari.demo` | `PKK003` | Sari Utami | `OPS-BDG` | Aktif (Atasan: Doni Kusuma) |
| **Portal Karyawan** | `rudi.demo` | `PKK004` | Rudi Hartono | `SALES-JKT` | **Nonaktif** (ditolak saat login) |
| **Portal Atasan** | `atasan.demo` | `PKK-SPV01` | Budi Santoso | `SALES-JKT` | Aktif |
| **Portal Atasan** | `budi.cabang` | `PKK-SPV02` | Doni Kusuma | `OPS-BDG` | Aktif |
| **Portal Finance** | `finance.demo` | `PKK-FIN01` | Rina Wulandari | `FIN-HO` | Aktif |
| **Portal Pengelola** | `pengelola.demo` | `PKK-ADM01` | Hendra Wijaya | `IT-MGT` | Aktif |

---

## 3. Fitur Utama yang Diimplementasikan

1. **Login Otomatis Sesuai Role & Tampilan Korporat Bersih**:
   - Halaman login langsung mendeteksi role pengguna dari Username atau NIK tanpa dropdown pilihan portal dan bebas dari teks contoh/demo.
   - Menggunakan logo resmi PT Pukka Indonusa (`public/images/logo-pukka.png`), sidebar dengan ikon navigasi, responsif desktop & mobile, serta lightbox pratinjau bukti transaksi.
2. **Kategori & Perhitungan Otomatis**:
   - **UM / Uang Makan**: Pilihan zona Jabodetabek, Luar Kota (otomatis berjudul `UM Luar Kota (<Kota>)`), dan Nominal Khusus dengan alasan wajib.
   - **Transportasi Pribadi**: Pilihan jenis kendaraan (**Mobil** / **Motor**) ditampilkan bersih tanpa label nominal per km pada opsi pilihan; hasil perhitungan nominal tampil secara otomatis pada bagian **akumulasi perjalanan & total rincian**. Dilengkapi validasi odometer akhir >= awal, foto odometer awal & akhir, serta bagian **"Biaya Lainnya"** (keperluan, nominal, dan Foto bon).
   - **Transportasi Umum**: Tanggal, lokasi keberangkatan, tujuan, nominal biaya, dan unggah multi-foto bon.
   - **Lembur**: Tarif dihitung otomatis berdasarkan tanggal pelaksanaan (Hari Kerja vs Akhir Pekan / Hari Libur Nasional terdaftar).
   - **Pulsa**: Kode divisi diambil otomatis dari profil akun, input tanggal, keperluan, dan nominal.
   - **Other / Lainnya, ATK, Konsumsi**: Tanggal, uraian keperluan, nominal, dan wajib unggah foto bon (JPEG/PNG <= 5 MB).
3. **Alur Status & Otorisasi Server-Side**:
   - `Draft` -> `Diajukan` -> diperiksa Atasan (`Disetujui Atasan` / `Perlu Revisi` / `Ditolak`) -> dicatat pembayarannya oleh Finance (`Dibayar`).
   - Saat pengajuan `Perlu Revisi` diperbaiki dan dikirim ulang oleh Karyawan, persetujuan lama otomatis di-reset dan nomor revisi bertambah.
   - Finance tidak dapat mengubah nominal maupun rincian pengajuan.
   - Pengguna biasa tidak dapat mengubah `role`, `division_code`, atau `supervisor_id` miliknya sendiri.
4. **Dokumen Persetujuan A4 per Kategori (`/dokumen/{claim}/cetak/{category?}`)**:
   - Dikelompokkan berdasarkan **pengajuan dan kategori** (bukan per tanggal).
   - Memuat logo resmi PT Pukka Indonusa, judul kategori, identitas karyawan & divisi, tabel rincian + total kategori, lampiran foto bon terkait, serta tanda tangan Atasan dengan **proporsi asli (`object-fit: contain`)** di atas nama Atasan.

---

## 4. Hasil Pengujian Otomatis (`php artisan test`)

Seluruh pengujian fitur pada `tests/Feature/KlaimkuSystemTest.php` lulus **100% (6 passed, 52 assertions)**:
- Login otomatis ke-4 portal menggunakan Username maupun NIK tanpa parameter portal, logout, penolakan password salah, dan penolakan akun nonaktif.
- Perhitungan seluruh 6 kategori dalam 1 pengajuan (campuran tanggal UM Jabodetabek & Luar Kota, Mobil + beberapa biaya lainnya, Motor + biaya lainnya, Transportasi Umum, Lembur hari kerja vs hari libur nasional, Pulsa, dan Other dengan multi-foto).
- Penolakan angka odometer akhir < odometer awal serta penolakan file > 5 MB.
- Siklus hidup penuh: Draft -> Kirim -> Revisi Atasan -> Perbaiki & Kirim Ulang -> ACC Atasan -> Cetak Dokumen A4 per Kategori -> Bayar Finance.
- Proteksi perubahan `role` dan `division_code` pada profil pengguna.
