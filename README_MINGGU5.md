# Revisi Dosen (Minggu 5): Resep Menu dan Pengurangan Stok Bahan Otomatis

## Cara kerja
- Setiap menu punya resep: daftar bahan beserta takaran untuk 1 porsi (menu Kelola menu, tombol "Atur resep").
- Pesanan 2 porsi memakai 2 kali takaran. Bahan per bungkus (mis. sachet) diisi takaran 1 dengan satuan "sachet".
- Stok berkurang otomatis saat pesanan MASUK ANTREAN barista:
  - pesanan waiter: saat dikirim;
  - pelanggan QRIS: saat pembayaran terkonfirmasi (QRIS kedaluwarsa tidak memotong stok);
  - pelanggan tunai: saat owner mencatat pembayaran.
- Pesanan dibatalkan dari antrean: stok dikembalikan. Pesanan diubah waiter: hanya selisihnya yang disesuaikan.
- Stok yang tidak cukup tidak menolak pesanan. Stok dapat menjadi 0 atau minus dan ditandai "Habis" di halaman Stok bahan.
- Menu tanpa resep tidak mengubah stok. Setiap perubahan stok (pesanan, pembatalan, pembelian, koreksi) tercatat di tombol "Riwayat" pada halaman Stok bahan.
- Angka takaran pada data contoh adalah CONTOH untuk simulasi. Takaran sebenarnya dikonfirmasi ke pemilik kafe lalu diubah lewat "Atur resep".

## Memasang
Database baru:
```
php spark migrate
php spark db:seed DataContohSeeder
```
Database yang sudah ada (jumothaitea / jumothaitea_demo): data lama tidak hilang.
```
php spark migrate
php spark db:seed ResepContohSeeder
php spark cache:clear
```
`ResepContohSeeder` aman dijalankan berulang (tidak menimpa resep yang sudah diubah owner).

## Pengujian
`tests/bb/uji_blackbox.py` (117 kasus lama, wajib database kosong `jumothaitea_uji`) dan `tests/bb/uji_resep.py` (26 pemeriksaan resep dan stok, memakai Playwright). Keduanya dijalankan dari folder proyek.
