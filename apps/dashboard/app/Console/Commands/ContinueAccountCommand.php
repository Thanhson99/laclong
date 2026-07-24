<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\AccountJobType;
use App\Models\ProviderAccount;
use App\Services\Accounts\AccountLoginService;
use Illuminate\Console\Command;

class ContinueAccountCommand extends Command
{
    protected $signature = 'laclong:account:continue {accountCode}';

    protected $description = 'Queue one account continue-verification job.';

    public function handle(AccountLoginService $logins): int
    {
        $account = ProviderAccount::query()->where('account_code', $this->argument('accountCode'))->firstOrFail();
        $logins->queue($account, AccountJobType::ContinueVerification);
        $this->info('Account continue-verification job queued.');

        return self::SUCCESS;
    }
}
