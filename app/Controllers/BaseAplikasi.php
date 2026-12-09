<?php

namespace App\Controllers;

use App\Models\PenggunaModel;

/** Induk semua controller Jumothaitea: helper umum dan akses pengguna yang sedang login. */
abstract class BaseAplikasi extends BaseController
{
    protected $helpers = ['url', 'form'];

    /** Baris pengguna yang sedang login (filter "auth" menjamin sudah login). */
    protected function pengguna(): array
    {
        return (new PenggunaModel())->find(session()->get('id_pengguna'));
    }

    /** Kembali ke halaman sebelumnya membawa input lama dan pesan galat per kolom. */
    protected function kembaliDenganGalat(array $galat)
    {
        return redirect()->back()->withInput()->with('errors', $galat);
    }

    /** Teks dari form yang sudah dirapikan (spasi ganda dibuang). Mengisi $galat bila kosong atau terlalu panjang. */
    protected function teks(string $kolom, string $label, int $maks, array &$galat, bool $wajib = true): ?string
    {
        $v = trim(preg_replace('/\s+/u', ' ', (string) $this->request->getPost($kolom)));
        if ($v === '') {
            if ($wajib) {
                $galat[$kolom] = $label . ' wajib diisi.';
            }

            return null;
        }
        if (mb_strlen($v) > $maks) {
            $galat[$kolom] = $label . ' maksimal ' . $maks . ' karakter.';
        }

        return $v;
    }

    /** Angka dari form (boleh desimal dengan titik atau koma). Mengisi $galat bila tidak valid atau di luar batas. */
    protected function angkaForm(string $kolom, string $label, array &$galat, float $min = 0, float $maks = 9999999999, bool $minEksklusif = false): ?float
    {
        $v = str_replace(',', '.', trim((string) $this->request->getPost($kolom)));
        if ($v === '') {
            $galat[$kolom] = $label . ' wajib diisi.';

            return null;
        }
        if (! is_numeric($v)) {
            $galat[$kolom] = $label . ' harus berupa angka.';

            return null;
        }
        $n = (float) $v;
        if ($minEksklusif ? $n <= $min : $n < $min) {
            $galat[$kolom] = $label . ($minEksklusif ? ' harus lebih dari ' : ' tidak boleh kurang dari ') . angka($min) . '.';
        } elseif ($n > $maks) {
            $galat[$kolom] = $label . ' terlalu besar (maksimal ' . angka($maks) . ').';
        }

        return $n;
    }
}
