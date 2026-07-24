<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Data\AccountCredentialData;
use App\Http\Requests\StoreAccountCredentialRequest;
use App\Models\ProviderAccount;
use App\Services\Accounts\AccountCredentialService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AccountCredentialController extends Controller
{
    public function edit(ProviderAccount $account): View
    {
        return view('accounts.credential', ['account' => $account]);
    }

    public function store(StoreAccountCredentialRequest $request, ProviderAccount $account, AccountCredentialService $credentials): RedirectResponse
    {
        $data = $request->validated();
        $credentials->store($account, new AccountCredentialData($data['username'], $data['password']));

        return redirect()->route('accounts.show', $account)->with('status', 'Credential updated.');
    }

    public function destroy(ProviderAccount $account, AccountCredentialService $credentials): RedirectResponse
    {
        $credentials->remove($account);

        return redirect()->route('accounts.show', $account)->with('status', 'Credential removed.');
    }
}
