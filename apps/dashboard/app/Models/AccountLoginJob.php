<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AccountJobStatus;
use App\Enums\AccountJobType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccountLoginJob extends Model
{
    use HasFactory;

    protected $fillable = [
        'provider_account_id',
        'job_uuid',
        'type',
        'status',
        'worker_job_id',
        'requires_user_action',
        'verification_type',
        'attempt',
        'started_at',
        'finished_at',
        'error_code',
        'error_message',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'type' => AccountJobType::class,
            'status' => AccountJobStatus::class,
            'requires_user_action' => 'boolean',
            'attempt' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    /** @return BelongsTo<ProviderAccount, $this> */
    public function providerAccount(): BelongsTo
    {
        return $this->belongsTo(ProviderAccount::class);
    }

    /** @return HasMany<AccountEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(AccountEvent::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [
            AccountJobStatus::Queued,
            AccountJobStatus::Dispatched,
            AccountJobStatus::Running,
            AccountJobStatus::WaitingForUser,
        ]);
    }
}
