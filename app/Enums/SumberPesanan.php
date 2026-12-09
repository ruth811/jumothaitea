<?php

namespace App\Enums;

/** PESANAN.sumber: dicatat waiter, atau dibuat sendiri oleh pelanggan (mandiri). */
enum SumberPesanan: string
{
    case Waiter = 'waiter';
    case Mandiri = 'mandiri';
}
