<?php

declare(strict_types=1);

namespace App\Services\Accounts;

use App\Enums\AccountEventSeverity;
use App\Enums\AccountLoginStatus;
use App\Enums\AccountSessionStatus;
use App\Enums\AccountVerificationStatus;
use App\Exceptions\InvalidAccountStateTransitionException;
use App\Models\AccountLoginJob;
use App\Models\ProviderAccount;

class AccountStateTransitionService
{
    public function __construct(private readonly AccountEventService $events) {}

    /** Transitions login status and records the status event. */
    public function login(ProviderAccount $account, AccountLoginStatus $to, ?AccountLoginJob $job = null, array $context = []): void
    {
        $from = $this->loginStatus($account->getAttribute('login_status'));
        if ($to !== AccountLoginStatus::Disabled && ! $this->allowed($from, $to, $this->loginTransitions())) {
            throw InvalidAccountStateTransitionException::forTransition('login_status', $from->value, $to->value);
        }

        $account->forceFill(['login_status' => $to, 'enabled' => $to !== AccountLoginStatus::Disabled])->save();
        $this->events->record($account, 'LOGIN_STATUS_CHANGED', "Login status changed from {$from->value} to {$to->value}.", AccountEventSeverity::Info, $context, $job);
    }

    /** Transitions session status and records the status event. */
    public function session(ProviderAccount $account, AccountSessionStatus $to, ?AccountLoginJob $job = null): void
    {
        $from = $this->sessionStatus($account->getAttribute('session_status'));
        if (! $this->allowed($from, $to, $this->sessionTransitions())) {
            throw InvalidAccountStateTransitionException::forTransition('session_status', $from->value, $to->value);
        }

        $account->forceFill(['session_status' => $to, 'last_checked_at' => now()])->save();
        $this->events->record($account, 'SESSION_STATUS_CHANGED', "Session status changed from {$from->value} to {$to->value}.", job: $job);
    }

    /** Transitions verification status and records the status event. */
    public function verification(ProviderAccount $account, AccountVerificationStatus $to, ?AccountLoginJob $job = null): void
    {
        $from = $this->verificationStatus($account->getAttribute('verification_status'));
        if (! $this->allowed($from, $to, $this->verificationTransitions())) {
            throw InvalidAccountStateTransitionException::forTransition('verification_status', $from->value, $to->value);
        }

        $account->forceFill(['verification_status' => $to])->save();
        $this->events->record($account, 'VERIFICATION_STATUS_CHANGED', "Verification status changed from {$from->value} to {$to->value}.", job: $job);
    }

    /** Marks a specific verification requirement using valid intermediate transitions. */
    public function verificationRequired(ProviderAccount $account, AccountVerificationStatus $to, ?AccountLoginJob $job = null): void
    {
        $from = $this->verificationStatus($account->getAttribute('verification_status'));

        if ($from === AccountVerificationStatus::Unknown) {
            $this->verification($account, AccountVerificationStatus::Required, $job);
            $account->refresh();
        }

        if ($to !== AccountVerificationStatus::Required) {
            $this->verification($account, $to, $job);
        }
    }

    /** Marks verification complete using valid intermediate transitions. */
    public function verificationSucceeded(ProviderAccount $account, ?AccountLoginJob $job = null): void
    {
        $from = $this->verificationStatus($account->getAttribute('verification_status'));

        if ($from === AccountVerificationStatus::Unknown) {
            $this->verification($account, AccountVerificationStatus::NotRequired, $job);
            $account->refresh();
        }

        $from = $this->verificationStatus($account->getAttribute('verification_status'));
        if ($from !== AccountVerificationStatus::Verified) {
            $this->verification($account, AccountVerificationStatus::Verified, $job);
        }
    }

    /** Marks session revoked using valid intermediate transitions when needed. */
    public function sessionRevoked(ProviderAccount $account, ?AccountLoginJob $job = null): void
    {
        $from = $this->sessionStatus($account->getAttribute('session_status'));

        if ($from === AccountSessionStatus::Unknown) {
            $this->session($account, AccountSessionStatus::Healthy, $job);
            $account->refresh();
        }

        $this->session($account, AccountSessionStatus::Revoked, $job);
    }

    private function allowed(\BackedEnum $from, \BackedEnum $to, array $transitions): bool
    {
        return $from === $to || in_array($to, $transitions[$from->value] ?? [], true);
    }

    private function loginStatus(mixed $value): AccountLoginStatus
    {
        return $value instanceof AccountLoginStatus ? $value : AccountLoginStatus::from((string) $value);
    }

    private function sessionStatus(mixed $value): AccountSessionStatus
    {
        return $value instanceof AccountSessionStatus ? $value : AccountSessionStatus::from((string) $value);
    }

    private function verificationStatus(mixed $value): AccountVerificationStatus
    {
        return $value instanceof AccountVerificationStatus ? $value : AccountVerificationStatus::from((string) $value);
    }

    private function loginTransitions(): array
    {
        return [
            'PENDING' => [AccountLoginStatus::LoginQueued, AccountLoginStatus::Disabled],
            'LOGIN_QUEUED' => [AccountLoginStatus::LoginRunning, AccountLoginStatus::Disabled],
            'LOGIN_RUNNING' => [AccountLoginStatus::Connected, AccountLoginStatus::PasswordInvalid, AccountLoginStatus::ReauthRequired, AccountLoginStatus::RateLimited, AccountLoginStatus::Error, AccountLoginStatus::Disabled],
            'CONNECTED' => [AccountLoginStatus::ReauthRequired, AccountLoginStatus::RateLimited, AccountLoginStatus::Disabled],
            'REAUTH_REQUIRED' => [AccountLoginStatus::LoginQueued, AccountLoginStatus::RateLimited, AccountLoginStatus::Disabled],
            'RATE_LIMITED' => [AccountLoginStatus::LoginQueued, AccountLoginStatus::ReauthRequired, AccountLoginStatus::Connected, AccountLoginStatus::Disabled],
            'PASSWORD_INVALID' => [AccountLoginStatus::Disabled],
            'LOCKED' => [AccountLoginStatus::Disabled],
            'ERROR' => [AccountLoginStatus::Disabled],
            'DISABLED' => [AccountLoginStatus::Pending],
        ];
    }

    private function sessionTransitions(): array
    {
        return [
            'UNKNOWN' => [AccountSessionStatus::Missing, AccountSessionStatus::Healthy, AccountSessionStatus::Unavailable],
            'MISSING' => [AccountSessionStatus::Healthy, AccountSessionStatus::Unavailable],
            'HEALTHY' => [AccountSessionStatus::Missing, AccountSessionStatus::Expired, AccountSessionStatus::Revoked, AccountSessionStatus::Unavailable],
            'EXPIRED' => [AccountSessionStatus::Healthy, AccountSessionStatus::Missing, AccountSessionStatus::Unavailable],
            'REVOKED' => [AccountSessionStatus::Healthy, AccountSessionStatus::Missing, AccountSessionStatus::Unavailable],
            'UNAVAILABLE' => [AccountSessionStatus::Healthy, AccountSessionStatus::Missing, AccountSessionStatus::Expired, AccountSessionStatus::Revoked],
        ];
    }

    private function verificationTransitions(): array
    {
        return [
            'UNKNOWN' => [AccountVerificationStatus::NotRequired, AccountVerificationStatus::Required],
            'NOT_REQUIRED' => [AccountVerificationStatus::Verified],
            'REQUIRED' => [AccountVerificationStatus::CaptchaRequired, AccountVerificationStatus::MfaRequired, AccountVerificationStatus::EmailVerificationRequired, AccountVerificationStatus::DeviceConfirmationRequired, AccountVerificationStatus::Verified],
            'CAPTCHA_REQUIRED' => [AccountVerificationStatus::Verified],
            'MFA_REQUIRED' => [AccountVerificationStatus::Verified],
            'EMAIL_VERIFICATION_REQUIRED' => [AccountVerificationStatus::Verified],
            'DEVICE_CONFIRMATION_REQUIRED' => [AccountVerificationStatus::Verified],
            'VERIFIED' => [AccountVerificationStatus::Required],
        ];
    }
}
