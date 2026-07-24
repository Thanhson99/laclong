<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\AccountJobType;
use App\Enums\AccountLoginMode;
use App\Models\ProviderAccount;
use App\Services\Accounts\AccountLoginService;
use Illuminate\Console\Command;

class LoginAccountCommand extends Command
{
    protected $signature = 'laclong:account:login {accountCode} {--manual} {--stored-credential}';

    protected $description = 'Queue one account login job.';

    public function handle(AccountLoginService $logins): int
    {
        $account = ProviderAccount::query()->where('account_code', $this->argument('accountCode'))->firstOrFail();
        $mode = $this->option('stored-credential') ? AccountLoginMode::StoredCredential : AccountLoginMode::Manual;

        $logins->queue($account, AccountJobType::Login, $mode);
        $this->info('Account login job queued.');

        return self::SUCCESS;
    }
}
