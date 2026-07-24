<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AccountEventSeverity;
use App\Models\ProviderAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

class AccountEventFactory extends Factory
{
    public function definition(): array
    {
        return [
            'provider_account_id' => ProviderAccount::factory(),
            'event_type' => 'ACCOUNT_CREATED',
            'severity' => AccountEventSeverity::Info,
            'message' => 'Account event recorded.',
            'context' => [],
        ];
    }
}
