<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\AccountLoginStatus;
use App\Enums\AccountSessionStatus;
use App\Enums\AccountUsageStatus;
use App\Enums\AccountVerificationStatus;
use App\Http\Requests\QuickStoreProviderAccountRequest;
use App\Http\Requests\UpdateProviderAccountRequest;
use App\Models\AccountLoginJob;
use App\Models\Provider;
use App\Models\ProviderAccount;
use App\Services\Accounts\AccountValidationService;
use App\Services\Accounts\ProviderAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProviderAccountController extends Controller
{
    public function index(Request $request): View
    {
        $query = ProviderAccount::query()->with('provider');

        foreach (['provider_id', 'plan', 'login_status', 'verification_status', 'session_status', 'usage_status'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->string($filter));
            }
        }

        if ($request->filled('enabled')) {
            $query->where('enabled', $request->boolean('enabled'));
        }

        if ($request->filled('has_active_job')) {
            $activeAccountIds = AccountLoginJob::query()->active()->select('provider_account_id');
            $request->boolean('has_active_job')
                ? $query->whereIn('id', $activeAccountIds)
                : $query->whereNotIn('id', $activeAccountIds);
        }

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(fn ($q) => $q->where('email', 'like', "%{$search}%")->orWhere('account_code', 'like', "%{$search}%"));
        }

        $sort = $request->string('sort', 'priority')->toString();
        $query->orderBy(match ($sort) {
            'account_code', 'email', 'last_checked_at', 'usage_checked_at', 'created_at' => $sort,
            default => 'priority',
        });

        $perPage = in_array((int) $request->integer('per_page', 25), [25, 50, 100], true)
            ? (int) $request->integer('per_page', 25)
            : 25;

        $summary = [
            'total' => ProviderAccount::query()->count(),
            'connected' => ProviderAccount::query()->connected()->count(),
            'healthy_sessions' => ProviderAccount::query()->where('session_status', AccountSessionStatus::Healthy)->count(),
            'pending' => ProviderAccount::query()->pending()->count(),
            'reauthentication_required' => ProviderAccount::query()->reauthenticationRequired()->count(),
            'verification_required' => ProviderAccount::query()->verificationRequired()->count(),
            'usage_available' => ProviderAccount::query()->usageAvailable()->count(),
            'rate_limited' => ProviderAccount::query()
                ->where(fn ($query) => $query
                    ->where('login_status', AccountLoginStatus::RateLimited)
                    ->orWhere('usage_status', AccountUsageStatus::RateLimited))
                ->count(),
            'disabled' => ProviderAccount::query()->where('enabled', false)->count(),
            'errors' => ProviderAccount::query()
                ->where(fn ($query) => $query->where('login_status', AccountLoginStatus::Error)->orWhere('usage_status', AccountUsageStatus::Error))
                ->count(),
        ];

        $defaultProvider = Provider::query()->where('slug', 'openai-codex')->first();

        return view('accounts.index', [
            'accounts' => $query->paginate($perPage)->withQueryString(),
            'providers' => Provider::query()->orderBy('name')->get(),
            'defaultProvider' => $defaultProvider,
            'latestJob' => AccountLoginJob::query()->with('providerAccount')->latest()->first(),
            'summary' => $summary,
            'loginStatuses' => AccountLoginStatus::cases(),
            'verificationStatuses' => AccountVerificationStatus::cases(),
            'sessionStatuses' => AccountSessionStatus::cases(),
            'usageStatuses' => AccountUsageStatus::cases(),
        ]);
    }

    public function create(): View
    {
        return view('accounts.create', ['providers' => Provider::query()->orderBy('name')->get()]);
    }

    public function store(QuickStoreProviderAccountRequest $request, ProviderAccountService $accounts): RedirectResponse
    {
        $account = $accounts->create($request->validated());
        $message = $account->wasRecentlyCreated ? 'Account ready.' : 'Account already exists; opened existing account.';

        return redirect()->route('accounts.show', $account)->with('status', $message);
    }

    public function show(ProviderAccount $account, AccountValidationService $validation): View
    {
        $account->load(['provider', 'loginJobs' => fn ($q) => $q->latest()->limit(20), 'events' => fn ($q) => $q->latest()->limit(50), 'usageSnapshots' => fn ($q) => $q->latest('recorded_at')->limit(20)]);

        return view('accounts.show', ['account' => $account, 'validationChecklist' => $validation->checklist($account)]);
    }

    public function edit(ProviderAccount $account): View
    {
        return view('accounts.edit', ['account' => $account, 'providers' => Provider::query()->orderBy('name')->get()]);
    }

    public function update(UpdateProviderAccountRequest $request, ProviderAccount $account, ProviderAccountService $accounts): RedirectResponse
    {
        $accounts->update($account, $request->validated());

        return redirect()->route('accounts.show', $account)->with('status', 'Account updated.');
    }

    public function enable(ProviderAccount $account, ProviderAccountService $accounts): RedirectResponse
    {
        $accounts->enable($account);

        return back()->with('status', 'Account enabled.');
    }

    public function disable(ProviderAccount $account, ProviderAccountService $accounts): RedirectResponse
    {
        $accounts->disable($account);

        return back()->with('status', 'Account disabled.');
    }

    public function destroy(ProviderAccount $account): RedirectResponse
    {
        $account->delete();

        return redirect()->route('accounts.index')->with('status', 'Account deleted.');
    }
}
