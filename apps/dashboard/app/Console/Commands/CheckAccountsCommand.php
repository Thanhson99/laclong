<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\AccountLoginStatus;
use App\Models\ProviderAccount;
use App\Services\Accounts\AccountSessionService;
use Illuminate\Console\Command;

class CheckAccountsCommand extends Command
{
    protected $signature = 'laclong:accounts:check {--status=} {--account=}';

    protected $description = 'Queue account session checks.';

    public function handle(AccountSessionService $sessions): int
    {
        $query = ProviderAccount::query()->enabled()->orderedByPriority();

        if ($this->option('status')) {
            $query->where('login_status', $this->option('status'));
        }

        if ($this->option('status') === AccountLoginStatus::RateLimited->value) {
            $query->where(fn ($query) => $query->whereNull('cooldown_until')->orWhere('cooldown_until', '<=', now()));
        }

        if ($this->option('account')) {
            $query->where('account_code', $this->option('account'));
        }

        $query->each(fn (ProviderAccount $account) => $sessions->check($account));
        $this->info('Account session checks queued.');

        return self::SUCCESS;
    }
}
