<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\AccountJobStatus;
use App\Enums\AccountJobType;
use App\Enums\AccountLoginStatus;
use App\Enums\AccountSessionStatus;
use App\Enums\AccountVerificationStatus;
use App\Exceptions\InvalidAccountStateTransitionException;
use App\Models\Provider;
use App\Models\ProviderAccount;
use App\Services\Accounts\AccountLoginService;
use App\Services\Accounts\AccountStateTransitionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ProviderAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_provider_account_belongs_to_provider_without_database_secrets(): void
    {
        $provider = Provider::query()->create([
            'name' => 'Mock Provider',
            'slug' => 'mock',
            'type' => 'mock',
            'status' => 'enabled',
            'configuration' => ['phase' => 'foundation'],
        ]);

        $account = ProviderAccount::query()->create([
            'provider_id' => $provider->id,
            'account_code' => 'ACC-000001',
            'email' => 'mock@example.test',
            'auth_driver' => 'codex',
            'priority' => 10,
            'enabled' => true,
            'login_status' => AccountLoginStatus::Pending,
            'verification_status' => AccountVerificationStatus::Unknown,
            'session_status' => AccountSessionStatus::Unknown,
            'metadata' => ['region' => 'local'],
        ]);

        $this->assertSame('mock', $account->provider->slug);
        $this->assertSame(['region' => 'local'], $account->metadata);
        $this->assertArrayNotHasKey('credential_reference', $account->toArray());
    }

    public function test_state_transition_rejects_invalid_login_transition(): void
    {
        $account = ProviderAccount::factory()->create(['login_status' => AccountLoginStatus::Pending]);

        $this->expectException(InvalidAccountStateTransitionException::class);

        app(AccountStateTransitionService::class)->login($account, AccountLoginStatus::Connected);
    }

    public function test_login_job_is_created_and_duplicate_active_job_is_rejected(): void
    {
        Queue::fake();
        $account = ProviderAccount::factory()->create(['login_status' => AccountLoginStatus::Pending]);
        $service = app(AccountLoginService::class);

        $job = $service->queue($account, AccountJobType::Login);

        $this->assertSame(AccountJobStatus::Queued, $job->status);
        $this->assertDatabaseHas('account_login_jobs', ['provider_account_id' => $account->id]);

        $this->expectException(\RuntimeException::class);
        $service->queue($account, AccountJobType::Login);
    }
}
