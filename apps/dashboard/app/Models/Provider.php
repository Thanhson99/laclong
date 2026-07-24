<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * AI provider configured for gateway routing.
 */
class Provider extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'type',
        'status',
        'base_url',
        'configuration',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'configuration' => 'array',
            'metadata' => 'array',
        ];
    }

    /**
     * @return HasMany<ProviderAccount, $this>
     */
    public function accounts(): HasMany
    {
        return $this->hasMany(ProviderAccount::class);
    }

    /**
     * @return HasMany<ProviderModel, $this>
     */
    public function models(): HasMany
    {
        return $this->hasMany(ProviderModel::class);
    }
}
