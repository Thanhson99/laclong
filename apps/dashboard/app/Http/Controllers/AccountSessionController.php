<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\CheckAccountSessionRequest;
use App\Models\ProviderAccount;
use App\Services\Accounts\AccountSessionService;
use Illuminate\Http\RedirectResponse;

class AccountSessionController extends Controller
{
    public function check(CheckAccountSessionRequest $request, ProviderAccount $account, AccountSessionService $sessions): RedirectResponse
    {
        $sessions->check($account);

        return back()->with('status', 'Session check queued.');
    }

    public function testCodex(CheckAccountSessionRequest $request, ProviderAccount $account, AccountSessionService $sessions): RedirectResponse
    {
        $sessions->testCodex($account);

        return back()->with('status', 'Codex smoke test queued.');
    }
}
