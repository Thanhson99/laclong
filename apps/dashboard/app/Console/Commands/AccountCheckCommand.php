<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\ProviderAccount;
use App\Services\Accounts\AccountSessionService;
use Illuminate\Console\Command;

class AccountCheckCommand extends Command
{
    protected $signature = 'laclong:account:check {accountCode}';

    protected $description = 'Queue one account login status check when cooldown permits.';

    public function handle(AccountSessionService $sessions): int
    {
        $account = ProviderAccount::query()->where('account_code', $this->argument('accountCode'))->firstOrFail();
        $before = $account->loginJobs()->count();

        $sessions->check($account);

        if ($account->loginJobs()->count() === $before) {
            $this->warn('Account check skipped while cooldown is active.');

            return self::SUCCESS;
        }

        $this->info('Account status check queued.');

        return self::SUCCESS;
    }
}
