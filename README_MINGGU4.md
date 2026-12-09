# Jumothaitea: Sistem Informasi Manajemen dan Pemesanan Berbasis Web (Versi Fungsional, Minggu 4)

Kelompok 3 TRPL 5A, Politeknik Negeri Medan. CodeIgniter 4 (diuji pada 4.7.6) + PostgreSQL + PHP 8.1 atau lebih baru (XAMPP).
Folder `vendor/` dan berkas `.env` sengaja tidak disertakan (besar dan berisi password).

## 1. Menjalankan dari folder ini (proyek baru)
```
cd C:\xampp\htdocs
(salin folder "jumothaitea" ini ke htdocs)
cd jumothaitea
composer install
copy env.contoh .env        (isi password PostgreSQL; charset harus utf8)
(pgAdmin: buat database kosong bernama jumothaitea)
php spark migrate
php spark db:seed DataContohSeeder
php spark serve
```
Staf: `http://localhost:8080/login`. Pelanggan (tanpa login): `http://localhost:8080/menu?meja=5`.
Akun contoh: `owner01`/`owner123`, `waiter01`/`waiter123`, `barista01`/`barista123`.
**Ganti kata sandi ini lewat menu Akun (owner) sebelum dipakai sungguhan.**

## 2. Memperbarui proyek htdocs Minggu 3 yang sudah jalan
Pakai zip `perbaikan_htdocs_minggu4.zip` (berisi hanya berkas yang berubah atau baru). Ekstrak ke folder proyek, timpa yang lama.
Skema database TIDAK berubah, jadi tidak perlu migrasi ulang. Tambahkan dua baris ini ke `.env` Anda:
```
qris.mode = simulasi
qris.kunciRahasia = (teks acak panjang buatan sendiri)
```

## 3. Pengaturan .env yang wajib
- `database.default.password` harus diisi.
- `database.default.charset = utf8` (bukan utf8mb4).
- `database.default.DBDriver = Postgre`, `database.default.port = 5432`.
- `qris.kunciRahasia`: ganti dari nilai bawaan. Kunci ini dipakai menandatangani pemberitahuan pembayaran (HMAC-SHA256).
- `qris.mode = simulasi` menampilkan tombol "Mode uji" untuk mensimulasikan pelanggan membayar. QRIS yang tampil adalah gambar tiruan (tidak bisa dipindai).

## 4. Pembatalan otomatis QRIS 5 menit
Pesanan QRIS yang tidak dibayar dalam 5 menit dibatalkan otomatis. Pemeriksaan terjadi saat halaman pembayaran/dashboard dibuka dan lewat perintah:
```
php spark pesanan:batalkan-qris
```
Jadwalkan di Windows Task Scheduler setiap 1 menit (Action: `C:\xampp\php\php.exe`, argumen `spark pesanan:batalkan-qris`, Start in: folder proyek).

## 5. Fitur (semua FR)
Login dan hak akses, menu pelanggan, pemesanan mandiri (dine-in, takeaway, delivery) dengan pembayaran QRIS simulator atau tunai di kasir, cek status pesanan dengan kode, catat/ubah/batalkan pesanan (waiter), antrean barista, pembayaran owner (tunai + kembalian, transfer, QRIS, platform), kelola menu dan kategori, stok bahan dan pembelian, pengeluaran, laporan harian/mingguan/bulanan + ekspor CSV, kelola akun staf, dashboard.

## 6. Pengujian
- Uji logika: `php tests\jalankan_uji_logika.php`.
- Black Box (117 kasus, Python + requests; butuh database baru): `python tests\e2e\uji_blackbox_m4.py`. Berkas ini memakai jalur psql lingkungan penyusun; sesuaikan fungsi `sql()` di bagian atas untuk komputer Anda. Hasil 117/117 lulus di lingkungan penyusun (Linux, PHP 8.3.6, PostgreSQL 16, CI4 4.7.6); BELUM dijalankan di XAMPP/Windows kelompok. Rincian: Dokumen Implementasi dan Pengujian Minggu 4.

## 7. Keterbatasan yang diketahui
QRIS masih simulator (belum penyedia sungguhan); stok tidak berkurang otomatis saat pesanan (tidak ada resep per menu); tunai mandiri tidak punya batas waktu; tidak ada fitur pengembalian dana untuk QRIS yang lunas tetapi sudah dibatalkan; laporan hanya CSV. Daftar lengkap ada di dokumen pengujian.
