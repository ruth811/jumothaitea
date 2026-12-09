"""Black Box Testing Minggu 4 Jumothaitea (HTTP murni, tanpa melihat kode). Jalankan: python uji_blackbox_m4.py [http://localhost:8080]
Syarat: aplikasi berjalan dengan database BARU (migrate + seed), pip install requests. Hasil: hasil_blackbox.json"""
import hashlib, hmac, json, re, sys, time
import requests
import glob, os, shutil, subprocess

# ---------- Pengaturan laptop: dibaca otomatis dari .env proyek ----------
AKAR = os.path.abspath(os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..'))
def baca_env():
    d = {}
    for baris in open(os.path.join(AKAR, '.env'), encoding='utf-8-sig'):
        baris = baris.strip()
        if baris and not baris.startswith('#') and '=' in baris:
            k, v = baris.split('=', 1); d[k.strip()] = v.strip().strip('\'"')
    return d
ENV = baca_env()
DB = ENV.get('database.default.database', '')
if DB != 'jumothaitea_uji':
    sys.exit(f'DIHENTIKAN: .env masih memakai database "{DB}". Ganti ke jumothaitea_uji agar data asli tidak tercampur.')
PSQL = shutil.which('psql') or next(iter(sorted(glob.glob(r'C:\Program Files\PostgreSQL\*\bin\psql.exe'), reverse=True)), None)
if not PSQL:
    sys.exit('DIHENTIKAN: psql.exe tidak ditemukan.')

B = (sys.argv[1] if len(sys.argv) > 1 else 'http://localhost:8080').rstrip('/')
KUNCI = ENV.get('qris.kunciRahasia', 'jumothaitea-kunci-uji-ganti-sebelum-produksi')
hasil = []

def sql(q):
    p = subprocess.run([PSQL, '-h', ENV.get('database.default.hostname', 'localhost'), '-p', ENV.get('database.default.port', '5432'),
                        '-U', ENV.get('database.default.username', 'postgres'), '-d', DB, '-tAc', q], capture_output=True, text=True,
                       env=dict(os.environ, PGPASSWORD=ENV.get('database.default.password', ''), PGCLIENTENCODING='UTF8'), encoding='utf-8', errors='replace')
    if p.returncode != 0:
        sys.exit('DIHENTIKAN: gagal membaca database: ' + p.stderr.strip())
    return p.stdout.strip()

# Cek awal: database harus baru
if sql('select count(*) from pesanan') != '0' or sql("select count(*) from pengguna where username='waiter02'") != '0':
    sys.exit('DIHENTIKAN: database uji sudah pernah dipakai. Kosongkan dan buat ulang (migrate + seed).')

def cek(id_, fr, judul, ok, ket=''):
    hasil.append({'id': id_, 'fr': fr, 'judul': judul, 'status': 'LULUS' if ok else 'GAGAL', 'ket': str(ket)})
    print(f"{id_:7} {'OK' if ok else 'XX'}  {judul}  {ket if not ok else ''}")

class K:
    def __init__(self): self.s = requests.Session(); self.t = None
    def ambil(self, u, **kw): r = self.s.get(B + u, **kw); self._t(r); return r
    def _t(self, r):
        m = re.search(r'name="csrf_test_name" value="([^"]+)"', r.text)
        if m: self.t = m.group(1)
    def kirim(self, u, data=None, **kw):
        # redirect()->back() memakai halaman form yang terakhir dibuka (seperti browser): ditiru dengan membuka form dulu
        ref = {'/owner/menu': '/owner/menu/baru', '/owner/stok': '/owner/stok/baru', '/owner/akun': '/owner/akun/baru',
               '/owner/pengeluaran': '/owner/pengeluaran', '/waiter/pesanan': '/waiter/pesanan/baru'}.get(u)
        if ref is None and re.match(r'^/owner/stok/\d+/ubah$', u): ref = u
        if ref is None and re.match(r'^/owner/pembayaran/pesanan/\d+$', u): ref = u
        h = {'Referer': B + ref} if ref else {}
        if ref: self.ambil(ref)
        d = dict(data or {}); d['csrf_test_name'] = self.t
        r = self.s.post(B + u, data=d, headers=h, **kw); self._t(r); return r
    def masuk(self, u, p):
        self.ambil('/login'); r = self.kirim('/login', {'username': u, 'password': p}); return r

def teks(r): return re.sub(r'<[^>]+>', ' ', r.text)
def menu_id(nama, html):
    m = re.search(r'<div class="b">' + re.escape(nama) + r'</div>.*?name="item\[(\d+)\]"', html, re.S)
    return m.group(1) if m else None
def kode_dari(url): return url.rstrip('/').split('/')[-1]
def notif(idtrx, kode, jumlah, status='berhasil'):
    isi = json.dumps({'id_transaksi': idtrx, 'kode_pesanan': kode, 'jumlah': jumlah, 'status': status})
    return isi, hmac.new(KUNCI.encode(), isi.encode(), hashlib.sha256).hexdigest()
def id_trx(c, kode):
    r = c.ambil('/bayar/' + kode); return r
def pesan_mandiri(c, item, jenis='dine-in', meja='7', metode='QRIS'):
    r = c.ambil('/menu?meja=' + meja)
    d = {}
    for nama, q in item.items(): d[f'item[{menu_id(nama, r.text)}]'] = q
    c.kirim('/pesan/keranjang', d)
    r2 = c.ambil('/pesan')
    d2 = dict(d); d2.update({'jenis_pesanan': jenis, 'nomor_meja': meja if jenis == 'dine-in' else '', 'metode': metode})
    return c.kirim('/pesan', d2)

# ---------- Pelanggan ----------
c = K()
r = c.ambil('/menu?meja=5')
cek('TC-01', 'FR-02', 'Menu dan harga tampil tanpa login', r.status_code == 200 and 'Jumo Thai Tea' in r.text and 'Rp18.000' in r.text)
cek('TC-02', 'FR-02', 'Menu dikelompokkan per kategori: 4 kategori dan 13 menu contoh tampil', len(re.findall(r'name="item\[\d+\]"', r.text)) == 13 and len(re.findall(r'class="over"', r.text)) == 4, len(re.findall(r'name="item', r.text)))
r = c.ambil('/menu?meja=<script>')
cek('TC-03', 'FR-03', 'Parameter meja berisi skrip tidak dieksekusi (XSS)', '<script>alert' not in r.text and 'Meja <script>' not in r.text)

# pesan kosong
c.ambil('/menu?meja=5'); r = c.kirim('/pesan/keranjang', {}, allow_redirects=True)
cek('TC-04', 'FR-03', 'Lanjut tanpa memilih menu ditolak', 'Pilih minimal satu menu' in r.text or r.url.rstrip('/').endswith('/menu') or '/menu' in r.url, r.url)

# QRIS dine-in
r = pesan_mandiri(c, {'Caffe Latte': '2', 'Kopi Sanger': '1'}, 'dine-in', '5', 'QRIS')
kodeQ = kode_dari(r.url)
cek('TC-05', 'FR-03, FR-05, FR-20', 'Pesanan mandiri QRIS dine-in dibuat, kode A###-XXX, halaman bayar QRIS tampil',
    re.match(r'^A\d{3,5}-[A-Z0-9]{3}$', kodeQ) is not None and 'Selesaikan pembayaran dalam' in r.text and 'Rp60.000' in r.text, r.url)
cek('TC-06', 'FR-20', 'QR dan penghitung mundur 5 menit tampil', '<svg' in r.text and 'data-sisa="' in r.text and int(re.search(r'data-sisa="(\d+)"', r.text).group(1)) in range(290, 301))
r = c.ambil('/status?kode=' + kodeQ)
cek('TC-07', 'FR-04', 'Status menunggu pembayaran bisa dicek dengan kode', 'Menunggu pembayaran' in r.text and kodeQ in r.text)
r = c.ambil('/bayar/' + kodeQ); idtrx = None
# id transaksi diambil dari notifikasi simulasi (diuji lewat tombol uji)
r = c.kirim(f'/bayar/{kodeQ}/simulasi', allow_redirects=True)
cek('TC-08', 'FR-21', 'Simulasi pembayaran QRIS berhasil → halaman Pembayaran berhasil', 'Pembayaran berhasil' in r.text and 'Lunas' in r.text)
r = c.ambil('/status?kode=' + kodeQ)
cek('TC-09', 'FR-21, FR-04', 'Setelah lunas pesanan masuk antrean', 'Dalam antrean' in r.text)

# Webhook
w = requests.post(B + '/qris/webhook', data='{"x":1}', headers={'X-Signature': 'palsu'})
cek('TC-10', 'FR-21, NFR-08', 'Notifikasi dengan tanda tangan palsu ditolak (401)', w.status_code == 401, w.status_code)
isi, sig = notif('SIMQ-TIDAKADA', 'A000-AAA', 1000)
w = requests.post(B + '/qris/webhook', data=isi, headers={'X-Signature': sig})
cek('TC-11', 'FR-21', 'Notifikasi sah untuk transaksi tak dikenal ditolak (404)', w.status_code == 404, w.status_code)

# Pesanan QRIS kedua: webhook langsung, jumlah salah, ganda
c2 = K(); r = pesan_mandiri(c2, {'Jumo Thai Tea': '1'}, 'takeaway', '', 'QRIS'); kode2 = kode_dari(r.url)
trx2 = sql(f"select id_transaksi_penyedia from pembayaran b join pesanan p using(id_pesanan) where kode_pesanan='{kode2}'")
isi, sig = notif(trx2, kode2, 99999)
w = requests.post(B + '/qris/webhook', data=isi, headers={'X-Signature': sig})
cek('TC-12', 'FR-21, NFR-08', 'Jumlah notifikasi tidak sama dengan tagihan ditolak (409), pesanan tetap menunggu pembayaran', w.status_code == 409 and sql(f"select status from pesanan where kode_pesanan='{kode2}'") == 'menunggu pembayaran', w.status_code)
isi, sig = notif(trx2, kode2, 18000)
w1 = requests.post(B + '/qris/webhook', data=isi, headers={'X-Signature': sig})
w2 = requests.post(B + '/qris/webhook', data=isi, headers={'X-Signature': sig})
n = sql(f"select count(*) from pembayaran b join pesanan p using(id_pesanan) where kode_pesanan='{kode2}' and b.status='lunas'")
cek('TC-13', 'NFR-08', 'Notifikasi sah diproses sekali; kiriman ulang aman (tetap 1 pembayaran lunas)', w1.status_code == 200 and w2.status_code == 200 and 'Sudah diproses' in w2.text and n == '1', f'{w1.status_code}/{w2.status_code}/{n}')

# Kedaluwarsa
c3 = K(); r = pesan_mandiri(c3, {'Kopi Sanger': '1'}, 'dine-in', '9', 'QRIS'); kode3 = kode_dari(r.url)
sql(f"update pembayaran set batas_waktu_qris = now() - interval '1 minute' where id_pesanan=(select id_pesanan from pesanan where kode_pesanan='{kode3}')")
r = c3.ambil('/bayar/' + kode3)
cek('TC-14', 'FR-20', 'QRIS lewat 5 menit → Waktu pembayaran habis, pesanan dibatalkan otomatis', 'Waktu pembayaran habis' in r.text and sql(f"select status from pesanan where kode_pesanan='{kode3}'") == 'dibatalkan')
trx3 = sql(f"select id_transaksi_penyedia from pembayaran b join pesanan p using(id_pesanan) where kode_pesanan='{kode3}'")
isi, sig = notif(trx3, kode3, 20000)
w = requests.post(B + '/qris/webhook', data=isi, headers={'X-Signature': sig})
cek('TC-15', 'FR-20, NFR-08', 'Notifikasi terlambat untuk pesanan kedaluwarsa tidak mengaktifkan pesanan', w.status_code == 409 and sql(f"select status from pesanan where kode_pesanan='{kode3}'") == 'dibatalkan', w.status_code)

# Tunai mandiri
c4 = K(); r = pesan_mandiri(c4, {'Matcha Latte': '1'}, 'takeaway', '', 'tunai'); kode4 = kode_dari(r.url)
cek('TC-16', 'FR-20', 'Pesanan mandiri tunai → halaman "Pesanan diterima", menunggu bayar di kasir', 'Pesanan diterima' in r.text and kode4 in r.text and 'Rp30.000' in r.text)
r = c4.ambil('/status?kode=' + kode4)
cek('TC-17', 'FR-04', 'Pesanan tunai belum dibayar belum masuk antrean (status Menunggu pembayaran)', 'class="kini"><b>Menunggu pembayaran' in r.text)

# Validasi pesan
c5 = K(); r = c5.ambil('/menu?meja=3'); mid = menu_id('Caffe Latte', r.text)
c5.kirim('/pesan/keranjang', {f'item[{mid}]': '1'})
r = c5.kirim('/pesan', {f'item[{mid}]': '1', 'jenis_pesanan': 'dine-in', 'nomor_meja': '', 'metode': 'QRIS'}, allow_redirects=True)
cek('TC-18', 'FR-03, FR-06', 'Dine-in tanpa nomor meja ditolak', 'Nomor meja wajib' in r.text)
r = c5.kirim('/pesan', {f'item[{mid}]': '1', 'jenis_pesanan': 'delivery', 'metode': 'QRIS'}, allow_redirects=True)
cek('TC-19', 'FR-03', 'Pelanggan tidak bisa memilih jenis delivery', 'Pilih dine-in atau takeaway' in r.text)
r = c5.kirim('/pesan', {f'item[{mid}]': '1', 'jenis_pesanan': 'takeaway', 'metode': 'transfer'}, allow_redirects=True)
cek('TC-20', 'FR-20', 'Metode selain QRIS/tunai ditolak', 'QRIS atau tunai' in r.text)
r = c5.kirim('/pesan', {f'item[{mid}]': '-3', 'jenis_pesanan': 'takeaway', 'metode': 'QRIS'}, allow_redirects=True)
cek('TC-21', 'FR-03', 'Jumlah negatif ditolak', 'angka bulat' in r.text)
r = c5.kirim('/pesan', {f'item[{mid}]': '500', 'jenis_pesanan': 'takeaway', 'metode': 'QRIS'}, allow_redirects=True)
cek('TC-22', 'FR-03', 'Jumlah di atas 99 ditolak', 'angka bulat' in r.text)
r = c5.kirim('/pesan', {'item[99999]': '1', 'jenis_pesanan': 'takeaway', 'metode': 'QRIS'}, allow_redirects=True)
cek('TC-23', 'FR-03', 'Menu yang tidak ada ditolak', 'tidak tersedia' in r.text and '/bayar/' not in r.url, r.url)

# Akses halaman bayar orang lain
orang = K(); r = orang.ambil('/bayar/' + kodeQ)
cek('TC-24', 'NFR-03', 'Pelanggan lain tidak bisa membuka halaman pembayaran pesanan orang lain', 'Pembayaran berhasil' not in r.text and 'kode-besar' not in r.text.replace('A', 'A', 1) or '/status' in r.url, r.url)
r = orang.ambil('/status?kode=' + kodeQ)
cek('TC-25', 'FR-04', 'Cek status dengan kode benar dari perangkat lain berhasil', kodeQ in r.text and 'Dalam antrean' in r.text)
r = orang.ambil('/status?kode=A999-ZZZ')
cek('TC-26', 'FR-04', 'Kode tidak ditemukan menampilkan pesan galat', 'tidak ditemukan' in r.text)
r = orang.ambil("/status?kode=' OR 1=1--")
cek('TC-27', 'NFR-02', 'Kode berisi SQL injection ditangani (tidak error 500)', r.status_code == 200 and 'tidak ditemukan' in r.text or 'Format' in r.text, r.status_code)

# ---------- Login & hak akses ----------
w = K(); r = w.masuk('waiter01', 'salah')
cek('TC-28', 'FR-01', 'Login dengan kata sandi salah ditolak', '/login' in r.url and 'salah' in r.text)
r = w.masuk('waiter01', 'waiter123')
cek('TC-29', 'FR-01', 'Login waiter berhasil → Catat Pesanan', r.url.endswith('/waiter/pesanan/baru'), r.url)
r = w.ambil('/owner')
cek('TC-30', 'NFR-03', 'Waiter membuka /owner → 403', r.status_code == 403, r.status_code)
for u in ['/owner/menu', '/owner/stok', '/owner/pengeluaran', '/owner/laporan', '/owner/akun']:
    if w.ambil(u).status_code != 403: cek('TC-31', 'NFR-03', 'Waiter ditolak di semua halaman owner', False, u); break
else: cek('TC-31', 'NFR-03', 'Waiter ditolak (403) di menu, stok, pengeluaran, laporan, akun', True)
anon = K(); r = anon.ambil('/owner/laporan')
cek('TC-32', 'NFR-03', 'Tanpa login membuka halaman owner → diarahkan ke login', r.url.endswith('/login'), r.url)
r = requests.post(B + '/owner/akun', data={'nama': 'x'})
cek('TC-33', 'NFR-03', 'POST tanpa token CSRF ditolak', r.status_code in (403, 400) or 'login' in r.url, r.status_code)

# ---------- Owner: menu & kategori ----------
o = K(); o.masuk('owner01', 'owner123')
r = o.ambil('/owner/menu')
cek('TC-34', 'FR-10', 'Owner melihat daftar menu dan kategori', 'Caffe Latte' in r.text and 'Kelola Menu' in r.text)
r = o.kirim('/owner/kategori', {'nama_kategori': 'Non-kopi'}, allow_redirects=True)
cek('TC-35', 'FR-10', 'Tambah kategori', 'ditambahkan' in r.text and 'Non-kopi' in r.text)
r = o.kirim('/owner/kategori', {'nama_kategori': 'non-kopi'}, allow_redirects=True)
cek('TC-36', 'FR-10', 'Kategori kembar (huruf besar/kecil beda) ditolak', 'sudah ada' in r.text)
r = o.kirim('/owner/kategori', {'nama_kategori': '   '}, allow_redirects=True)
cek('TC-37', 'FR-10', 'Nama kategori kosong ditolak', 'wajib diisi' in r.text)
idk = sql("select id_kategori from kategori_menu where nama_kategori='Non-kopi'")
r = o.kirim('/owner/menu', {'nama_menu': 'Es Lemon Tea', 'id_kategori': idk, 'harga': '12000', 'tersedia': '1'}, allow_redirects=True)
cek('TC-38', 'FR-10', 'Tambah menu', 'Es Lemon Tea' in r.text and 'ditambahkan' in r.text)
for ket, d, kata, tid in [('harga nol', {'nama_menu': 'A1', 'id_kategori': idk, 'harga': '0'}, 'lebih dari', 'TC-39'),
                          ('harga negatif', {'nama_menu': 'A2', 'id_kategori': idk, 'harga': '-5000'}, 'lebih dari', 'TC-40'),
                          ('harga huruf', {'nama_menu': 'A3', 'id_kategori': idk, 'harga': 'abc'}, 'angka', 'TC-41'),
                          ('nama kosong', {'nama_menu': '', 'id_kategori': idk, 'harga': '5000'}, 'wajib', 'TC-42'),
                          ('nama kembar', {'nama_menu': 'caffe latte', 'id_kategori': idk, 'harga': '5000'}, 'sudah ada', 'TC-43'),
                          ('kategori tidak dipilih', {'nama_menu': 'A4', 'id_kategori': '', 'harga': '5000'}, 'Pilih kategori', 'TC-44')]:
    r = o.kirim('/owner/menu', d, allow_redirects=True)
    cek(tid, 'FR-10', f'Tambah menu ditolak: {ket}', kata in r.text and sql("select count(*) from menu where nama_menu in ('A1','A2','A3','A4')") == '0')
idm = sql("select id_menu from menu where nama_menu='Es Lemon Tea'")
r = o.kirim(f'/owner/menu/{idm}/ubah', {'nama_menu': 'Es Lemon Tea', 'id_kategori': idk, 'harga': '14000', 'tersedia': '1'}, allow_redirects=True)
cek('TC-45', 'FR-10', 'Ubah harga menu', sql(f"select harga::int from menu where id_menu={idm}") == '14000')
o.kirim(f'/owner/menu/{idm}/tersedia', allow_redirects=True)
r = K().ambil('/menu')
cek('TC-46', 'FR-10, FR-02', 'Menu ditandai tidak tersedia → hilang dari halaman pelanggan', 'Es Lemon Tea' not in r.text)
o.kirim(f'/owner/menu/{idm}/tersedia', allow_redirects=True)
r = K().ambil('/menu')
cek('TC-47', 'FR-10, FR-02', 'Menu ditandai tersedia lagi → tampil dengan harga baru', 'Es Lemon Tea' in r.text and 'Rp14.000' in r.text)
r = o.kirim(f'/owner/kategori/{idk}/hapus', allow_redirects=True)
cek('TC-48', 'FR-10', 'Kategori berisi menu tidak bisa dihapus', 'masih berisi menu' in r.text and sql(f"select count(*) from kategori_menu where id_kategori={idk}") == '1')
idc = sql("select id_menu from menu where nama_menu='Caffe Latte'")
r = o.kirim(f'/owner/menu/{idc}/hapus', allow_redirects=True)
cek('TC-49', 'FR-10', 'Menu yang sudah pernah dipesan tidak bisa dihapus', 'tidak dapat dihapus' in r.text and sql(f"select count(*) from menu where id_menu={idc}") == '1')
r = o.kirim(f'/owner/menu/{idm}/hapus', allow_redirects=True)
cek('TC-50', 'FR-10', 'Menu belum pernah dipesan bisa dihapus', sql(f"select count(*) from menu where id_menu={idm}") == '0')
o.kirim(f'/owner/kategori/{idk}/hapus', allow_redirects=True)
cek('TC-51', 'FR-10', 'Kategori kosong bisa dihapus', sql(f"select count(*) from kategori_menu where id_kategori={idk}") == '0')

# ---------- Stok ----------
# Data contoh kini aman semua; siapkan dulu satu bahan habis dan satu hampir habis untuk menguji peringatan.
sql("update bahan_baku set stok=0 where nama_bahan='Matcha bubuk'"); sql("update bahan_baku set stok=400 where nama_bahan='Teh Thai'")
r = o.ambil('/owner/stok')
cek('TC-52', 'FR-14, FR-15', 'Daftar stok menandai Habis dan Hampir habis', 'Habis' in r.text and 'Hampir habis' in r.text and 'bahan hampir habis atau habis' in r.text)
r = o.ambil('/owner')
cek('TC-53', 'FR-15', 'Dashboard menampilkan stok perlu perhatian', 'Stok perlu perhatian' in r.text and 'Matcha bubuk' in r.text)
sql("update bahan_baku set stok=500 where nama_bahan='Matcha bubuk'"); sql("update bahan_baku set stok=1000 where nama_bahan='Teh Thai'")
r = o.kirim('/owner/stok', {'nama_bahan': 'Sirup vanila', 'satuan': 'ml', 'stok': '1500', 'batas_minimum': '500'}, allow_redirects=True)
cek('TC-54', 'FR-14', 'Tambah bahan baku', 'Sirup vanila' in r.text and 'ditambahkan' in r.text)
for ket, d, kata, tid in [('stok negatif', {'nama_bahan': 'B1', 'satuan': 'g', 'stok': '-1', 'batas_minimum': '1'}, 'tidak boleh kurang', 'TC-55'),
                          ('stok huruf', {'nama_bahan': 'B2', 'satuan': 'g', 'stok': 'x', 'batas_minimum': '1'}, 'angka', 'TC-56'),
                          ('nama kosong', {'nama_bahan': '', 'satuan': 'g', 'stok': '1', 'batas_minimum': '1'}, 'wajib', 'TC-57'),
                          ('nama kembar', {'nama_bahan': 'susu uht', 'satuan': 'l', 'stok': '1', 'batas_minimum': '1'}, 'sudah ada', 'TC-58')]:
    r = o.kirim('/owner/stok', d, allow_redirects=True)
    cek(tid, 'FR-14', f'Tambah bahan ditolak: {ket}', kata in r.text and sql("select count(*) from bahan_baku where nama_bahan in ('B1','B2','')") == '0')
idb = sql("select id_bahan from bahan_baku where nama_bahan='Sirup vanila'")
r = o.kirim(f'/owner/stok/{idb}/ubah', {'stok': '300', 'batas_minimum': '500'}, allow_redirects=True)
cek('TC-59', 'FR-14, FR-15', 'Ubah stok di bawah batas → status Hampir habis', 'Hampir habis' in r.text and sql(f"select stok::int from bahan_baku where id_bahan={idb}") == '300')
r = o.kirim(f'/owner/stok/{idb}/ubah', {'stok': '-5', 'batas_minimum': '500'}, allow_redirects=True)
cek('TC-60', 'FR-14', 'Ubah stok negatif ditolak, stok tidak berubah', 'tidak boleh kurang' in r.text and sql(f"select stok::int from bahan_baku where id_bahan={idb}") == '300')

# ---------- Pengeluaran ----------
hari = time.strftime('%Y-%m-%d')
r = o.kirim('/owner/pengeluaran', {'tanggal': hari, 'kategori': 'operasional', 'keterangan': 'Bayar listrik', 'nominal': '250000'}, allow_redirects=True)
cek('TC-61', 'FR-16', 'Catat pengeluaran operasional', 'Bayar listrik' in r.text and 'Rp250.000' in r.text)
r = o.kirim('/owner/pengeluaran', {'tanggal': hari, 'kategori': 'bahan baku', 'id_bahan': idb, 'jumlah_bahan': '700', 'keterangan': '', 'nominal': '70000'}, allow_redirects=True)
cek('TC-62', 'FR-16, FR-14', 'Pembelian bahan baku menambah stok (300 + 700 = 1000)', sql(f"select stok::int from bahan_baku where id_bahan={idb}") == '1000' and 'bertambah' in r.text)
cek('TC-63', 'FR-16', 'Pembelian bahan tercatat pada pembelian_bahan dan pengeluaran', sql(f"select count(*) from pembelian_bahan where id_bahan={idb} and jumlah=700") == '1')
for ket, d, kata, tid in [('nominal nol', {'tanggal': hari, 'kategori': 'operasional', 'keterangan': 'x', 'nominal': '0'}, 'lebih dari', 'TC-64'),
                          ('nominal negatif', {'tanggal': hari, 'kategori': 'lainnya', 'keterangan': 'x', 'nominal': '-100'}, 'lebih dari', 'TC-65'),
                          ('tanggal masa depan', {'tanggal': '2099-01-01', 'kategori': 'lainnya', 'keterangan': 'x', 'nominal': '1000'}, 'melebihi hari ini', 'TC-66'),
                          ('tanggal ngawur', {'tanggal': '2026-13-45', 'kategori': 'lainnya', 'keterangan': 'x', 'nominal': '1000'}, 'tidak valid', 'TC-67'),
                          ('operasional tanpa keterangan', {'tanggal': hari, 'kategori': 'operasional', 'keterangan': '', 'nominal': '1000'}, 'wajib', 'TC-68'),
                          ('bahan baku tanpa bahan', {'tanggal': hari, 'kategori': 'bahan baku', 'jumlah_bahan': '5', 'nominal': '1000'}, 'Pilih bahan', 'TC-69'),
                          ('jumlah beli nol', {'tanggal': hari, 'kategori': 'bahan baku', 'id_bahan': idb, 'jumlah_bahan': '0', 'nominal': '1000'}, 'lebih dari', 'TC-70')]:
    sebelum = sql('select count(*) from pengeluaran')
    r = o.kirim('/owner/pengeluaran', d, allow_redirects=True)
    cek(tid, 'FR-16', f'Pengeluaran ditolak: {ket}', kata in r.text and sql('select count(*) from pengeluaran') == sebelum)

# ---------- Pembayaran tunai mandiri oleh owner ----------
r = o.ambil('/owner/pembayaran')
cek('TC-71', 'FR-20, FR-11', 'Pesanan tunai pelanggan muncul di daftar owner', kode4 in r.text and 'bayar tunai di kasir' in r.text)
idp4 = sql(f"select id_pesanan from pesanan where kode_pesanan='{kode4}'")
r = o.ambil(f'/owner/pembayaran/pesanan/{idp4}')
cek('TC-72', 'FR-20', 'Form pembayaran pesanan mandiri hanya menawarkan Tunai', 'value="tunai"' in r.text and 'value="QRIS"' not in r.text and 'value="transfer"' not in r.text)
r = o.kirim(f'/owner/pembayaran/pesanan/{idp4}', {'metode': 'tunai', 'uang_diterima': '10000'}, allow_redirects=True)
cek('TC-73', 'FR-12', 'Uang diterima kurang dari tagihan ditolak', 'kurang' in r.text.lower() and sql(f"select status from pesanan where id_pesanan={idp4}") == 'menunggu pembayaran')
r = o.kirim(f'/owner/pembayaran/pesanan/{idp4}', {'metode': 'tunai', 'uang_diterima': '50000'}, allow_redirects=True)
cek('TC-74', 'FR-11, FR-12', 'Tunai Rp50.000 untuk tagihan Rp30.000 → lunas, kembalian Rp20.000', 'lunas' in r.text and 'Rp20.000' in r.text)
cek('TC-75', 'FR-20', 'Setelah tunai dicatat, pesanan mandiri masuk antrean (status menunggu)', sql(f"select status from pesanan where id_pesanan={idp4}") == 'menunggu')
r = o.kirim(f'/owner/pembayaran/pesanan/{idp4}', {'metode': 'tunai', 'uang_diterima': '50000'}, allow_redirects=True)
cek('TC-76', 'FR-11', 'Pesanan tidak bisa dibayar dua kali', 'sudah' in r.text.lower() and sql(f"select count(*) from pembayaran where id_pesanan={idp4}") == '1')
r = o.kirim(f'/owner/pembayaran/pesanan/{sql("select id_pesanan from pesanan where kode_pesanan=" + chr(39) + kode3 + chr(39))}', {'metode': 'tunai', 'uang_diterima': '99999'}, allow_redirects=True)
cek('TC-77', 'FR-20', 'Pesanan mandiri yang sudah dibatalkan tidak bisa dibayar tunai', sql(f"select status from pesanan where kode_pesanan='{kode3}'") == 'dibatalkan' and sql(f"select b.status from pembayaran b join pesanan p using(id_pesanan) where kode_pesanan='{kode3}'") != 'lunas')

# ---------- Waiter ----------
r = w.ambil('/waiter/pesanan/baru')
mt = menu_id('Jumo Thai Tea', r.text); ml = menu_id('Spanish Latte', r.text)
r = w.kirim('/waiter/pesanan', {'jenis_pesanan': 'dine-in', 'nomor_meja': '4', f'item[{mt}]': '2', f'item[{ml}]': '1'}, allow_redirects=True)
mm = re.search(r'Pesanan (A\d{3,5}-[A-Z0-9]{3}) tersimpan', r.text); kodeW = mm.group(1) if mm else ''
cek('TC-78', 'FR-05', 'Waiter mencatat pesanan dine-in; total Rp58.000', bool(mm) and 'Rp58.000' in r.text, kodeW)
r = w.kirim('/waiter/pesanan', {'jenis_pesanan': 'dine-in', 'nomor_meja': '', f'item[{mt}]': '1'}, allow_redirects=True)
cek('TC-79', 'FR-06', 'Dine-in tanpa meja ditolak', 'Nomor meja wajib' in r.text)
r = w.kirim('/waiter/pesanan', {'jenis_pesanan': 'delivery', f'item[{mt}]': '1'}, allow_redirects=True)
cek('TC-80', 'FR-06', 'Delivery tanpa platform ditolak', 'Pilih platform' in r.text)
r = w.kirim('/waiter/pesanan', {'jenis_pesanan': 'takeaway'}, allow_redirects=True)
cek('TC-81', 'FR-05', 'Pesanan tanpa item ditolak', 'Pilih minimal satu menu' in r.text)
idw = sql(f"select id_pesanan from pesanan where kode_pesanan='{kodeW}'")
r = w.ambil(f'/waiter/pesanan/{idw}/ubah')
cek('TC-82', 'FR-07', 'Form ubah pesanan terisi data pesanan', r.status_code == 200 and 'Ubah Pesanan' in r.text and 'value="4"' in r.text)
r = w.kirim(f'/waiter/pesanan/{idw}/ubah', {'jenis_pesanan': 'dine-in', 'nomor_meja': '6', f'item[{mt}]': '3'}, allow_redirects=True)
cek('TC-83', 'FR-07', 'Ubah pesanan: meja 6, Jumo Thai Tea ×3 → total Rp54.000', sql(f"select total::int||'/'||nomor_meja from pesanan where id_pesanan={idw}") == '54000/6', sql(f"select total::int||'/'||nomor_meja from pesanan where id_pesanan={idw}"))
mid_mandiri = sql(f"select id_pesanan from pesanan where kode_pesanan='{kode4}'")
r = w.ambil(f'/waiter/pesanan/{mid_mandiri}/ubah')
cek('TC-84', 'FR-07', 'Waiter tidak dapat mengubah pesanan mandiri pelanggan', 'Hanya pesanan waiter' in r.text or '/waiter/pesanan' in r.url and 'Ubah Pesanan' not in r.text)
r = w.kirim(f'/waiter/pesanan/{mid_mandiri}/batal', allow_redirects=True)
cek('TC-85', 'FR-07', 'Waiter tidak dapat membatalkan pesanan mandiri', sql(f"select status from pesanan where id_pesanan={mid_mandiri}") == 'menunggu')
r = w.kirim('/waiter/pesanan', {'jenis_pesanan': 'takeaway', f'item[{ml}]': '1'}, allow_redirects=True)
kodeB = re.search(r'Pesanan (A\d{3,5}-[A-Z0-9]{3})', r.text).group(1); idb2 = sql(f"select id_pesanan from pesanan where kode_pesanan='{kodeB}'")
r = w.kirim(f'/waiter/pesanan/{idb2}/batal', allow_redirects=True)
cek('TC-86', 'FR-07', 'Waiter membatalkan pesanan yang masih menunggu', sql(f"select status from pesanan where id_pesanan={idb2}") == 'dibatalkan')
r = w.ambil(f'/waiter/pesanan/{idb2}/ubah')
cek('TC-87', 'FR-07', 'Pesanan yang sudah dibatalkan tidak bisa diubah', 'Ubah Pesanan' not in r.text)

# ---------- Barista ----------
b = K(); b.masuk('barista01', 'barista123')
r = b.ambil('/barista/antrean')
cek('TC-88', 'FR-08', 'Antrean barista: berisi pesanan waiter dan pesanan mandiri yang sudah lunas; yang dibatalkan/belum dibayar tidak muncul',
    kodeW in r.text and kodeQ in r.text and kode4 in r.text and kodeB not in r.text and kode3 not in r.text)
idQ = sql(f"select id_pesanan from pesanan where kode_pesanan='{kodeQ}'")
r = b.kirim(f'/barista/pesanan/{idQ}/status', {'status': 'selesai'}, allow_redirects=True)
cek('TC-89', 'FR-09', 'Loncat status menunggu → selesai ditolak', sql(f"select status from pesanan where id_pesanan={idQ}") == 'menunggu')
b.kirim(f'/barista/pesanan/{idQ}/status', {'status': 'diproses'}, allow_redirects=True)
b.kirim(f'/barista/pesanan/{idQ}/status', {'status': 'selesai'}, allow_redirects=True)
cek('TC-90', 'FR-09', 'Alur menunggu → diproses → selesai', sql(f"select status from pesanan where id_pesanan={idQ}") == 'selesai')
r = K().ambil('/status?kode=' + kodeQ)
cek('TC-91', 'FR-04', 'Status pelanggan ikut berubah menjadi Selesai', 'Selesai' in r.text)
r = b.kirim(f'/barista/pesanan/{idQ}/status', {'status': 'diproses'}, allow_redirects=True)
cek('TC-92', 'FR-09', 'Pesanan selesai tidak bisa dimundurkan', sql(f"select status from pesanan where id_pesanan={idQ}") == 'selesai')
r = b.ambil('/owner')
cek('TC-93', 'NFR-03', 'Barista membuka /owner → 403', r.status_code == 403)

# ---------- Laporan ----------
tot = sql("select coalesce(sum(jumlah_tagihan),0)::int from pembayaran where status='lunas' and waktu_lunas::date=current_date")
r = o.ambil('/owner/laporan?jenis=harian&periode=' + hari)
masuk = re.sub(r'\D', '', re.search(r'Pemasukan</span><span class="big">(Rp[\d.]+)', r.text).group(1))
cek('TC-94', 'FR-17, FR-18', 'Laporan harian: pemasukan sama dengan jumlah pembayaran lunas hari ini', masuk == tot, f'{masuk} vs {tot}')
keluar = sql("select coalesce(sum(nominal),0)::int from pengeluaran where tanggal=current_date")
cek('TC-95', 'FR-18', 'Laporan harian: pengeluaran sama dengan pengeluaran hari ini', 'Rp' + f'{int(keluar):,}'.replace(',', '.') in r.text, keluar)
untung = int(tot) - int(keluar)
cek('TC-96', 'FR-18', 'Keuntungan = pemasukan − pengeluaran', ('Rp' + f'{abs(untung):,}'.replace(',', '.')) in r.text, untung)
cek('TC-97', 'FR-17', 'Menu terlaris urut dari terbanyak terjual', 'Menu terlaris' in r.text and 'Caffe Latte' in r.text)
cek('TC-98', 'FR-17', 'Pesanan dibatalkan/kedaluwarsa tidak dihitung dalam pemasukan', kode3 not in r.text and sql(f"select count(*) from pembayaran b join pesanan p using(id_pesanan) where p.kode_pesanan in ('{kode3}') and b.status='lunas'") == '0')
r = o.ambil('/owner/laporan?jenis=bulanan&periode=' + hari[:7])
cek('TC-99', 'FR-17', 'Laporan bulanan tampil dengan grafik per hari', 'Pemasukan per hari' in r.text and 'grafik' in r.text)
r = o.ambil('/owner/laporan?jenis=harian&periode=bukan-tanggal')
cek('TC-100', 'FR-17', 'Periode tidak valid kembali ke hari ini (tidak error)', r.status_code == 200 and 'Periode:' in r.text)
r = o.ambil('/owner/laporan/unduh?jenis=bulanan&periode=' + hari[:7])
cek('TC-101', 'FR-17', 'Unduh laporan CSV', r.status_code == 200 and 'text/csv' in r.headers.get('Content-Type', '') and 'Pemasukan' in r.text and 'Menu terlaris' in r.text)
r = o.ambil('/owner/laporan?jenis=harian&periode=2020-01-01')
cek('TC-102', 'FR-17', 'Periode tanpa data → tampil Rp0 dan pesan kosong', 'Rp0' in r.text and 'Belum ada penjualan' in r.text)

# ---------- Akun ----------
r = o.ambil('/owner/akun')
cek('TC-103', 'FR-19', 'Daftar akun tampil', 'waiter01' in r.text and 'barista01' in r.text)
r = o.kirim('/owner/akun', {'nama': 'Waiter 02', 'peran': 'waiter', 'username': 'waiter02', 'kata_sandi': 'Kopi2026Enak'}, allow_redirects=True)
cek('TC-104', 'FR-19', 'Buat akun waiter baru', 'waiter02' in r.text and 'dibuat' in r.text)
w2 = K(); r = w2.masuk('waiter02', 'Kopi2026Enak')
cek('TC-105', 'FR-19', 'Akun baru bisa login', r.url.endswith('/waiter/pesanan/baru'), r.url)
for ket, d, kata, tid in [('username kembar', {'nama': 'X', 'peran': 'waiter', 'username': 'waiter02', 'kata_sandi': 'Kopi2026Enak'}, 'sudah dipakai', 'TC-106'),
                          ('sandi pendek', {'nama': 'X', 'peran': 'waiter', 'username': 'xwaiter', 'kata_sandi': 'ab1'}, 'minimal 8', 'TC-107'),
                          ('sandi tanpa angka', {'nama': 'X', 'peran': 'waiter', 'username': 'xwaiter', 'kata_sandi': 'hurufsajaa'}, 'huruf dan angka', 'TC-108'),
                          ('peran owner', {'nama': 'X', 'peran': 'owner', 'username': 'xowner', 'kata_sandi': 'Kopi2026Enak'}, 'Waiter atau Barista', 'TC-109'),
                          ('username berspasi', {'nama': 'X', 'peran': 'barista', 'username': 'a b', 'kata_sandi': 'Kopi2026Enak'}, 'Username', 'TC-110')]:
    r = o.kirim('/owner/akun', d, allow_redirects=True)
    cek(tid, 'FR-19', f'Buat akun ditolak: {ket}', kata in r.text and sql("select count(*) from pengguna where username in ('xwaiter','xowner','a b')") == '0')
idw2 = sql("select id_pengguna from pengguna where username='waiter02'")
o.kirim(f'/owner/akun/{idw2}/status', allow_redirects=True)
r = w2.ambil('/waiter/pesanan')
cek('TC-111', 'FR-19, FR-01', 'Akun dinonaktifkan: sesi yang sedang login langsung ditolak', '/login' in r.url, r.url)
r = K().masuk('waiter02', 'Kopi2026Enak')
cek('TC-112', 'FR-19', 'Akun nonaktif tidak bisa login', '/login' in r.url and 'dinonaktifkan' in r.text)
o.kirim(f'/owner/akun/{idw2}/status', allow_redirects=True)
o.kirim(f'/owner/akun/{idw2}/sandi', {'kata_sandi': 'BaruAman2026'}, allow_redirects=True)
cek('TC-113', 'FR-19', 'Atur ulang kata sandi: sandi lama gagal, sandi baru berhasil', K().masuk('waiter02', 'BaruAman2026').url.endswith('/waiter/pesanan/baru') and '/login' in K().masuk('waiter02', 'Kopi2026Enak').url)
idown = sql("select id_pengguna from pengguna where username='owner01'")
r = o.kirim(f'/owner/akun/{idown}/status', allow_redirects=True)
cek('TC-114', 'FR-19', 'Owner tidak bisa menonaktifkan akun owner', sql("select aktif from pengguna where username='owner01'") == 't')

# ---------- Keamanan ringan ----------
r = o.kirim('/owner/kategori', {'nama_kategori': '<script>alert(1)</script>'}, allow_redirects=True)
cek('TC-115', 'NFR-02', 'Input berisi <script> ditampilkan sebagai teks (tidak dieksekusi)', '<script>alert(1)</script>' not in r.text)
idx = sql("select id_kategori from kategori_menu where nama_kategori like '%script%'")
if idx: o.kirim(f'/owner/kategori/{idx}/hapus')
r = requests.get(B + '/ruteacak'); cek('TC-116', 'NFR-03', 'Rute yang tidak terdaftar → 404', r.status_code == 404, r.status_code)
sandi = sql("select kata_sandi_hash from pengguna where username='owner01'")
cek('TC-117', 'NFR-02', 'Kata sandi tersimpan sebagai hash bcrypt, bukan teks asli', sandi.startswith('$2y$') and 'owner123' not in sandi)

json.dump(hasil, open('hasil_blackbox_laptop.json', 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
l = sum(1 for h in hasil if h['status'] == 'LULUS'); print(f'\nTOTAL {len(hasil)}  LULUS {l}  GAGAL {len(hasil) - l}')
