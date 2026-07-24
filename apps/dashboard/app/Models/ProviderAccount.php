<?php

namespace App\Models;

use App\Enums\AccountLoginStatus;
use App\Enums\AccountSessionStatus;
use App\Enums\AccountUsageStatus;
use App\Enums\AccountVerificationStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Provider account metadata backed by external credential storage.
 */
class ProviderAccount extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'provider_id',
        'account_code',
        'email',
        'normalized_email',
        'display_name',
        'plan',
        'auth_driver',
        'credential_reference',
        'login_status',
        'verification_status',
        'session_status',
        'usage_status',
        'usage_checked_at',
        'usage_reset_at',
        'usage_retry_at',
        'usage_error_code',
        'usage_message',
        'enabled',
        'priority',
        'browser_profile_path',
        'codex_home_path',
        'cooldown_until',
        'last_login_at',
        'last_checked_at',
        'last_success_at',
        'last_used_at',
        'last_error_code',
        'last_error_message',
        'metadata',
    ];

    protected $hidden = [
        'credential_reference',
        'browser_profile_path',
        'codex_home_path',
    ];

    protected function casts(): array
    {
        return [
            'login_status' => AccountLoginStatus::class,
            'verification_status' => AccountVerificationStatus::class,
            'session_status' => AccountSessionStatus::class,
            'usage_status' => AccountUsageStatus::class,
            'enabled' => 'boolean',
            'usage_checked_at' => 'datetime',
            'usage_reset_at' => 'datetime',
            'usage_retry_at' => 'datetime',
            'cooldown_until' => 'datetime',
            'last_login_at' => 'datetime',
            'last_checked_at' => 'datetime',
            'last_success_at' => 'datetime',
            'last_used_at' => 'datetime',
            'metadata' => 'array',
            'priority' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Provider, $this>
     */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    /** @return HasMany<AccountUsageSnapshot, $this> */
    public function usageSnapshots(): HasMany
    {
        return $this->hasMany(AccountUsageSnapshot::class);
    }

    /**
     * @return HasMany<AccountLoginJob, $this>
     */
    public function loginJobs(): HasMany
    {
        return $this->hasMany(AccountLoginJob::class);
    }

    /**
     * @return HasMany<AccountEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(AccountEvent::class);
    }

    public function scopeEnabled(Builder $query): Builder
    {
        return $query->where('enabled', true);
    }

    public function scopeConnected(Builder $query): Builder
    {
        return $query->where('login_status', AccountLoginStatus::Connected);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('login_status', AccountLoginStatus::Pending);
    }

    public function scopeReauthenticationRequired(Builder $query): Builder
    {
        return $query->where('login_status', AccountLoginStatus::ReauthRequired);
    }

    public function scopeVerificationRequired(Builder $query): Builder
    {
        return $query->whereIn('verification_status', [
            AccountVerificationStatus::Required,
            AccountVerificationStatus::CaptchaRequired,
            AccountVerificationStatus::MfaRequired,
            AccountVerificationStatus::EmailVerificationRequired,
            AccountVerificationStatus::DeviceConfirmationRequired,
        ]);
    }

    public function scopeSessionExpired(Builder $query): Builder
    {
        return $query->where('session_status', AccountSessionStatus::Expired);
    }

    public function scopeUsageAvailable(Builder $query): Builder
    {
        return $query->where('usage_status', AccountUsageStatus::Available);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('enabled', true)
            ->where('login_status', AccountLoginStatus::Connected)
            ->where('session_status', AccountSessionStatus::Healthy)
            ->whereNotIn('usage_status', [
                AccountUsageStatus::RateLimited,
                AccountUsageStatus::Exhausted,
                AccountUsageStatus::Error,
            ])
            ->where(function (Builder $query): void {
                $query->whereNull('cooldown_until')->orWhere('cooldown_until', '<=', now());
            })
            ->whereNotIn('id', AccountLoginJob::query()->active()->select('provider_account_id'));
    }

    public function scopeOrderedByPriority(Builder $query): Builder
    {
        return $query->orderBy('priority')->orderBy('account_code');
    }

    public function hasActiveJob(): bool
    {
        return $this->loginJobs()->active()->exists();
    }

    public function isAvailableForRouting(): bool
    {
        $usageStatus = $this->usageStatus($this->getAttribute('usage_status'));
        $cooldownUntil = $this->getAttribute('cooldown_until');

        return $this->enabled
            && $this->loginStatus($this->getAttribute('login_status')) === AccountLoginStatus::Connected
            && $this->sessionStatus($this->getAttribute('session_status')) === AccountSessionStatus::Healthy
            && ! in_array($usageStatus, [
                AccountUsageStatus::RateLimited,
                AccountUsageStatus::Exhausted,
                AccountUsageStatus::Error,
            ], true)
            && ($cooldownUntil === null || CarbonImmutable::parse($cooldownUntil)->lte(now()))
            && ! $this->hasActiveJob();
    }

    private function loginStatus(mixed $value): AccountLoginStatus
    {
        return $value instanceof AccountLoginStatus ? $value : AccountLoginStatus::from((string) $value);
    }

    private function sessionStatus(mixed $value): AccountSessionStatus
    {
        return $value instanceof AccountSessionStatus ? $value : AccountSessionStatus::from((string) $value);
    }

    private function usageStatus(mixed $value): AccountUsageStatus
    {
        return $value instanceof AccountUsageStatus ? $value : AccountUsageStatus::tryFrom((string) $value) ?? AccountUsageStatus::Unknown;
    }
}
