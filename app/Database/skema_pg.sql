-- Skema database Jumothaitea untuk PostgreSQL 14 ke atas (diuji pada PostgreSQL 16).
-- Sesuai ERD 9 tabel dan kamus data SRS v2.0 Subbab 7.5 dan 7.6.
-- Penyesuaian dari tipe MySQL pada kamus data: lihat Dokumen Arsitektur Subbab 5.2.
--   INT AUTO_INCREMENT -> SERIAL | DECIMAL -> NUMERIC | DATETIME -> TIMESTAMP
--   ENUM(...) -> VARCHAR + CHECK (nilai persis sama) | BOOLEAN tetap BOOLEAN

DROP TABLE IF EXISTS mutasi_stok, resep_menu, pembelian_bahan, pengeluaran, bahan_baku, pembayaran, detail_pesanan, pesanan, pengguna, menu, kategori_menu CASCADE;

CREATE TABLE kategori_menu (
  id_kategori   SERIAL PRIMARY KEY,
  nama_kategori VARCHAR(50) NOT NULL
);

CREATE TABLE menu (
  id_menu     SERIAL PRIMARY KEY,
  id_kategori INT NOT NULL REFERENCES kategori_menu (id_kategori),
  nama_menu   VARCHAR(100) NOT NULL,
  harga       NUMERIC(12,2) NOT NULL CHECK (harga >= 0),
  tersedia    BOOLEAN NOT NULL DEFAULT TRUE
);

CREATE TABLE pengguna (
  id_pengguna     SERIAL PRIMARY KEY,
  nama            VARCHAR(100) NOT NULL,
  username        VARCHAR(50)  NOT NULL UNIQUE,
  kata_sandi_hash VARCHAR(255) NOT NULL,
  peran           VARCHAR(10)  NOT NULL CHECK (peran IN ('waiter','barista','owner')),
  aktif           BOOLEAN      NOT NULL DEFAULT TRUE
);

CREATE TABLE pesanan (
  id_pesanan    SERIAL PRIMARY KEY,
  kode_pesanan  VARCHAR(12)   NOT NULL UNIQUE,
  id_pengguna   INT REFERENCES pengguna (id_pengguna),
  sumber        VARCHAR(10)   NOT NULL CHECK (sumber IN ('waiter','mandiri')),
  jenis_pesanan VARCHAR(10)   NOT NULL CHECK (jenis_pesanan IN ('dine-in','takeaway','delivery')),
  nomor_meja    VARCHAR(10),
  platform      VARCHAR(12)   CHECK (platform IN ('ShopeeFood','GoFood','GrabFood')),
  status        VARCHAR(20)   NOT NULL CHECK (status IN ('menunggu pembayaran','menunggu','diproses','selesai','dibatalkan')),
  total         NUMERIC(12,2) NOT NULL CHECK (total >= 0),
  waktu_dibuat  TIMESTAMP     NOT NULL
);
CREATE INDEX idx_pesanan_waktu  ON pesanan (waktu_dibuat);
CREATE INDEX idx_pesanan_status ON pesanan (status);

CREATE TABLE detail_pesanan (
  id_detail    SERIAL PRIMARY KEY,
  id_pesanan   INT NOT NULL REFERENCES pesanan (id_pesanan) ON DELETE CASCADE,
  id_menu      INT NOT NULL REFERENCES menu (id_menu),
  jumlah       INT NOT NULL CHECK (jumlah >= 1),
  harga_satuan NUMERIC(12,2) NOT NULL CHECK (harga_satuan >= 0),
  subtotal     NUMERIC(12,2) NOT NULL CHECK (subtotal >= 0)
);

CREATE TABLE pembayaran (
  id_pembayaran         SERIAL PRIMARY KEY,
  id_pesanan            INT NOT NULL UNIQUE REFERENCES pesanan (id_pesanan) ON DELETE CASCADE,
  id_pengguna           INT REFERENCES pengguna (id_pengguna),
  metode                VARCHAR(10)   NOT NULL CHECK (metode IN ('tunai','transfer','QRIS','platform')),
  jumlah_tagihan        NUMERIC(12,2) NOT NULL CHECK (jumlah_tagihan >= 0),
  uang_diterima         NUMERIC(12,2),
  kembalian             NUMERIC(12,2),
  status                VARCHAR(20)   NOT NULL CHECK (status IN ('belum dikonfirmasi','lunas')),
  waktu_lunas           TIMESTAMP,
  batas_waktu_qris      TIMESTAMP,
  id_transaksi_penyedia VARCHAR(64)   UNIQUE,
  CONSTRAINT ck_tunai_cukup CHECK (uang_diterima IS NULL OR uang_diterima >= jumlah_tagihan)
);

CREATE TABLE bahan_baku (
  id_bahan      SERIAL PRIMARY KEY,
  nama_bahan    VARCHAR(100)  NOT NULL,
  satuan        VARCHAR(20)   NOT NULL,
  stok          NUMERIC(12,3) NOT NULL,
  batas_minimum NUMERIC(12,3) NOT NULL
);

CREATE TABLE pengeluaran (
  id_pengeluaran SERIAL PRIMARY KEY,
  id_pengguna    INT NOT NULL REFERENCES pengguna (id_pengguna),
  tanggal        DATE NOT NULL,
  kategori       VARCHAR(12)   NOT NULL CHECK (kategori IN ('bahan baku','operasional','lainnya')),
  keterangan     VARCHAR(255),
  nominal        NUMERIC(12,2) NOT NULL CHECK (nominal >= 0)
);
CREATE INDEX idx_pengeluaran_tanggal ON pengeluaran (tanggal);

CREATE TABLE pembelian_bahan (
  id_pembelian   SERIAL PRIMARY KEY,
  id_pengeluaran INT NOT NULL REFERENCES pengeluaran (id_pengeluaran) ON DELETE CASCADE,
  id_bahan       INT NOT NULL REFERENCES bahan_baku (id_bahan),
  jumlah         NUMERIC(10,2) NOT NULL CHECK (jumlah > 0)
);

-- Resep: takaran bahan baku untuk 1 porsi menu. Dipakai untuk mengurangi stok otomatis saat pesanan masuk antrean.
CREATE TABLE resep_menu (
  id_resep SERIAL PRIMARY KEY,
  id_menu  INT NOT NULL REFERENCES menu (id_menu) ON DELETE CASCADE,
  id_bahan INT NOT NULL REFERENCES bahan_baku (id_bahan),
  takaran  NUMERIC(10,3) NOT NULL CHECK (takaran > 0),
  untuk_bawa BOOLEAN NOT NULL DEFAULT FALSE, -- TRUE = kemasan (cup, tutup, pipet, box): hanya dipakai pesanan takeaway dan delivery
  CONSTRAINT uq_resep_menu_bahan UNIQUE (id_menu, id_bahan)
);

-- Kemasan per PESANAN bawa pulang (mis. 1 kantong plastik untuk setiap pesanan takeaway/delivery, berapa pun itemnya).
CREATE TABLE kemasan_pesanan (
  id_kemasan_pesanan SERIAL PRIMARY KEY,
  id_bahan INT NOT NULL UNIQUE REFERENCES bahan_baku (id_bahan),
  jumlah   NUMERIC(10,3) NOT NULL CHECK (jumlah > 0)
);

-- Riwayat perubahan stok. jumlah positif = stok bertambah, negatif = berkurang.
CREATE TABLE mutasi_stok (
  id_mutasi     SERIAL PRIMARY KEY,
  id_bahan      INT NOT NULL REFERENCES bahan_baku (id_bahan),
  id_pesanan    INT REFERENCES pesanan (id_pesanan) ON DELETE SET NULL,
  jenis         VARCHAR(15)   NOT NULL CHECK (jenis IN ('pembelian','pesanan','pembatalan','ubah pesanan','koreksi')),
  jumlah        NUMERIC(12,3) NOT NULL,
  stok_setelah  NUMERIC(12,3) NOT NULL,
  keterangan    VARCHAR(255),
  waktu         TIMESTAMP     NOT NULL
);
CREATE INDEX idx_mutasi_bahan   ON mutasi_stok (id_bahan, waktu);
CREATE INDEX idx_mutasi_pesanan ON mutasi_stok (id_pesanan);
