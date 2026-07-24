<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AccountEventSeverity;
use App\Models\ProviderAccount;
use App\Services\Accounts\AccountEventService;
use Illuminate\Database\Seeder;

class AccountEventSeeder extends Seeder
{
    public function run(): void
    {
        $events = app(AccountEventService::class);

        ProviderAccount::query()->with('loginJobs')->get()->each(function (ProviderAccount $account) use ($events): void {
            $events->record($account, 'SEED_STATUS', 'Seed account status is available for dashboard development.', AccountEventSeverity::Info);

            if ($account->loginJobs->isNotEmpty()) {
                $events->record($account, 'SEED_JOB', 'Seed login job created for dashboard history.', AccountEventSeverity::Info, job: $account->loginJobs->first());
            }
        });
    }
}
