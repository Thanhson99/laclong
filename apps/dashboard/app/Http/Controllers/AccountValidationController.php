<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ValidateProviderAccountRequest;
use App\Models\ProviderAccount;
use App\Services\Accounts\AccountValidationService;
use Illuminate\Http\RedirectResponse;

class AccountValidationController extends Controller
{
    public function store(ValidateProviderAccountRequest $request, ProviderAccount $account, AccountValidationService $validation): RedirectResponse
    {
        $validation->queue($account);

        return back()->with('status', 'Validation job queued.');
    }
}
