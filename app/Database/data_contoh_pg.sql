-- Data contoh dari prototipe Minggu 2. Kata sandi contoh disimpan sebagai hash bcrypt:
-- owner01 / owner123, waiter01 / waiter123, barista01 / barista123. GANTI sebelum dipakai sungguhan.
INSERT INTO pengguna (nama, username, kata_sandi_hash, peran, aktif) VALUES
('Owner 01', 'owner01', '$2y$10$ieuQr4oUZ.qo.7SD0W2HlOP6ProUVLJmFaBZArTes9SfU6bU4X1e2', 'owner', TRUE),
('Waiter 01', 'waiter01', '$2y$10$fHm5xBDJRppq2r1cTvQSRuNLwdAOSQl11pEkRV342oJBnPszgQGs6', 'waiter', TRUE),
('Barista 01', 'barista01', '$2y$10$dUjodlyi4A59KLfKmC8Q6.5EX9FN62GoC6zAGSF8Q9ChXgA6zruC.', 'barista', TRUE);

INSERT INTO kategori_menu (nama_kategori) VALUES ('Minuman'), ('Makanan'), ('Snack'), ('Menu Spesial');

INSERT INTO menu (id_kategori, nama_menu, harga, tersedia) VALUES
(1, 'Jumo Thai Tea', 18000, TRUE), (1, 'Caffe Latte', 20000, TRUE), (1, 'Spanish Latte', 22000, TRUE),
(1, 'Kopi Sanger', 20000, TRUE), (1, 'Matcha Latte', 30000, TRUE),
(2, 'Nasi Goreng Special', 20000, TRUE), (2, 'Mie Goreng Spesial', 18000, TRUE),
(3, 'Kentang Goreng', 15000, TRUE), (3, 'Pisang Goreng', 15000, TRUE), (3, 'Pisang Coklat', 15000, TRUE),
(4, 'Es Teller Jelly', 16000, TRUE), (4, 'Es Buah Jadul', 15000, TRUE),
(1, 'Cappuccino', 22000, TRUE);

INSERT INTO bahan_baku (nama_bahan, satuan, stok, batas_minimum) VALUES
('Susu UHT', 'liter', 15, 5), ('Teh Thai', 'gram', 1000, 500), ('Mie kuning', 'kg', 5, 2),
('Matcha bubuk', 'gram', 500, 200), ('Gula pasir', 'kg', 8, 3), ('Kopi bubuk', 'kg', 3, 1),
('Cokelat', 'kg', 3, 1), ('Kentang beku', 'kg', 5, 2);

INSERT INTO pengeluaran (id_pengguna, tanggal, kategori, keterangan, nominal) VALUES
(1, '2026-11-11', 'bahan baku',  'Susu UHT 12 liter',   240000),
(1, '2026-11-11', 'bahan baku',  'Kopi bubuk 1 kg',     120000),
(1, '2026-11-11', 'operasional', 'Plastik dan sedotan',  50000);