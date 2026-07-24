<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AccountJobStatus;
use App\Enums\AccountJobType;
use App\Models\ProviderAccount;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class AccountLoginJobFactory extends Factory
{
    public function definition(): array
    {
        return [
            'provider_account_id' => ProviderAccount::factory(),
            'job_uuid' => (string) Str::uuid(),
            'type' => AccountJobType::Login,
            'status' => AccountJobStatus::Queued,
            'attempt' => 1,
            'metadata' => [],
        ];
    }
}
