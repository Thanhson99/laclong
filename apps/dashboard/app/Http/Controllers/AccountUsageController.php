<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\CheckAccountUsageRequest;
use App\Models\ProviderAccount;
use App\Services\Accounts\AccountUsageService;
use Illuminate\Http\RedirectResponse;

class AccountUsageController extends Controller
{
    public function check(CheckAccountUsageRequest $request, ProviderAccount $account, AccountUsageService $usage): RedirectResponse
    {
        $usage->queue($account);

        return back()->with('status', 'Usage check queued.');
    }
}
