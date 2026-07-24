<?php

declare(strict_types=1);

namespace App\Enums;

enum AccountEventSeverity: string
{
    case Info = 'INFO';
    case Warning = 'WARNING';
    case Error = 'ERROR';
    case Security = 'SECURITY';
}
