<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Metadata-only request log for gateway observability.
 */
class RequestLog extends Model
{
    protected $fillable = [
        'request_id',
        'provider_id',
        'provider_account_id',
        'model_id',
        'status',
        'status_code',
        'input_tokens',
        'output_tokens',
        'latency_ms',
        'error_type',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'status_code' => 'integer',
            'input_tokens' => 'integer',
            'output_tokens' => 'integer',
            'latency_ms' => 'integer',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }
}
