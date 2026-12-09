<?php

/**
 * Fungsi bantu global Jumothaitea. CodeIgniter 4 memuat berkas app/Common.php otomatis
 * (menggantikan isi bawaan yang hanya berupa komentar).
 */

if (! function_exists('pg_bool')) {
    /** PostgreSQL mengembalikan boolean sebagai 't' atau 'f' (driver pgsql); ubah menjadi bool PHP. */
    function pg_bool(mixed $nilai): bool
    {
        return in_array($nilai, [true, 't', 'true', '1', 1, 'TRUE'], true);
    }
}

if (! function_exists('rupiah')) {
    function rupiah(float|int|string|null $nilai): string
    {
        return 'Rp' . number_format((float) $nilai, 0, ',', '.');
    }
}

if (! function_exists('rentang_hari')) {
    /** Awal hari ini (inklusif) dan awal besok (eksklusif), untuk filter "hari ini" yang portabel. */
    function rentang_hari(): array
    {
        return [date('Y-m-d 00:00:00'), date('Y-m-d 00:00:00', strtotime('+1 day'))];
    }
}

if (! function_exists('tanggal_id')) {
    function tanggal_id(?int $stempel = null): string
    {
        $stempel ??= time();
        $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        return sprintf('%s, %d %s %d', $hari[(int) date('w', $stempel)], date('j', $stempel), $bulan[(int) date('n', $stempel)], date('Y', $stempel));
    }
}

if (! function_exists('waktu_lalu')) {
    function waktu_lalu(string $waktu): string
    {
        $selisih = max(0, time() - strtotime($waktu));

        return match (true) {
            $selisih < 60 => 'baru saja',
            $selisih < 3600 => intdiv($selisih, 60) . ' mnt lalu',
            $selisih < 86400 => intdiv($selisih, 3600) . ' jam lalu',
            default => intdiv($selisih, 86400) . ' hari lalu',
        };
    }
}

if (! function_exists('ringkasan_jenis')) {
    /** Teks jenis pesanan untuk tampilan, contoh "Dine-in · Meja 4", "ShopeeFood", "Takeaway". */
    function ringkasan_jenis(array $pesanan): string
    {
        return match ($pesanan['jenis_pesanan']) {
            'dine-in' => 'Dine-in · Meja ' . $pesanan['nomor_meja'],
            'delivery' => $pesanan['platform'] ?: 'Delivery',
            default => 'Takeaway',
        };
    }
}

if (! function_exists('bagi_pernyataan_sql')) {
    /**
     * Memecah isi berkas .sql menjadi pernyataan terpisah (dipisah titik koma di akhir baris).
     * Baris komentar "--" dibuang. Cukup untuk skema dan data contoh Jumothaitea (tanpa fungsi/trigger).
     *
     * @return list<string>
     */
    function bagi_pernyataan_sql(string $isi): array
    {
        $baris = array_filter(explode("\n", str_replace("\r", '', $isi)), static fn ($b) => ! str_starts_with(ltrim($b), '--'));
        $hasil = [];
        foreach (preg_split('/;\s*\n/', implode("\n", $baris) . "\n") as $p) {
            $p = trim($p, " \n;");
            if ($p !== '') {
                $hasil[] = $p;
            }
        }

        return $hasil;
    }
}

if (! function_exists('ikon')) {
    /** Ikon garis (gaya Lucide) sebagai SVG sebaris. Nama yang tidak dikenal menghasilkan string kosong. */
    function ikon(string $nama, int $ukuran = 18): string
    {
        static $jalur = [
            'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
            'dompet' => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/><path d="M6 15h4"/>',
            'menu' => '<path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>',
            'stok' => '<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><path d="M3.3 7 12 12l8.7-5"/><path d="M12 22V12"/>',
            'struk' => '<path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"/><path d="M12 17.5v-11"/>',
            'laporan' => '<path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/>',
            'staf' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
            'keluar' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/>',
            'catat' => '<path d="M12 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.4 2.6a2.1 2.1 0 1 1 3 3L12 15l-4 1 1-4Z"/>',
            'daftar' => '<path d="M8 6h13"/><path d="M8 12h13"/><path d="M8 18h13"/><path d="M3 6h.01"/><path d="M3 12h.01"/><path d="M3 18h.01"/>',
            'cangkir' => '<path d="M17 8h1a4 4 0 1 1 0 8h-1"/><path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/><path d="M6 2v2"/><path d="M10 2v2"/><path d="M14 2v2"/>',
            'naik' => '<path d="M22 7 13.5 15.5 8.5 10.5 2 17"/><path d="M16 7h6v6"/>',
            'turun' => '<path d="M22 17 13.5 8.5 8.5 13.5 2 7"/><path d="M16 17h6v-6"/>',
            'bintang' => '<path d="M12 3l1.9 5.8L20 10.7l-5.6 3.4L16 21l-4-4.3L8 21l1.6-6.9L4 10.7l6.1-1.9Z"/>',
            'jam' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
            'peringatan' => '<path d="m21.7 18-8-14a2 2 0 0 0-3.4 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.7-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
        ];
        if (! isset($jalur[$nama])) {
            return '';
        }

        return sprintf('<svg class="ikon" width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">%2$s</svg>', $ukuran, $jalur[$nama]);
    }
}

if (! function_exists('gambar_kategori')) {
    /** URL ilustrasi menu berdasarkan nama kategori (ganti berkas di public/img dengan foto asli bila ada). */
    function gambar_kategori(string $namaKategori): string
    {
        $peta = ['minuman' => 'minuman', 'makanan' => 'makanan', 'snack' => 'snack', 'menu spesial' => 'spesial'];

        return base_url('img/' . ($peta[strtolower(trim($namaKategori))] ?? 'minuman') . '.png');
    }
}

if (! function_exists('tanggal_singkat')) {
    /** "2026-11-27" atau stempel waktu → "27 Nov 2026" (tanpa tahun bila $tahun false). */
    function tanggal_singkat(string|int $waktu, bool $tahun = true): string
    {
        $t = is_int($waktu) ? $waktu : strtotime($waktu);
        $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        return date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ($tahun ? ' ' . date('Y', $t) : '');
    }
}

if (! function_exists('nama_bulan')) {
    /** "2026-11" → "November 2026". */
    function nama_bulan(string $ym): string
    {
        $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        [$y, $m] = array_map('intval', explode('-', $ym));

        return $bulan[$m] . ' ' . $y;
    }
}

if (! function_exists('angka')) {
    /** Angka stok tanpa nol di belakang koma: 12.500 → "12,5", 400.00 → "400". */
    function angka(float|int|string $nilai): string
    {
        $s = number_format((float) $nilai, 3, ',', '.');

        return rtrim(rtrim($s, '0'), ',');
    }
}

if (! function_exists('kode_valid')) {
    /** Format kode pesanan, contoh A017-K4M (SRS 7.6). */
    function kode_valid(string $kode): bool
    {
        return (bool) preg_match('/^A\d{3,5}-[A-HJ-NP-Z2-9]{3}$/', $kode);
    }
}

if (! function_exists('angka_input')) {
    /** Angka untuk value input number (titik desimal, tanpa nol di belakang): "12.50" → "12.5". */
    function angka_input(float|int|string $nilai): string
    {
        $s = number_format((float) $nilai, 3, '.', '');

        return rtrim(rtrim($s, '0'), '.');
    }
}
