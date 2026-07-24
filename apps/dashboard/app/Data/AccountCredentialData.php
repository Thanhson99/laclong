<?php

declare(strict_types=1);

namespace App\Data;

final readonly class AccountCredentialData
{
    public function __construct(
        public string $username,
        public string $password,
    ) {}
}
