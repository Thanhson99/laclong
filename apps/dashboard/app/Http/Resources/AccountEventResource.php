<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\AccountEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AccountEventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $event = $this->resource;

        if (! $event instanceof AccountEvent) {
            return [];
        }

        return [
            'id' => $event->id,
            'event_type' => $event->event_type,
            'severity' => $this->enumValue($event->getAttribute('severity')),
            'message' => $event->message,
            'context' => $event->context,
            'created_at' => $event->created_at,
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
