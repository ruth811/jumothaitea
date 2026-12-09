<?php

namespace App\Controllers;

use App\Enums\Peran;
use App\Models\PenggunaModel;

/** UC01: login dan logout (FR-01), layar S-01. */
class AuthController extends BaseAplikasi
{
    private const MAKS_PERCOBAAN = 5; // per menit per alamat IP

    public function tampilLogin()
    {
        if (session()->get('id_pengguna')) {
            return redirect()->to(Peran::from(session()->get('peran'))->halamanAwal());
        }

        return view('auth/login');
    }

    public function login()
    {
        // Pembatasan percobaan masuk: 5 kali per menit untuk setiap pasangan IP + username (NFR-03).
        // Per pasangan, bukan per IP saja, karena semua staf di kafe memakai Wi-Fi (IP) yang sama.
        $pembatas = service('throttler');
        if ($pembatas->check('login_' . md5($this->request->getIPAddress() . '|' . strtolower(trim((string) $this->request->getPost('username')))), self::MAKS_PERCOBAAN, MINUTE) === false) {
            return $this->kembaliDenganGalat(['username' => 'Terlalu banyak percobaan. Coba lagi sebentar lagi.']);
        }

        $aturan = [
            'username' => ['label' => 'Username', 'rules' => 'required|max_length[50]', 'errors' => ['required' => 'Username wajib diisi.']],
            'password' => ['label' => 'Kata sandi', 'rules' => 'required', 'errors' => ['required' => 'Kata sandi wajib diisi.']],
        ];
        if (! $this->validate($aturan)) {
            return $this->kembaliDenganGalat($this->validator->getErrors());
        }

        $pengguna = (new PenggunaModel())->where('username', $this->request->getPost('username'))->first();

        // password_verify tetap dijalankan walau akun tidak ada, agar waktu respons tidak membocorkan username.
        $hash = $pengguna['kata_sandi_hash'] ?? '$2y$10$usesomesillystringforsaltuQ6Qm4ZcD6z0Q8m3q5mC7M9v1m2kK';
        $cocok = password_verify((string) $this->request->getPost('password'), $hash);

        // Akun nonaktif tidak dapat login (SRS A5).
        if ($pengguna === null || ! $cocok || ! pg_bool($pengguna['aktif'])) {
            return $this->kembaliDenganGalat(['username' => 'Username atau kata sandi salah, atau akun dinonaktifkan.']);
        }

        session()->regenerate(true); // cegah session fixation
        session()->set([
            'id_pengguna' => (int) $pengguna['id_pengguna'],
            'nama' => $pengguna['nama'],
            'peran' => $pengguna['peran'],
        ]);

        return redirect()->to(Peran::from($pengguna['peran'])->halamanAwal());
    }

    public function logout()
    {
        session()->destroy();

        return redirect()->to('/login');
    }
}
