<?php

namespace App\Enums;

/** PESANAN.platform: hanya terisi untuk pesanan delivery. */
enum PlatformDelivery: string
{
    case ShopeeFood = 'ShopeeFood';
    case GoFood = 'GoFood';
    case GrabFood = 'GrabFood';
}
