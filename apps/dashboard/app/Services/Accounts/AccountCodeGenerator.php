<?php

declare(strict_types=1);

namespace App\Services\Accounts;

use App\Models\ProviderAccount;

class AccountCodeGenerator
{
    /** Generates the next account code while the caller holds a transaction lock. */
    public function next(): string
    {
        $last = ProviderAccount::query()
            ->withTrashed()
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('account_code');

        $number = $last && preg_match('/ACC-(\d+)/', (string) $last, $matches)
            ? ((int) $matches[1]) + 1
            : 1;

        do {
            $code = sprintf('ACC-%06d', $number++);
        } while (ProviderAccount::query()->withTrashed()->where('account_code', $code)->exists());

        return $code;
    }
}
