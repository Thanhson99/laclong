<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model exposed by an upstream provider.
 */
class ProviderModel extends Model
{
    protected $table = 'models';

    protected $fillable = [
        'provider_id',
        'name',
        'slug',
        'provider_model_id',
        'capabilities',
        'context_window',
        'status',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'capabilities' => 'array',
            'context_window' => 'integer',
            'metadata' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Provider, $this>
     */
    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }
}
