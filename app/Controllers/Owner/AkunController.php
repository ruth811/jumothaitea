<?php

namespace App\Controllers\Owner;

use App\Controllers\BaseAplikasi;
use App\Enums\Peran;
use App\Models\PenggunaModel;

/**
 * Peran Owner: kelola akun waiter dan barista (FR-19, UC20, S-17, S-18).
 * Akun tidak dihapus (riwayat pesanan/pembayaran merujuk ke akun); cukup dinonaktifkan sehingga tidak bisa login.
 */
class AkunController extends BaseAplikasi
{
    public function index()
    {
        $akun = (new PenggunaModel())->orderBy("CASE peran WHEN 'owner' THEN 0 WHEN 'waiter' THEN 1 ELSE 2 END", '', false)->orderBy('nama')->findAll();

        return view('owner/akun', ['akun' => $akun, 'idSaya' => (int) session('id_pengguna')]);
    }

    public function baru()
    {
        return view('owner/akun_form');
    }

    public function simpan()
    {
        $galat = [];
        $nama = $this->teks('nama', 'Nama', 100, $galat);
        $peran = Peran::tryFrom((string) $this->request->getPost('peran'));
        if ($peran === null || $peran === Peran::Owner) {
            $galat['peran'] = 'Pilih peran Waiter atau Barista.';
        }
        $username = strtolower(trim((string) $this->request->getPost('username')));
        if (! preg_match('/^[a-z0-9_.]{4,30}$/', $username)) {
            $galat['username'] = 'Username 4 sampai 30 karakter: huruf kecil, angka, titik, atau garis bawah.';
        } elseif ((new PenggunaModel())->where('username', $username)->countAllResults() > 0) {
            $galat['username'] = 'Username "' . $username . '" sudah dipakai.';
        }
        $sandi = (string) $this->request->getPost('kata_sandi');
        if (($pesan = $this->cekSandi($sandi)) !== null) {
            $galat['kata_sandi'] = $pesan;
        }
        if ($galat !== []) {
            return $this->kembaliDenganGalat($galat);
        }

        (new PenggunaModel())->insert([
            'nama' => $nama, 'username' => $username, 'peran' => $peran->value, 'aktif' => 't',
            'kata_sandi_hash' => password_hash($sandi, PASSWORD_DEFAULT),
        ]);

        return redirect()->to('/owner/akun')->with('sukses', 'Akun ' . $peran->label() . ' "' . $username . '" dibuat. Sampaikan kata sandi secara langsung, bukan lewat grup chat.');
    }

    public function ubahStatus(int $id)
    {
        $model = new PenggunaModel();
        $akun = $this->akunStaf($id);
        if (is_string($akun)) {
            return redirect()->to('/owner/akun')->with('galat', $akun);
        }
        $aktif = ! pg_bool($akun['aktif']);
        $model->update($id, ['aktif' => $aktif ? 't' : 'f']);

        return redirect()->to('/owner/akun')->with('sukses', 'Akun "' . $akun['username'] . '" ' . ($aktif ? 'diaktifkan.' : 'dinonaktifkan dan tidak dapat login lagi.'));
    }

    public function aturSandi(int $id)
    {
        $akun = $this->akunStaf($id);
        if (is_string($akun)) {
            return redirect()->to('/owner/akun')->with('galat', $akun);
        }
        $sandi = (string) $this->request->getPost('kata_sandi');
        if (($pesan = $this->cekSandi($sandi)) !== null) {
            return redirect()->to('/owner/akun')->with('galat', 'Kata sandi baru untuk "' . $akun['username'] . '" ditolak: ' . $pesan);
        }
        (new PenggunaModel())->update($id, ['kata_sandi_hash' => password_hash($sandi, PASSWORD_DEFAULT)]);

        return redirect()->to('/owner/akun')->with('sukses', 'Kata sandi "' . $akun['username'] . '" diatur ulang.');
    }

    /** Hanya akun waiter/barista yang boleh diubah dari halaman ini (owner tidak bisa menonaktifkan dirinya). */
    private function akunStaf(int $id): array|string
    {
        $akun = (new PenggunaModel())->find($id);
        if ($akun === null) {
            return 'Akun tidak ditemukan.';
        }
        if ($akun['peran'] === Peran::Owner->value) {
            return 'Akun owner tidak dapat diubah dari halaman ini.';
        }

        return $akun;
    }

    private function cekSandi(string $sandi): ?string
    {
        if (mb_strlen($sandi) < 8) {
            return 'Kata sandi minimal 8 karakter.';
        }
        if (mb_strlen($sandi) > 72) {
            return 'Kata sandi maksimal 72 karakter.';
        }
        if (! preg_match('/[A-Za-z]/', $sandi) || ! preg_match('/\d/', $sandi)) {
            return 'Kata sandi harus memuat huruf dan angka.';
        }

        return null;
    }
}
