<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AccountJobType;
use App\Enums\AccountLoginMode;
use App\Models\Provider;
use App\Models\ProviderAccount;
use App\Services\Accounts\AccountLoginService;
use App\Services\Accounts\ProviderAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AccountQuickLoginController extends Controller
{
    public function store(Request $request, ProviderAccountService $accounts, AccountLoginService $logins): RedirectResponse
    {
        $data = $request->validate([
            'account_id' => ['nullable', 'required_without:email', 'integer', 'exists:provider_accounts,id'],
            'email' => ['nullable', 'required_without:account_id', 'email', 'max:255'],
        ]);

        $account = isset($data['account_id'])
            ? ProviderAccount::query()->findOrFail($data['account_id'])
            : $accounts->create([
                'provider_id' => Provider::query()->where('slug', 'openai-codex')->value('id') ?? Provider::query()->value('id'),
                'email' => $data['email'] ?? '',
                'priority' => 100,
                'enabled' => true,
            ]);

        $logins->queue($account, AccountJobType::Login, AccountLoginMode::Manual);

        return redirect()->route('accounts.show', $account)->with('status', 'Account saved and manual login queued.');
    }
}
