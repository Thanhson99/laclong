<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AccountLoginJob;
use App\Models\Provider;
use App\Models\ProviderAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AccountManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_list_page_loads_with_summary_counts(): void
    {
        ProviderAccount::factory()->connected()->create();
        ProviderAccount::factory()->pending()->create();

        $this->get('/accounts')
            ->assertOk()
            ->assertSee('Provider Accounts')
            ->assertSee('Connected')
            ->assertSee('Pending');
    }

    public function test_account_ui_shows_rate_limited_retry_time(): void
    {
        $account = ProviderAccount::factory()->usageRateLimited()->create([
            'account_code' => 'ACC-123456',
            'usage_retry_at' => '2026-08-14 11:54:00',
        ]);

        $this->get('/accounts?usage_status=RATE_LIMITED')
            ->assertOk()
            ->assertSee('Rate limited')
            ->assertSee('Retry: August 14, 2026 11:54 AM');

        $this->get("/accounts/{$account->account_code}")
            ->assertOk()
            ->assertSee('RATE LIMITED')
            ->assertSee('Retry time: August 14, 2026 11:54 AM')
            ->assertSee('HEALTHY')
            ->assertDontSee('Connect manually');
    }

    public function test_account_filter_by_email_works(): void
    {
        ProviderAccount::factory()->create(['email' => 'needle@example.test']);
        ProviderAccount::factory()->create(['email' => 'other@example.test']);

        $this->get('/accounts?search=needle')
            ->assertOk()
            ->assertSee('needle@example.test')
            ->assertDontSee('other@example.test');
    }

    public function test_account_create_succeeds_with_generated_code(): void
    {
        $provider = Provider::factory()->create();
        config(['accounts.storage_root' => storage_path('framework/testing/accounts')]);

        $this->post('/accounts', [
            'provider_id' => $provider->id,
            'email' => 'new@example.test',
            'display_name' => 'New Account',
            'plan' => 'plus',
            'priority' => 5,
            'enabled' => true,
            'notes' => 'Local test',
        ])->assertRedirect();

        $this->assertDatabaseHas('provider_accounts', [
            'account_code' => 'ACC-000001',
            'email' => 'new@example.test',
            'normalized_email' => 'new@example.test',
        ]);
    }

    public function test_duplicate_email_opens_existing_account_without_duplicate(): void
    {
        $provider = Provider::factory()->create();
        config(['accounts.storage_root' => storage_path('framework/testing/accounts')]);

        $existing = ProviderAccount::factory()->create([
            'provider_id' => $provider->id,
            'email' => 'User@Example.Test',
            'normalized_email' => 'user@example.test',
        ]);

        $this->post('/accounts', [
            'provider_id' => $provider->id,
            'email' => ' user@example.test ',
            'priority' => 100,
            'enabled' => true,
        ])->assertRedirect(route('accounts.show', $existing));

        $this->assertSame(1, ProviderAccount::query()->where('provider_id', $provider->id)->where('normalized_email', 'user@example.test')->count());
    }

    public function test_manual_login_action_creates_login_job_without_credentials(): void
    {
        Queue::fake();
        $account = ProviderAccount::factory()->pending()->create();

        $this->post("/accounts/{$account->account_code}/login/manual")->assertRedirect();

        $this->assertDatabaseHas('account_login_jobs', [
            'provider_account_id' => $account->id,
            'type' => 'LOGIN',
            'status' => 'QUEUED',
        ]);
        $this->assertArrayNotHasKey('credential', AccountLoginJob::query()->firstOrFail()->metadata ?? []);
    }

    public function test_bulk_checks_queue_valid_accounts_and_skip_disabled(): void
    {
        Queue::fake();
        $enabled = ProviderAccount::factory()->pending()->create();
        $disabled = ProviderAccount::factory()->disabled()->create();

        $this->post('/accounts/bulk-actions', [
            'account_ids' => [$enabled->id, $disabled->id],
            'action' => 'check',
        ])->assertRedirect();

        $this->assertDatabaseHas('account_login_jobs', ['provider_account_id' => $enabled->id, 'type' => 'CHECK_SESSION']);
        $this->assertDatabaseMissing('account_login_jobs', ['provider_account_id' => $disabled->id]);
    }

    public function test_check_usage_requires_healthy_session(): void
    {
        Queue::fake();
        $healthy = ProviderAccount::factory()->connected()->create();
        $expired = ProviderAccount::factory()->sessionExpired()->create();

        $this->post('/accounts/bulk/check-usage', [
            'account_ids' => [$healthy->id, $expired->id],
        ])->assertRedirect()->assertSessionHas('status', 'Queued: 1 Skipped: 1 Failed: 0');

        $this->assertDatabaseHas('account_login_jobs', ['provider_account_id' => $healthy->id, 'type' => 'CHECK_USAGE']);
        $this->assertDatabaseMissing('account_login_jobs', ['provider_account_id' => $expired->id, 'type' => 'CHECK_USAGE']);
    }

    public function test_validation_action_creates_validation_job(): void
    {
        Queue::fake();
        $account = ProviderAccount::factory()->connected()->create();

        $this->post("/accounts/{$account->account_code}/validate")->assertRedirect();

        $this->assertDatabaseHas('account_login_jobs', [
            'provider_account_id' => $account->id,
            'type' => 'VALIDATE',
            'status' => 'QUEUED',
        ]);
    }

    public function test_bulk_manual_login_is_not_allowed(): void
    {
        $account = ProviderAccount::factory()->pending()->create();

        $this->post('/accounts/bulk-actions', [
            'account_ids' => [$account->id],
            'action' => 'connect',
        ])->assertSessionHasErrors('action');
    }

    public function test_csv_preview_reports_invalid_rows(): void
    {
        Provider::factory()->create(['slug' => 'openai-codex']);
        $file = UploadedFile::fake()->createWithContent('accounts.csv', "email,provider,display_name,plan,priority,enabled,notes\nbad,openai-codex,Bad,plus,10,true,No\n");

        $this->post('/accounts/import', ['csv' => $file])
            ->assertOk()
            ->assertSee('Invalid email');
    }
}
