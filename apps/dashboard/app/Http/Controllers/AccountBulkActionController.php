<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\BulkProviderAccountActionRequest;
use App\Services\Accounts\AccountBulkActionService;
use Illuminate\Http\RedirectResponse;

class AccountBulkActionController extends Controller
{
    public function store(BulkProviderAccountActionRequest $request, AccountBulkActionService $bulkActions): RedirectResponse
    {
        $data = $request->validated();
        $summary = $bulkActions->run($data['account_ids'], $data['action']);

        return back()->with('status', "Queued: {$summary['queued']} Skipped: {$summary['skipped']} Failed: {$summary['failed']}");
    }

    public function checkSession(BulkProviderAccountActionRequest $request, AccountBulkActionService $bulkActions): RedirectResponse
    {
        $summary = $bulkActions->run($request->validated('account_ids'), 'check');

        return back()->with('status', "Queued: {$summary['queued']} Skipped: {$summary['skipped']} Failed: {$summary['failed']}");
    }

    public function checkUsage(BulkProviderAccountActionRequest $request, AccountBulkActionService $bulkActions): RedirectResponse
    {
        $summary = $bulkActions->run($request->validated('account_ids'), 'usage');

        return back()->with('status', "Queued: {$summary['queued']} Skipped: {$summary['skipped']} Failed: {$summary['failed']}");
    }

    public function enable(BulkProviderAccountActionRequest $request, AccountBulkActionService $bulkActions): RedirectResponse
    {
        $summary = $bulkActions->run($request->validated('account_ids'), 'enable');

        return back()->with('status', "Queued: {$summary['queued']} Skipped: {$summary['skipped']} Failed: {$summary['failed']}");
    }

    public function disable(BulkProviderAccountActionRequest $request, AccountBulkActionService $bulkActions): RedirectResponse
    {
        $summary = $bulkActions->run($request->validated('account_ids'), 'disable');

        return back()->with('status', "Queued: {$summary['queued']} Skipped: {$summary['skipped']} Failed: {$summary['failed']}");
    }
}
