<?php

declare(strict_types=1);

namespace App\Http\Requests;

class BulkProviderAccountActionRequest extends BulkAccountCheckRequest
{
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['action'][0] = 'sometimes';

        return $rules;
    }
}
