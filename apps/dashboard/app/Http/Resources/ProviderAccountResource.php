<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\ProviderAccount;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProviderAccountResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $account = $this->resource;

        if (! $account instanceof ProviderAccount) {
            return [];
        }

        return [
            'id' => $account->id,
            'account_code' => $account->account_code,
            'email' => $account->email,
            'display_name' => $account->display_name,
            'provider' => $this->whenLoaded('provider'),
            'plan' => $account->plan,
            'login_status' => $this->enumValue($account->getAttribute('login_status')),
            'verification_status' => $this->enumValue($account->getAttribute('verification_status')),
            'session_status' => $this->enumValue($account->getAttribute('session_status')),
            'enabled' => $account->enabled,
            'priority' => $account->priority,
            'credential_configured' => $account->credential_reference !== null,
            'last_checked_at' => $account->last_checked_at,
            'last_success_at' => $account->last_success_at,
            'cooldown_until' => $account->cooldown_until,
            'last_error_code' => $account->last_error_code,
            'created_at' => $account->created_at,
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
