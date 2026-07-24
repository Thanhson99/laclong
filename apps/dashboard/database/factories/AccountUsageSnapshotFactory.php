<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ProviderAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

class AccountUsageSnapshotFactory extends Factory
{
    public function definition(): array
    {
        return [
            'provider_account_id' => ProviderAccount::factory(),
            'limit_type' => 'daily',
            'used_value' => 0,
            'remaining_value' => null,
            'used_percent' => null,
            'reset_at' => null,
            'source' => 'seed',
            'raw_metadata' => [],
            'recorded_at' => now(),
        ];
    }
}
