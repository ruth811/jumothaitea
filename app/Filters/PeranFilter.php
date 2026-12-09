<?php

namespace App\Filters;

use App\Models\PenggunaModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Hak akses per peran (FR-01, NFR-03). Dipasang pada rute sebagai filter "peran:waiter" atau
 * "peran:waiter,owner" (argumen setelah titik dua menjadi daftar peran yang diizinkan).
 */
class PeranFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $id = session()->get('id_pengguna');
        if (! $id) {
            return redirect()->to('/login');
        }

        // Baca ulang dari database: akun yang dinonaktifkan atau diubah perannya berlaku seketika.
        $pengguna = (new PenggunaModel())->find($id);
        if ($pengguna === null || ! pg_bool($pengguna['aktif'])) {
            session()->remove(['id_pengguna', 'nama', 'peran']);
            session()->setFlashdata('galat', 'Akun Anda dinonaktifkan.');

            return redirect()->to('/login');
        }

        if (! in_array($pengguna['peran'], $arguments ?? [], true)) {
            return service('response')
                ->setStatusCode(403)
                ->setBody(view('galat_403'));
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
