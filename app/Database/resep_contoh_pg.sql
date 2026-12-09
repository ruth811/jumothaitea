-- Resep contoh. Takaran per 1 porsi adalah ANGKA CONTOH untuk demo dan harus disesuaikan dengan data pemilik Jumothaitea.
-- Aman dijalankan berulang: bahan dan resep yang sudah ada tidak diduplikasi.
INSERT INTO bahan_baku (nama_bahan, satuan, stok, batas_minimum)
SELECT v.nama, v.satuan, v.stok, v.batas
FROM (VALUES
  ('Beras', 'kg', 10, 3), ('Telur', 'butir', 60, 20), ('Minyak goreng', 'liter', 8, 2),
  ('Pisang', 'kg', 5, 2), ('Tepung terigu', 'kg', 4, 1), ('Es batu', 'kg', 20, 5),
  ('Susu kental manis', 'gram', 3000, 800), ('Jelly', 'kg', 2, 0.5), ('Buah campur', 'kg', 4, 1.5),
  ('Bumbu nasi goreng', 'sachet', 30, 10), ('Bumbu mie goreng', 'sachet', 30, 10)
) AS v(nama, satuan, stok, batas)
WHERE NOT EXISTS (SELECT 1 FROM bahan_baku b WHERE b.nama_bahan = v.nama);

INSERT INTO menu (id_kategori, nama_menu, harga, tersedia)
SELECT k.id_kategori, 'Cappuccino', 22000, TRUE FROM kategori_menu k
WHERE k.nama_kategori = 'Minuman' AND NOT EXISTS (SELECT 1 FROM menu WHERE nama_menu = 'Cappuccino');

INSERT INTO resep_menu (id_menu, id_bahan, takaran)
SELECT m.id_menu, b.id_bahan, v.takaran
FROM (VALUES
  ('Jumo Thai Tea', 'Teh Thai', 20), ('Jumo Thai Tea', 'Susu UHT', 0.10), ('Jumo Thai Tea', 'Gula pasir', 0.015), ('Jumo Thai Tea', 'Es batu', 0.15),
  ('Cappuccino', 'Kopi bubuk', 0.018), ('Cappuccino', 'Susu UHT', 0.12), ('Cappuccino', 'Gula pasir', 0.008),
  ('Caffe Latte', 'Kopi bubuk', 0.018), ('Caffe Latte', 'Susu UHT', 0.15), ('Caffe Latte', 'Gula pasir', 0.008),
  ('Spanish Latte', 'Kopi bubuk', 0.018), ('Spanish Latte', 'Susu UHT', 0.12), ('Spanish Latte', 'Susu kental manis', 30),
  ('Kopi Sanger', 'Kopi bubuk', 0.020), ('Kopi Sanger', 'Susu UHT', 0.05), ('Kopi Sanger', 'Gula pasir', 0.010),
  ('Matcha Latte', 'Matcha bubuk', 5), ('Matcha Latte', 'Susu UHT', 0.15), ('Matcha Latte', 'Gula pasir', 0.010),
  ('Nasi Goreng Special', 'Beras', 0.15), ('Nasi Goreng Special', 'Telur', 1), ('Nasi Goreng Special', 'Minyak goreng', 0.03), ('Nasi Goreng Special', 'Bumbu nasi goreng', 1),
  ('Mie Goreng Spesial', 'Mie kuning', 0.2), ('Mie Goreng Spesial', 'Telur', 1), ('Mie Goreng Spesial', 'Minyak goreng', 0.03), ('Mie Goreng Spesial', 'Bumbu mie goreng', 1),
  ('Kentang Goreng', 'Kentang beku', 0.2), ('Kentang Goreng', 'Minyak goreng', 0.10),
  ('Pisang Goreng', 'Pisang', 0.2), ('Pisang Goreng', 'Tepung terigu', 0.05), ('Pisang Goreng', 'Minyak goreng', 0.08),
  ('Pisang Coklat', 'Pisang', 0.2), ('Pisang Coklat', 'Tepung terigu', 0.04), ('Pisang Coklat', 'Minyak goreng', 0.08), ('Pisang Coklat', 'Cokelat', 0.03),
  ('Es Teller Jelly', 'Jelly', 0.08), ('Es Teller Jelly', 'Buah campur', 0.10), ('Es Teller Jelly', 'Susu kental manis', 30), ('Es Teller Jelly', 'Es batu', 0.2),
  ('Es Buah Jadul', 'Buah campur', 0.2), ('Es Buah Jadul', 'Susu kental manis', 20), ('Es Buah Jadul', 'Es batu', 0.2), ('Es Buah Jadul', 'Gula pasir', 0.015)
) AS v(menu, bahan, takaran)
JOIN menu m ON m.nama_menu = v.menu
JOIN bahan_baku b ON b.nama_bahan = v.bahan
ON CONFLICT (id_menu, id_bahan) DO NOTHING;
