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
3. Jalankan migrasi dan seeder akun contoh di Terminal Laragon:
   ```bash
   php artisan migrate:fresh --seed
   php artisan storage:link
   ```

> **Catatan PHP Laragon 6 & Laravel 13:**
> Laravel 13 mensyaratkan minimal PHP 8.3, sedangkan Laragon 6 bawaan standar menggunakan PHP 8.1/8.2. Project ini diset mendukung `"php": "^8.2|^8.3|^8.4"` dan `"laravel/framework": "^12.0|^13.0"` serta menyertakan CSS Tailwind yang sudah di-build di `public/build`, sehingga langsung berjalan baik di Laragon 6 standar (PHP 8.2) maupun Laragon yang sudah di-upgrade ke PHP 8.3/8.4.

---

## 2. Akun Contoh (Seeder)

Password bersama seluruh akun contoh: **`Demo@12345`**

| Portal | Username | NIK | Nama | Divisi | Status |
|---|---|---|---|---|---|
| **Karyawan** | `andi.demo` | `PKK001` | Andi Pratama | `SALES-JKT` | Aktif (Atasan: `atasan.demo`) |
| **Karyawan** | `dina.demo` | `PKK002` | Dina Lestari | `SALES-JKT` | Aktif (Atasan: `atasan.demo`) |
| **Karyawan** | `sari.demo` | `PKK003` | Sari Utami | `OPS-BDG` | Aktif (Atasan: `budi.cabang`) |
| **Karyawan** | `rudi.demo` | `PKK004` | Rudi Hartono | `SALES-JKT` | **Nonaktif** (untuk uji penolakan login) |
| **Atasan** | `atasan.demo` | `PKK-SPV01` | Budi Santoso | `SALES-JKT` | Aktif |
| **Atasan** | `budi.cabang` | `PKK-SPV02` | Doni Kusuma | `OPS-BDG` | Aktif |
| **Finance** | `finance.demo` | `PKK-FIN01` | Rina Wulandari | `FIN-HO` | Aktif |
| **Pengelola** | `pengelola.demo` | `PKK-ADM01` | Hendra Wijaya | `IT-MGT` | Aktif |

Tersedia juga **4 Tombol Masuk Cepat (Khusus Demonstrasi)** pada halaman `/login` untuk berpindah portal secara instan saat pengujian.

---

## 3. Fitur Utama yang Diimplementasikan

1. **Desain & Identitas Resmi PT Pukka Indonusa**:
   - Latar putih bersih, aksen biru, teks hitam/abu gelap, menggunakan logo resmi `public/images/logo-pukka.png` di kiri atas.
   - Sidebar desktop, navigasi mobile, kartu ringkasan, badge status, lightbox preview foto besar, dan dukungan `prefers-reduced-motion`.
2. **Kategori & Perhitungan Otomatis (Frontend Live + Validasi Server)**:
   - **UM / Uang Makan**: Jabodetabek Rp40.000/hari (input nama customer, tanpa nama kota), Luar Kota Rp100.000/hari (input kota tujuan, otomatis berjudul `UM Luar Kota (<Kota>)`), serta opsi Nominal Khusus/Other dengan alasan wajib.
   - **Transportasi Pribadi**: Mobil Rp1.500/km, Motor Rp1.200/km. Input lokasi keberangkatan, tujuan, odometer awal & akhir (validasi akhir >= awal) + upload foto odometer awal & akhir. Dilengkapi sub-bagian **"Biaya lainnya"** (keperluan, nominal, dan "Foto bon", tanpa label biaya tol).
   - **Transportasi Umum**: Tanggal, keberangkatan, tujuan, nominal, dan multi-foto bon.
   - **Lembur**: Hari kerja Rp40.000/hari; Sabtu, Minggu, atau tanggal di tabel Hari Libur Nasional Rp80.000/hari.
   - **Pulsa**: Divisi otomatis dari profil akun, input tanggal, keperluan, nominal, tanpa wajib bon.
   - **Other / Lainnya, ATK, Konsumsi**: Tanggal, keperluan, nominal, dan wajib upload foto bon (JPEG/PNG <= 5 MB).
3. **Alur Status & Otorisasi Server-Side**:
   - `Draft` -> `Diajukan` -> diperiksa Atasan (`Disetujui Atasan` / `Perlu Revisi` / `Ditolak`) -> dicatat pembayarannya oleh Finance (`Dibayar`).
   - Saat pengajuan `Perlu Revisi` diperbaiki dan dikirim ulang oleh Karyawan, persetujuan lama otomatis di-reset dan nomor revisi bertambah.
   - Finance tidak dapat mengubah nominal maupun rincian pengajuan.
   - Pengguna biasa tidak dapat mengubah `role`, `division_code`, atau `supervisor_id` miliknya sendiri.
4. **Dokumen Persetujuan A4 per Kategori (`/dokumen/{claim}/cetak/{category?}`)**:
   - Dikelompokkan berdasarkan **pengajuan dan kategori** (bukan per tanggal).
   - Memuat logo resmi PT Pukka Indonusa, judul kategori, identitas karyawan & divisi, tabel rincian + total kategori, lampiran foto bon terkait, serta tanda tangan Atasan dengan **proporsi asli (`object-fit: contain`)** di atas nama Atasan.

---

## 4. Hasil Pengujian Otomatis yang Telah Dilakukan

Pengujian fitur dijalankan menggunakan PHPUnit (`php artisan test` -> `tests/Feature/KlaimkuSystemTest.php`) dengan hasil **6 test lulus (52 assertions)**:
- Login ke-4 portal (via username & NIK), logout, penolakan password salah, dan penolakan akun nonaktif (`rudi.demo`).
- Perhitungan seluruh 6 kategori dalam 1 pengajuan: campuran tanggal UM (2 hari Jabodetabek + 3 hari Luar Kota Jogja = Rp380.000), Mobil + beberapa biaya lainnya, Motor + biaya lainnya, Transportasi Umum, Lembur hari kerja vs hari libur nasional, Pulsa, dan Other dengan multi-foto.
- Penolakan angka odometer akhir yang lebih kecil dari odometer awal serta penolakan upload file di atas 5 MB.
- Siklus hidup penuh: simpan Draft -> Kirim -> Minta Revisi (validasi catatan wajib) -> Perbaiki & Kirim Ulang (reset ACC lama) -> ACC Atasan -> Cetak Dokumen A4 per Kategori -> Pencatatan Pembayaran oleh Finance (nominal terkunci).
- Pembatasan perubahan `role` dan `division_code` pada halaman profil pengguna biasa.
