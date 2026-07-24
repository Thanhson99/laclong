<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AccountLoginStatus;
use App\Enums\AccountSessionStatus;
use App\Enums\AccountVerificationStatus;
use App\Models\Provider;
use App\Services\Accounts\ProviderAccountService;
use Illuminate\Database\Seeder;

class ProviderAccountSeeder extends Seeder
{
    public function run(): void
    {
        $provider = Provider::query()->where('slug', 'openai-codex')->firstOrFail();
        $service = app(ProviderAccountService::class);

        collect([
            ['account1@example.test', AccountLoginStatus::Pending, AccountSessionStatus::Unknown, true],
            ['account2@example.test', AccountLoginStatus::Connected, AccountSessionStatus::Healthy, true],
            ['account3@example.test', AccountLoginStatus::ReauthRequired, AccountSessionStatus::Expired, true],
            ['account4@example.test', AccountLoginStatus::RateLimited, AccountSessionStatus::Healthy, true],
            ['account5@example.test', AccountLoginStatus::Disabled, AccountSessionStatus::Unknown, false],
        ])->each(function (array $row, int $index) use ($provider, $service): void {
            $account = $service->create([
                'provider_id' => $provider->id,
                'email' => $row[0],
                'display_name' => 'Development account '.($index + 1),
                'plan' => 'plus',
                'priority' => ($index + 1) * 10,
                'enabled' => $row[3],
                'notes' => 'Seeded sample account without credentials.',
            ]);

            $code = sprintf('ACC-%03d', $index + 1);
            $paths = $service->createAccountDirectories($code);

            $account->forceFill([
                'account_code' => $code,
                'browser_profile_path' => $paths['browser'],
                'codex_home_path' => $paths['codex'],
                'login_status' => $row[1],
                'session_status' => $row[2],
                'verification_status' => $row[1] === AccountLoginStatus::ReauthRequired
                    ? AccountVerificationStatus::MfaRequired
                    : AccountVerificationStatus::Unknown,
            ])->save();
        });
    }
}
