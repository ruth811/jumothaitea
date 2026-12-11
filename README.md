# Jumothaitea: Sistem Informasi Manajemen dan Pemesanan Berbasis Web (VERSI FINAL, Minggu 5)

Kelompok 3 TRPL 5A, Politeknik Negeri Medan. CodeIgniter 4.7.6 + PostgreSQL + PHP 8.1 atau lebih baru (XAMPP).
Memuat 22 kebutuhan fungsional, termasuk FR-22 hasil revisi dosen (resep menu dan pengurangan stok otomatis).
Pembaruan 11 Desember 2026: kemasan bawa pulang per menu (cup, tutup, pipet, sedotan, box, sendok) dan per pesanan
(1 kantong plastik), hanya terpotong untuk pesanan takeaway dan delivery; halaman Laporan yang lebih lengkap;
unduh laporan Excel (.xlsx) rapi berisi 7 lembar; dan seeder pesanan contoh untuk demo.
Folder `vendor/` dan berkas `.env` tidak disertakan (besar dan berisi password).

Rincian lengkap:
- `README_MINGGU4.md`: instalasi, pengaturan .env, pembatalan otomatis QRIS, fitur Minggu 4.
- `README_MINGGU5.md`: cara kerja resep dan stok otomatis, pemasangan pada database lama, pengujian.

## Instalasi baru (disarankan untuk demo)
```
cd C:\xampp\htdocs
(salin folder "jumothaitea" ini ke htdocs)
cd jumothaitea
composer install --no-dev
copy env.contoh .env        (isi password PostgreSQL dan qris.kunciRahasia; charset utf8)
(pgAdmin: buat database kosong bernama jumothaitea)
php spark migrate
php spark db:seed DataContohSeeder
php spark db:seed PesananContohSeeder      (opsional, hanya untuk database demo: ±130 pesanan contoh 14 hari terakhir)
php spark serve
```
Staf: `http://localhost:8080/login`. Pelanggan: `http://localhost:8080/menu?meja=5`.
Akun contoh: `owner01`/`owner123`, `waiter01`/`waiter123`, `barista01`/`barista123` (ganti sebelum dipakai sungguhan).

## Database yang sudah berisi data
```
php spark migrate
php spark db:seed ResepContohSeeder
php spark db:seed KemasanContohSeeder
php spark cache:clear
```

## Pengujian
- `php tests\jalankan_uji_logika.php` (26 uji logika)
- `py tests\bb\uji_blackbox.py` (117 skenario; database kosong `jumothaitea_uji`)
- `py tests\bb\uji_resep.py` (36 pemeriksaan resep, stok, kemasan, dan unduh Excel; Playwright; database kosong `jumothaitea_resep`; pengaturan dibaca dari .env)

Hasil versi final (8 Desember 2026, database baru): 117/117, 26/26, dan 26/26 lulus.
Setelah pembaruan kemasan dan laporan (11 Desember 2026, diuji di sandbox, database baru): 117/117, 26/26 logika, 36/36 resep-kemasan-Excel lulus.
Jangan menjalankan PesananContohSeeder pada database uji: angka laporan di uji otomatis akan berubah.

## Data contoh
- Stok kemasan (300 cup, 500 pipet, dst.) dan isi resep kemasan per menu adalah angka contoh. Sesuaikan dengan pemilik.
- PesananContohSeeder membuat pesanan ACAK untuk memperlihatkan bentuk laporan. Itu bukan data penjualan asli Jumothaitea,
  jadi jangan dipakai sebagai bukti di laporan proyek.
