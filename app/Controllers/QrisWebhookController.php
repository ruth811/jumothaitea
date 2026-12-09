<?php

namespace App\Controllers;

use App\Services\QrisService;

/**
 * POST /qris/webhook: notifikasi pembayaran dari penyedia QRIS (UC14, FR-21, NFR-08).
 * Header X-Signature = HMAC-SHA256 isi mentah dengan kunci rahasia (qris.kunciRahasia di .env).
 * Rute ini dikecualikan dari CSRF karena dipanggil server penyedia, bukan form.
 */
class QrisWebhookController extends BaseController
{
    public function terima()
    {
        [$kode, $pesan] = (new QrisService())->terimaNotifikasi(
            (string) $this->request->getBody(),
            $this->request->getHeaderLine('X-Signature') ?: null,
        );

        return $this->response->setStatusCode($kode)->setJSON(['pesan' => $pesan]);
    }
}
