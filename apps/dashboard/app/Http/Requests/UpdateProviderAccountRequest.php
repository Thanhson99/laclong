<?php

declare(strict_types=1);

namespace App\Http\Requests;

class UpdateProviderAccountRequest extends StoreProviderAccountRequest
{
    public function rules(): array
    {
        $rules = parent::rules();
        unset($rules['provider_id']);

        return $rules;
    }
}
