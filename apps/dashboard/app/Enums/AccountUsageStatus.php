<?php

declare(strict_types=1);

namespace App\Enums;

enum AccountUsageStatus: string
{
    case Unknown = 'UNKNOWN';
    case Available = 'AVAILABLE';
    case Limited = 'LIMITED';
    case RateLimited = 'RATE_LIMITED';
    case Exhausted = 'EXHAUSTED';
    case Unsupported = 'UNSUPPORTED';
    case Error = 'ERROR';
}
