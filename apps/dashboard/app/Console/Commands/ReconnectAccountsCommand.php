<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\AccountJobType;
use App\Models\ProviderAccount;
use App\Services\Accounts\AccountLoginService;
use Illuminate\Console\Command;

class ReconnectAccountsCommand extends Command
{
    protected $signature = 'laclong:accounts:reconnect {--status=REAUTH_REQUIRED}';

    protected $description = 'Queue account reconnect jobs by login status.';

    public function handle(AccountLoginService $logins): int
    {
        ProviderAccount::query()
            ->enabled()
            ->where('login_status', $this->option('status'))
            ->orderedByPriority()
            ->each(fn (ProviderAccount $account) => $logins->queue($account, AccountJobType::Reconnect));

        $this->info('Account reconnect jobs queued.');

        return self::SUCCESS;
    }
}
