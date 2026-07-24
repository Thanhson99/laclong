<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\AccountUsageSnapshot;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AccountUsageSnapshotResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $snapshot = $this->resource;

        if (! $snapshot instanceof AccountUsageSnapshot) {
            return [];
        }

        return [
            'id' => $snapshot->id,
            'limit_type' => $snapshot->limit_type,
            'used_value' => $snapshot->used_value,
            'remaining_value' => $snapshot->remaining_value,
            'used_percent' => $snapshot->used_percent,
            'reset_at' => $snapshot->reset_at,
            'source' => $snapshot->source,
            'recorded_at' => $snapshot->recorded_at,
        ];
    }
}
