<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AccountLoginStatus;
use App\Enums\AccountSessionStatus;
use App\Enums\AccountUsageStatus;
use App\Enums\AccountVerificationStatus;
use App\Models\Provider;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProviderAccountFactory extends Factory
{
    public function definition(): array
    {
        $email = 'account-'.uniqid().'@example.test';

        return [
            'provider_id' => Provider::factory(),
            'account_code' => 'ACC-'.random_int(100000, 999999),
            'email' => $email,
            'normalized_email' => mb_strtolower($email),
            'display_name' => 'Account '.uniqid(),
            'plan' => 'plus',
            'auth_driver' => 'codex',
            'credential_reference' => null,
            'login_status' => AccountLoginStatus::Pending,
            'verification_status' => AccountVerificationStatus::Unknown,
            'session_status' => AccountSessionStatus::Unknown,
            'usage_status' => AccountUsageStatus::Unknown,
            'enabled' => true,
            'priority' => 100,
            'browser_profile_path' => null,
            'codex_home_path' => null,
            'metadata' => [],
        ];
    }

    public function connected(): self
    {
        return $this->state(fn () => ['login_status' => AccountLoginStatus::Connected, 'session_status' => AccountSessionStatus::Healthy]);
    }

    public function pending(): self
    {
        return $this->state(fn () => ['login_status' => AccountLoginStatus::Pending]);
    }

    public function disabled(): self
    {
        return $this->state(fn () => ['enabled' => false, 'login_status' => AccountLoginStatus::Disabled]);
    }

    public function rateLimited(): self
    {
        return $this->state(fn () => [
            'login_status' => AccountLoginStatus::RateLimited,
            'session_status' => AccountSessionStatus::Healthy,
            'cooldown_until' => now()->addHour(),
        ]);
    }

    public function usageRateLimited(): self
    {
        return $this->state(fn () => [
            'login_status' => AccountLoginStatus::Connected,
            'session_status' => AccountSessionStatus::Healthy,
            'usage_status' => AccountUsageStatus::RateLimited,
            'usage_retry_at' => now()->addHour(),
            'usage_message' => 'Codex usage limit reached.',
        ]);
    }

    public function verificationRequired(): self
    {
        return $this->state(fn () => ['verification_status' => AccountVerificationStatus::MfaRequired]);
    }

    public function sessionExpired(): self
    {
        return $this->state(fn () => ['session_status' => AccountSessionStatus::Expired]);
    }
}
