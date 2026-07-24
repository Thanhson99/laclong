<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AccountJobType;
use App\Enums\AccountLoginMode;
use App\Http\Requests\StartManualLoginRequest;
use App\Models\ProviderAccount;
use App\Services\Accounts\AccountLoginService;
use Illuminate\Http\RedirectResponse;

class AccountLoginController extends Controller
{
    public function connect(StartManualLoginRequest $request, ProviderAccount $account, AccountLoginService $logins): RedirectResponse
    {
        $logins->queue($account, AccountJobType::Login, AccountLoginMode::Manual);

        return back()->with('status', 'Manual login job queued.');
    }

    public function connectStoredCredential(ProviderAccount $account, AccountLoginService $logins): RedirectResponse
    {
        $logins->queue($account, AccountJobType::Login, AccountLoginMode::StoredCredential);

        return back()->with('status', 'Stored credential login job queued.');
    }

    public function reconnect(ProviderAccount $account, AccountLoginService $logins): RedirectResponse
    {
        $logins->queue($account, AccountJobType::Reconnect, AccountLoginMode::Manual);

        return back()->with('status', 'Reconnect job queued.');
    }

    public function continueVerification(ProviderAccount $account, AccountLoginService $logins): RedirectResponse
    {
        $logins->queue($account, AccountJobType::ContinueVerification);

        return back()->with('status', 'Continue verification job queued.');
    }
}
