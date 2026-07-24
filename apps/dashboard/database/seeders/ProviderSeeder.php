<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Provider;
use Illuminate\Database\Seeder;

class ProviderSeeder extends Seeder
{
    public function run(): void
    {
        collect([
            ['OpenAI Codex', 'openai-codex', 'codex', 'https://chatgpt.com', 'enabled', ['account_login_supported' => true]],
            ['Anthropic', 'anthropic', 'api', 'https://console.anthropic.com', 'planned', ['account_login_supported' => false]],
            ['Google Gemini', 'google-gemini', 'api', 'https://aistudio.google.com', 'planned', ['account_login_supported' => false]],
            ['OpenRouter', 'openrouter', 'api', 'https://openrouter.ai', 'planned', ['account_login_supported' => false]],
            ['Ollama', 'ollama', 'local', 'http://ollama:11434', 'planned', ['account_login_supported' => false]],
        ])->each(fn (array $provider) => Provider::query()->updateOrCreate(
            ['slug' => $provider[1]],
            [
                'name' => $provider[0],
                'type' => $provider[2],
                'base_url' => $provider[3],
                'status' => $provider[4],
                'configuration' => $provider[5],
                'metadata' => [],
            ],
        ));
    }
}
