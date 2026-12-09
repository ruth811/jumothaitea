<?php

namespace App\Commands;

use App\Services\QrisService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * php spark pesanan:batalkan-qris
 * Dijadwalkan tiap menit (Windows Task Scheduler) untuk membatalkan QRIS yang lewat 5 menit (FR-20).
 */
class BatalkanQris extends BaseCommand
{
    protected $group = 'Jumothaitea';
    protected $name = 'pesanan:batalkan-qris';
    protected $description = 'Membatalkan pesanan mandiri QRIS yang melewati batas waktu 5 menit.';

    public function run(array $params)
    {
        $jumlah = (new QrisService())->batalkanKedaluwarsa();
        CLI::write(date('Y-m-d H:i:s') . " - {$jumlah} pesanan QRIS kedaluwarsa dibatalkan.");
    }
}
