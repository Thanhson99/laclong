<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountUsageSnapshot extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'provider_account_id',
        'limit_type',
        'used_value',
        'remaining_value',
        'used_percent',
        'reset_at',
        'source',
        'raw_metadata',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'used_value' => 'decimal:4',
            'remaining_value' => 'decimal:4',
            'used_percent' => 'decimal:2',
            'reset_at' => 'datetime',
            'raw_metadata' => 'array',
            'recorded_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<ProviderAccount, $this> */
    public function providerAccount(): BelongsTo
    {
        return $this->belongsTo(ProviderAccount::class);
    }
}
