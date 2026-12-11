"""Uji resep dan stok otomatis (FR-22): 24 skenario, 36 pemeriksaan (T19–T23: kemasan bawa pulang, T24: unduh Excel), memakai Playwright.
Syarat: database BARU (migrate + DataContohSeeder) yang namanya tertulis di .env, aplikasi berjalan di localhost:8080,
pip install playwright  lalu  playwright install chromium  (atau Google Chrome terpasang).
Jalankan dari folder proyek:  py tests\\bb\\uji_resep.py
Pengaturan database (nama, user, password) dibaca dari .env, jadi tidak perlu mengubah skrip ini."""
import re, subprocess, os, sys, glob, shutil
from playwright.sync_api import sync_playwright
B = 'http://localhost:8080'
ENV = {}
AKAR = os.path.abspath(os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..'))
for baris in open(os.path.join(AKAR, '.env'), encoding='utf-8-sig'):
    baris = baris.strip()
    if baris and not baris.startswith('#') and '=' in baris:
        k, v = baris.split('=', 1); ENV[k.strip()] = v.strip().strip("'\"")
DB = ENV.get('database.default.database', '')
if DB in ('', 'jumothaitea'):
    sys.exit('DIHENTIKAN: pakai database uji terpisah (mis. jumothaitea_resep) di .env, bukan database demo/asli.')
PSQL = shutil.which('psql') or next(iter(sorted(glob.glob(r'C:\Program Files\PostgreSQL\*\bin\psql.exe'), reverse=True)), None)
if not PSQL:
    sys.exit('DIHENTIKAN: psql tidak ditemukan.')
def sql(q):
    return subprocess.run([PSQL, '-h', ENV.get('database.default.hostname', 'localhost'), '-p', ENV.get('database.default.port', '5432'),
                           '-U', ENV.get('database.default.username', 'postgres'), '-d', DB, '-tAF', '|', '-c', q], capture_output=True, text=True,
                          env=dict(os.environ, PGPASSWORD=ENV.get('database.default.password', ''), PGCLIENTENCODING='UTF8'), encoding='utf-8', errors='replace').stdout.strip()
def stok(*n): return {x:float(sql(f"select stok from bahan_baku where nama_bahan='{x}'")) for x in n}
ok=[0,0]
def cek(nama,sebenarnya,harapan):
    b=sebenarnya==harapan; ok[0 if b else 1]+=1; print(('LULUS ' if b else 'GAGAL ')+nama,'' if b else f'-> {sebenarnya} != {harapan}')
with sync_playwright() as p:
    try: br=p.chromium.launch()
    except Exception: br=p.chromium.launch(channel='chrome')
    def sesi(): c=br.new_context(viewport={'width':1300,'height':900}); pg=c.new_page(); pg.set_default_timeout(8000); pg.on('dialog',lambda d:d.accept()); return pg
    def login(pg,u,s): pg.goto(B+'/login'); pg.fill('[name=username]',u); pg.fill('[type=password]',s); pg.click('button[type=submit]'); pg.wait_for_load_state()
    def qty(pg,nama,n):
        for _ in range(n): pg.click(f'[aria-label="Tambah {nama}"]')
    def klik(pg,t): pg.get_by_role('button',name=t).or_(pg.get_by_role('link',name=t)).first.click(); pg.wait_for_load_state()
    N=('Susu UHT','Kopi bubuk','Gula pasir','Teh Thai','Es batu','Beras','Telur','Bumbu nasi goreng','Minyak goreng')
    s0=stok(*N); print(s0)
    w=sesi(); o=sesi(); c=sesi(); b=sesi()
    login(w,'waiter01','waiter123'); login(o,'owner01','owner123'); login(b,'barista01','barista123')
    # 1 waiter: 2 Caffe Latte
    w.goto(B+'/waiter/pesanan/baru'); w.fill('#nomor_meja','2'); qty(w,'Caffe Latte',2); klik(w,'Kirim ke barista')
    s1=stok(*N); kode=re.search(r'[A-Z]\d{3}-[A-Z0-9]{3}',w.inner_text('body')).group()
    cek('T1 kopi -0,036 kg',round(s0['Kopi bubuk']-s1['Kopi bubuk'],3),0.036); cek('T1 susu -0,3 L',round(s0['Susu UHT']-s1['Susu UHT'],3),0.3); cek('T1 gula -0,016',round(s0['Gula pasir']-s1['Gula pasir'],3),0.016)
    # 2 ubah jadi 3 latte -> selisih 1
    klik(w,'Ubah'); qty(w,'Caffe Latte',1); klik(w,'Simpan perubahan'); s2=stok(*N)
    cek('T2 ubah jadi 3: total kopi -0,054',round(s0['Kopi bubuk']-s2['Kopi bubuk'],3),0.054); cek('T2 susu -0,45',round(s0['Susu UHT']-s2['Susu UHT'],3),0.45)
    # 3 batalkan -> kembali
    klik(w,'Batalkan'); s3=stok(*N); cek('T3 batal: stok kembali penuh',s3,s0)
    cek('T3 riwayat 3 jenis',sorted(set(sql("select jenis from mutasi_stok where jumlah is not null and id_pesanan is not null").split('\n'))),['pembatalan','pesanan','ubah pesanan'])
    # 4 QRIS mandiri: 2 Jumo Thai Tea; belum bayar -> stok tidak berubah
    c.goto(B+'/menu?meja=5'); qty(c,'Jumo Thai Tea',2); klik(c,'Lihat pesanan'); klik(c,'Lanjut bayar QRIS'); s4=stok(*N)
    cek('T4 QRIS belum dibayar: stok tetap',s4,s0)
    klik(c,'Mode uji: simulasikan pembayaran berhasil'); s5=stok(*N)
    cek('T5 QRIS lunas: teh -40 g',round(s0['Teh Thai']-s5['Teh Thai'],3),40.0); cek('T5 es batu -0,3',round(s0['Es batu']-s5['Es batu'],3),0.3)
    # 6 notifikasi ulang (reload) tidak memotong lagi
    c.reload(); cek('T6 muat ulang tidak memotong ganda',stok(*N),s5)
    # 7 tunai mandiri: Nasi Goreng; belum bayar -> tetap; dicatat lunas -> kurang (sachet)
    c.goto(B+'/menu?meja=3'); qty(c,'Nasi Goreng Special',2); klik(c,'Lihat pesanan'); c.check('input[value=tunai]'); klik(c,'Kirim pesanan'); kt=re.search(r'[A-Z]\d{3}-[A-Z0-9]{3}',c.inner_text('body')).group()
    cek('T7 tunai belum dibayar: stok tetap',stok(*N),s5)
    o.goto(B+'/owner/pembayaran'); o.locator('div',has_text=kt).filter(has=o.locator('a[href*="pembayaran/pesanan"]')).last.locator('a[href*="pembayaran/pesanan"]').click(); o.fill('[name=uang_diterima]','100000'); o.locator('.main button[type=submit]').last.click(); o.wait_for_load_state(); s6=stok(*N)
    cek('T8 tunai lunas: beras -0,3',round(s5['Beras']-s6['Beras'],3),0.3); cek('T8 telur -2',round(s5['Telur']-s6['Telur'],3),2.0); cek('T8 sachet -2',round(s5['Bumbu nasi goreng']-s6['Bumbu nasi goreng'],3),2.0)
    # 9 barista proses & selesai tidak mengubah stok
    b.goto(B+'/barista/antrean')
    for _ in range(2): klik(b,'Mulai proses')
    for _ in range(2): klik(b,'Tandai selesai')
    cek('T9 proses dan selesai tidak mengubah stok',stok(*N),s6)
    sql("update bahan_baku set stok=1 where nama_bahan='Mie kuning'")
    # 10 stok tidak cukup: Mie kuning 1 kg, pesan 6 Mie Goreng (1,2 kg) -> minus, pesanan tetap diterima
    w.goto(B+'/waiter/pesanan/baru'); w.fill('#nomor_meja','4'); qty(w,'Mie Goreng Spesial',6); klik(w,'Kirim ke barista'); mie=float(sql("select stok from bahan_baku where nama_bahan='Mie kuning'"))
    cek('T10 stok tak cukup: pesanan diterima, stok -0,2',mie,-0.2)
    o.goto(B+'/owner/stok'); cek('T10 halaman stok menandai Mie kuning Habis','Mie kuning' in o.inner_text('.main') and 'Habis' in o.inner_text('.main'),True)
    # 11 menu tanpa resep tidak mengubah stok
    o.goto(B+'/owner/menu'); o.locator('.tr',has_text='Pisang Coklat').get_by_role('link',name='Atur resep').click()
    for _ in range(6): 
        if o.locator('.hapus-baris').count()>1: o.locator('.hapus-baris').first.click()
    o.locator('.hapus-baris').first.click(); klik(o,'Simpan resep'); print('  flash:',o.inner_text('.alert')[:90])
    sb=stok('Pisang'); w.goto(B+'/waiter/pesanan/baru'); w.fill('#nomor_meja','1'); qty(w,'Pisang Coklat',1); klik(w,'Kirim ke barista'); cek('T11 menu tanpa resep: stok tetap',stok('Pisang'),sb)
    # 12 atur resep baru lewat UI: Pisang Coklat = Pisang 0,25 + Cokelat 0,05
    o.goto(B+'/owner/menu'); o.locator('.tr',has_text='Pisang Coklat').get_by_role('link',name='Atur resep').click()
    o.select_option('select[name="id_bahan[]"]',label='Pisang (kg)'); o.fill('input[name="takaran[]"]','0.25'); klik(o,'+ Tambah bahan')
    o.locator('select[name="id_bahan[]"]').nth(1).select_option(label='Cokelat (kg)'); o.locator('input[name="takaran[]"]').nth(1).fill('0.05'); klik(o,'Simpan resep'); print('  flash:',o.inner_text('.alert')[:100])
    cek('T12 resep tersimpan di database',sql("select string_agg(b.nama_bahan||'='||r.takaran,',' order by b.nama_bahan) from resep_menu r join bahan_baku b using(id_bahan) join menu m using(id_menu) where m.nama_menu='Pisang Coklat' and not r.untuk_bawa"),'Cokelat=0.050,Pisang=0.250')
    # 13 validasi: bahan ganda
    o.goto(B+'/owner/menu'); o.locator('.tr',has_text='Pisang Coklat').get_by_role('link',name='Atur resep').click(); klik(o,'+ Tambah bahan')
    o.locator('select[name="id_bahan[]"]').nth(2).select_option(label='Pisang (kg)'); o.locator('input[name="takaran[]"]').nth(2).fill('1'); klik(o,'Simpan resep'); cek('T13 bahan ganda ditolak','tidak boleh dipilih dua kali' in o.inner_text('body'),True)
    # 14 takaran negatif ditolak
    o.goto(B+'/owner/menu'); o.locator('.tr',has_text='Pisang Coklat').get_by_role('link',name='Atur resep').click(); o.locator('input[name="takaran[]"]').first.evaluate("e=>e.removeAttribute('min')"); o.locator('input[name="takaran[]"]').first.fill('-1'); klik(o,'Simpan resep'); cek('T14 takaran negatif ditolak','Takaran harus lebih dari 0' in o.inner_text('body'),True)
    # 15 pembelian bahan menambah stok + riwayat; ubah stok manual
    o.goto(B+'/owner/pengeluaran'); o.select_option('[name=id_bahan]',label='Telur (60 butir)'.replace('60',str(int(float(sql("select stok from bahan_baku where nama_bahan='Telur'")))))) if False else None
    t0=stok('Telur')['Telur']; o.select_option('[name=id_bahan]',value=sql("select id_bahan from bahan_baku where nama_bahan='Telur'")); o.fill('[name=jumlah_bahan]','30'); o.fill('[name=keterangan]','Telur 30 butir'); o.fill('[name=nominal]','60000'); klik(o,'Simpan pengeluaran'); cek('T15 pembelian +30 butir',stok('Telur')['Telur'],t0+30)
    idt=sql("select id_bahan from bahan_baku where nama_bahan='Telur'"); o.goto(B+f'/owner/stok/{idt}/riwayat'); tx=o.inner_text('.main'); cek('T16 riwayat memuat pembelian, pesanan',('Pembelian' in tx) and ('Pesanan #' in tx),True); o.screenshot(path='/tmp/riwayat.png',full_page=True)
    o.goto(B+f'/owner/stok/{idt}/ubah'); o.fill('#stok','50'); klik(o,'Simpan stok'); cek('T17 ubah stok manual tercatat koreksi',sql(f"select jenis||':'||jumlah from mutasi_stok where id_bahan={idt} order by id_mutasi desc limit 1"),'koreksi:'+('%.3f'%(50-(t0+30))))
    o.goto(B+'/owner/menu'); o.screenshot(path='/tmp/menu.png',full_page=True); o.goto(B+'/owner/stok'); o.screenshot(path='/tmp/stok.png',full_page=True)
    o.goto(B+'/owner/menu'); o.locator('.tr',has_text='Pisang Coklat').get_by_role('link',name='Atur resep').click(); o.screenshot(path='/tmp/resep.png',full_page=True)
    # 18 akses: barista ke halaman resep ditolak
    cek('T18 barista ditolak (403)',b.goto(B+'/owner/menu/1/resep').status,403)
    # 19 kemasan: dine-in tidak memotong kemasan, takeaway memotong cup + tutup + pipet (Caffe Latte = minuman panas)
    K=('Cup kertas panas 8 oz','Tutup cup panas','Pipet kecil','Kopi bubuk')
    k0=stok(*K); w.goto(B+'/waiter/pesanan/baru'); w.fill('#nomor_meja','6'); qty(w,'Caffe Latte',2); klik(w,'Kirim ke barista'); k1=stok(*K)
    cek('T19 dine-in: kemasan tetap',(k1['Cup kertas panas 8 oz'],k1['Pipet kecil']),(k0['Cup kertas panas 8 oz'],k0['Pipet kecil'])); cek('T19 dine-in: kopi tetap berkurang 0,036',round(k0['Kopi bubuk']-k1['Kopi bubuk'],3),0.036)
    w.goto(B+'/waiter/pesanan/baru'); w.check('input[name=jenis_pesanan][value=takeaway]',force=True); qty(w,'Caffe Latte',2); klik(w,'Kirim ke barista'); k2=stok(*K)
    cek('T20 takeaway 2 porsi: cup, tutup, pipet masing-masing -2',[round(k1[x]-k2[x],3) for x in K[:3]],[2.0,2.0,2.0])
    # 21 ubah jenis takeaway -> dine-in: kemasan dikembalikan
    w.goto(B+'/waiter/pesanan/'+sql("select max(id_pesanan) from pesanan where jenis_pesanan='takeaway'")+'/ubah'); w.check('input[name=jenis_pesanan][value=dine-in]',force=True); w.fill('#nomor_meja','7'); klik(w,'Simpan perubahan'); k3=stok(*K)
    cek('T21 ubah ke dine-in: kemasan kembali',[k3[x] for x in K[:3]],[k1[x] for x in K[:3]])
    # 22 atur kemasan lewat UI dan validasi bentrok dengan bahan resep
    o.goto(B+'/owner/menu'); o.locator('.tr',has_text='Pisang Coklat').get_by_role('link',name='Atur resep').click()
    o.locator('select[name="kemasan_id[]"]').first.select_option(label='Box makanan (pcs)'); o.locator('input[name="kemasan_takaran[]"]').first.fill('1'); klik(o,'Simpan resep')
    cek('T22 kemasan tersimpan sebagai untuk_bawa',sql("select string_agg(b.nama_bahan,',') from resep_menu r join bahan_baku b using(id_bahan) join menu m using(id_menu) where m.nama_menu='Pisang Coklat' and r.untuk_bawa"),'Box makanan')
    o.goto(B+'/owner/menu'); o.locator('.tr',has_text='Pisang Coklat').get_by_role('link',name='Atur resep').click()
    o.locator('select[name="kemasan_id[]"]').first.select_option(label='Pisang (kg)'); klik(o,'Simpan resep')
    cek('T22 bahan yang sama di resep dan kemasan ditolak','tidak boleh ada di bahan resep dan di kemasan' in o.inner_text('body'),True)
    # 23 kantong plastik per PESANAN: takeaway 3 menu (5 porsi) tetap 1 kantong; dine-in 0
    kp0=stok('Kantong plastik')['Kantong plastik']
    w.goto(B+'/waiter/pesanan/baru'); w.check('input[name=jenis_pesanan][value=takeaway]',force=True); qty(w,'Caffe Latte',2); qty(w,'Jumo Thai Tea',2); qty(w,'Kentang Goreng',1); klik(w,'Kirim ke barista')
    kp1=stok('Kantong plastik')['Kantong plastik']; cek('T23 takeaway 5 porsi: kantong plastik -1',round(kp0-kp1,3),1.0)
    w.goto(B+'/waiter/pesanan/baru'); w.fill('#nomor_meja','8'); qty(w,'Caffe Latte',1); klik(w,'Kirim ke barista'); cek('T23 dine-in: kantong plastik tetap',stok('Kantong plastik')['Kantong plastik'],kp1)
    o.goto(B+'/owner/menu?tab=kemasan'); cek('T23 tab Kemasan bawa pulang menampilkan kantong plastik','Kantong plastik' in o.inner_text('.main'),True)
    # 24 unduh laporan Excel (.xlsx) berisi lembar Transaksi
    import io, zipfile
    r=o.request.get(B+'/owner/laporan/unduh-excel?jenis=harian'); z=zipfile.ZipFile(io.BytesIO(r.body()))
    cek('T24 unduh Excel: berkas xlsx dengan 7 lembar termasuk Transaksi',(r.status,'spreadsheetml' in r.headers.get('content-type',''),'name="Transaksi"' in z.read('xl/workbook.xml').decode(),len([n for n in z.namelist() if n.startswith('xl/worksheets/')])),(200,True,True,7))
print('LULUS',ok[0],'GAGAL',ok[1])
