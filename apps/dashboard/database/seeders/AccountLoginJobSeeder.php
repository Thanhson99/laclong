<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AccountJobStatus;
use App\Enums\AccountJobType;
use App\Models\AccountLoginJob;
use App\Models\ProviderAccount;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AccountLoginJobSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = [AccountJobStatus::Succeeded, AccountJobStatus::Failed, AccountJobStatus::WaitingForUser];

        ProviderAccount::query()->take(3)->get()->each(function (ProviderAccount $account, int $index) use ($statuses): void {
            AccountLoginJob::query()->create([
                'provider_account_id' => $account->id,
                'job_uuid' => (string) Str::uuid(),
                'type' => AccountJobType::Login,
                'status' => $statuses[$index],
                'requires_user_action' => $statuses[$index] === AccountJobStatus::WaitingForUser,
                'verification_type' => $statuses[$index] === AccountJobStatus::WaitingForUser ? 'MFA_REQUIRED' : null,
                'attempt' => 1,
                'started_at' => now()->subMinutes(20 - $index),
                'finished_at' => $statuses[$index] === AccountJobStatus::WaitingForUser ? null : now()->subMinutes(10 - $index),
                'error_code' => $statuses[$index] === AccountJobStatus::Failed ? 'INVALID_PASSWORD' : null,
                'error_message' => $statuses[$index] === AccountJobStatus::Failed ? 'Sample failed login.' : null,
                'metadata' => ['seeded' => true],
            ]);
        });
    }
}
