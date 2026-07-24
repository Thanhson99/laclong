<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\ProviderAccount;
use App\Services\Accounts\AccountLoginService;
use Illuminate\Console\Command;

class ConnectAccountsCommand extends Command
{
    protected $signature = 'laclong:accounts:connect {--status=PENDING}';

    protected $description = 'Queue account login jobs by login status.';

    public function handle(AccountLoginService $logins): int
    {
        ProviderAccount::query()
            ->enabled()
            ->where('login_status', $this->option('status'))
            ->orderedByPriority()
            ->each(fn (ProviderAccount $account) => $logins->queue($account));

        $this->info('Account login jobs queued.');

        return self::SUCCESS;
    }
}
