<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\AccountLoginStatus;
use App\Enums\AccountSessionStatus;
use App\Models\ProviderAccount;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class AccountStatusCommand extends Command
{
    protected $signature = 'laclong:account:status {accountCode}';

    protected $description = 'Show safe account status details.';

    public function handle(): int
    {
        $account = ProviderAccount::query()->where('account_code', $this->argument('accountCode'))->firstOrFail();
        $timezone = (string) config('app.timezone');
        $loginStatus = $account->getAttribute('login_status') instanceof AccountLoginStatus
            ? $account->getAttribute('login_status')
            : AccountLoginStatus::from((string) $account->getAttribute('login_status'));
        $sessionStatus = $account->getAttribute('session_status') instanceof AccountSessionStatus
            ? $account->getAttribute('session_status')
            : AccountSessionStatus::from((string) $account->getAttribute('session_status'));
        $cooldownUntil = $account->getAttribute('cooldown_until');
        $retryAfter = $cooldownUntil === null
            ? ''
            : CarbonImmutable::parse($cooldownUntil)->setTimezone($timezone)->format("Y-m-d H:i:s {$timezone}");

        $this->line("Account: {$account->account_code}");
        $this->line('Login status: '.$loginStatus->value);
        $this->line('Session status: '.$sessionStatus->value);
        $this->line('Retry after: '.$retryAfter);

        return self::SUCCESS;
    }
}
