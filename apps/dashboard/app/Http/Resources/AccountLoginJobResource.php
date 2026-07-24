<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\AccountLoginJob;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AccountLoginJobResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $job = $this->resource;

        if (! $job instanceof AccountLoginJob) {
            return [];
        }

        return [
            'id' => $job->id,
            'job_uuid' => $job->job_uuid,
            'type' => $this->enumValue($job->getAttribute('type')),
            'status' => $this->enumValue($job->getAttribute('status')),
            'requires_user_action' => $job->requires_user_action,
            'verification_type' => $job->verification_type,
            'started_at' => $job->started_at,
            'finished_at' => $job->finished_at,
            'error_code' => $job->error_code,
            'error_message' => $job->error_message,
        ];
    }

    private function enumValue(mixed $value): ?string
    {
        if ($value instanceof \BackedEnum) {
            return (string) $value->value;
        }

        return is_string($value) ? $value : null;
    }
}
