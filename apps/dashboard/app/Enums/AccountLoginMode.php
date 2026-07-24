<?php

declare(strict_types=1);

namespace App\Enums;

enum AccountLoginMode: string
{
    case Manual = 'manual';
    case StoredCredential = 'stored_credential';
}
