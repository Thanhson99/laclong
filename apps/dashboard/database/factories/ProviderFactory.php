<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ProviderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Provider '.uniqid(),
            'slug' => 'provider-'.uniqid(),
            'type' => 'api',
            'base_url' => 'https://example.test',
            'status' => 'enabled',
            'configuration' => [],
            'metadata' => [],
        ];
    }
}
