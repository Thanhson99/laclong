<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AccountEventSeverity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountEvent extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'provider_account_id',
        'account_login_job_id',
        'event_type',
        'severity',
        'message',
        'context',
    ];

    protected function casts(): array
    {
        return [
            'severity' => AccountEventSeverity::class,
            'context' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<ProviderAccount, $this> */
    public function providerAccount(): BelongsTo
    {
        return $this->belongsTo(ProviderAccount::class);
    }

    /** @return BelongsTo<AccountLoginJob, $this> */
    public function loginJob(): BelongsTo
    {
        return $this->belongsTo(AccountLoginJob::class, 'account_login_job_id');
    }
}
