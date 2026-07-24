<?php

declare(strict_types=1);

namespace App\Enums;

enum AccountSessionStatus: string
{
    case Unknown = 'UNKNOWN';
    case Missing = 'MISSING';
    case Healthy = 'HEALTHY';
    case Expired = 'EXPIRED';
    case Revoked = 'REVOKED';
    case Unavailable = 'UNAVAILABLE';
}
