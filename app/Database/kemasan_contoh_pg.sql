-- Kemasan bawa pulang (takeaway dan delivery). Stok dan jumlah per porsi adalah ANGKA CONTOH; sesuaikan dengan pemilik.
-- Minuman panas: cup kertas kecil, tutup, pipet kecil. Minuman dingin: cup plastik, tutup, sedotan.
-- Makanan: box dan sendok plastik. Snack: box snack. Ditambah 1 kantong plastik per pesanan. Aman dijalankan berulang.
INSERT INTO bahan_baku (nama_bahan, satuan, stok, batas_minimum)
SELECT v.nama, 'pcs', v.stok, v.batas
FROM (VALUES
  ('Cup kertas panas 8 oz', 300, 50), ('Tutup cup panas', 300, 50), ('Pipet kecil', 500, 100),
  ('Cup plastik dingin 16 oz', 300, 50), ('Tutup cup dingin', 300, 50), ('Sedotan', 500, 100),
  ('Box makanan', 200, 40), ('Sendok plastik', 400, 80), ('Box snack', 200, 40), ('Kantong plastik', 300, 50)
) AS v(nama, stok, batas)
WHERE NOT EXISTS (SELECT 1 FROM bahan_baku b WHERE b.nama_bahan = v.nama);

INSERT INTO resep_menu (id_menu, id_bahan, takaran, untuk_bawa)
SELECT m.id_menu, b.id_bahan, v.jumlah, TRUE
FROM (VALUES
  -- minuman panas
  ('Cappuccino', 'Cup kertas panas 8 oz', 1), ('Cappuccino', 'Tutup cup panas', 1), ('Cappuccino', 'Pipet kecil', 1),
  ('Caffe Latte', 'Cup kertas panas 8 oz', 1), ('Caffe Latte', 'Tutup cup panas', 1), ('Caffe Latte', 'Pipet kecil', 1),
  ('Spanish Latte', 'Cup kertas panas 8 oz', 1), ('Spanish Latte', 'Tutup cup panas', 1), ('Spanish Latte', 'Pipet kecil', 1),
  ('Kopi Sanger', 'Cup kertas panas 8 oz', 1), ('Kopi Sanger', 'Tutup cup panas', 1), ('Kopi Sanger', 'Pipet kecil', 1),
  ('Matcha Latte', 'Cup kertas panas 8 oz', 1), ('Matcha Latte', 'Tutup cup panas', 1), ('Matcha Latte', 'Pipet kecil', 1),
  -- minuman dingin
  ('Jumo Thai Tea', 'Cup plastik dingin 16 oz', 1), ('Jumo Thai Tea', 'Tutup cup dingin', 1), ('Jumo Thai Tea', 'Sedotan', 1),
  ('Es Teller Jelly', 'Cup plastik dingin 16 oz', 1), ('Es Teller Jelly', 'Tutup cup dingin', 1), ('Es Teller Jelly', 'Sendok plastik', 1),
  ('Es Buah Jadul', 'Cup plastik dingin 16 oz', 1), ('Es Buah Jadul', 'Tutup cup dingin', 1), ('Es Buah Jadul', 'Sendok plastik', 1),
  -- makanan dan snack
  ('Nasi Goreng Special', 'Box makanan', 1), ('Nasi Goreng Special', 'Sendok plastik', 1),
  ('Mie Goreng Spesial', 'Box makanan', 1), ('Mie Goreng Spesial', 'Sendok plastik', 1),
  ('Kentang Goreng', 'Box snack', 1), ('Pisang Goreng', 'Box snack', 1), ('Pisang Coklat', 'Box snack', 1)
) AS v(menu, bahan, jumlah)
JOIN menu m ON m.nama_menu = v.menu
JOIN bahan_baku b ON b.nama_bahan = v.bahan
ON CONFLICT (id_menu, id_bahan) DO NOTHING;

-- Kemasan per pesanan: 1 kantong plastik untuk setiap pesanan takeaway/delivery (berapa pun jumlah itemnya).
INSERT INTO kemasan_pesanan (id_bahan, jumlah)
SELECT id_bahan, 1 FROM bahan_baku WHERE nama_bahan = 'Kantong plastik'
ON CONFLICT (id_bahan) DO NOTHING;
