<x-dynamic-component component="accounts.layout" title="{{ $account->account_code }}">
    @php
        $tz = config('app.timezone');
        $fmt = fn ($value) => $value ? $value->timezone($tz)->format('F j, Y g:i A') : 'Never';
        $activeJob = $account->loginJobs()->active()->latest()->first();
        $verificationRequired = in_array($account->verification_status, [
            \App\Enums\AccountVerificationStatus::Required,
            \App\Enums\AccountVerificationStatus::CaptchaRequired,
            \App\Enums\AccountVerificationStatus::MfaRequired,
            \App\Enums\AccountVerificationStatus::EmailVerificationRequired,
            \App\Enums\AccountVerificationStatus::DeviceConfirmationRequired,
        ], true);
        $canCheckUsage = $account->enabled && ! $activeJob && $account->session_status === \App\Enums\AccountSessionStatus::Healthy;
        $canLogin = $account->enabled && ! $activeJob && $account->session_status !== \App\Enums\AccountSessionStatus::Healthy;
        $canCheckSession = $account->enabled && ! $activeJob && filled($account->codex_home_path);
        $canReconnect = $account->enabled && ! $activeJob && ($account->login_status === \App\Enums\AccountLoginStatus::ReauthRequired || in_array($account->session_status, [\App\Enums\AccountSessionStatus::Expired, \App\Enums\AccountSessionStatus::Revoked, \App\Enums\AccountSessionStatus::Missing], true));
    @endphp

    <div class="page-title">
        <div>
            <h1>{{ $account->account_code }}</h1>
            <p class="muted">{{ $account->email }}</p>
        </div>
        <a class="button" href="{{ route('accounts.index') }}">Back to accounts</a>
    </div>

    <div class="actions">
        <a class="button" href="{{ route('accounts.edit', $account) }}">Edit</a>
        @if ($canLogin)<button type="button" onclick="document.getElementById('manual-login').showModal()">Login manually</button>@endif
        @if ($canCheckSession)<form method="post" action="{{ route('accounts.check-session', $account) }}">@csrf<button>Check session</button></form>@endif
        @if ($canCheckUsage)<form method="post" action="{{ route('accounts.check-usage', $account) }}">@csrf<button>Check usage</button></form>@endif
        @if ($verificationRequired || $activeJob?->status === \App\Enums\AccountJobStatus::WaitingForUser)<form method="post" action="{{ route('accounts.continue-verification', $account) }}">@csrf<button>Continue verification</button></form>@endif
        @if ($canReconnect)<form method="post" action="{{ route('accounts.reconnect', $account) }}">@csrf<button>Reconnect</button></form>@endif
        <form method="post" action="{{ route('accounts.validate', $account) }}">@csrf<button @disabled(! $account->enabled || $activeJob)>Validate account</button></form>
        <form method="post" action="{{ route($account->enabled ? 'accounts.disable' : 'accounts.enable', $account) }}">@csrf<button>{{ $account->enabled ? 'Disable' : 'Enable' }}</button></form>
        <form method="post" action="{{ route('accounts.destroy', $account) }}" onsubmit="return confirm('Delete {{ $account->account_code }}?')">@csrf @method('delete')<button>Delete</button></form>
    </div>

    <dialog id="manual-login">
        <h3>Login manually</h3>
        <p>Account: {{ $account->account_code }}</p>
        <p>Email expected: {{ $account->email }}</p>
        <p>Login mode: Manual</p>
        <p>A browser window will open. Please log in using the expected account. Complete MFA, CAPTCHA or email verification manually if requested.</p>
        <form method="post" action="{{ route('accounts.login.manual', $account) }}" class="actions">@csrf<button>Start login</button><button type="button" onclick="this.closest('dialog').close()">Cancel</button></form>
    </dialog>

    <div class="grid" style="margin-top: 1rem">
        <section class="panel">
            <h2>Account information</h2>
            <p>Account code: {{ $account->account_code }}</p>
            <p>Email: {{ $account->email }}</p>
            <p>Display name: {{ $account->display_name ?: 'None' }}</p>
            <p>Provider: {{ $account->provider->name }}</p>
            <p>Plan: {{ $account->plan ?: 'Unknown' }}</p>
            <p>Priority: {{ $account->priority }}</p>
            <p>Enabled: {{ $account->enabled ? 'Yes' : 'No' }}</p>
            <p>Available for use: {{ $account->isAvailableForRouting() ? 'Yes' : 'No' }}</p>
            <p>Created date: {{ $fmt($account->created_at) }}</p>
        </section>
        <section class="panel">
            <h2>Authentication status</h2>
            <p>Login: <x-account.login-status-badge :status="$account->login_status" /></p>
            @if ($account->login_status === \App\Enums\AccountLoginStatus::RateLimited)<p>Rate limited</p>@endif
            <p>Verification: <x-account.status-badge :status="$account->verification_status" /></p>
            <p>Session: <x-account.session-status-badge :status="$account->session_status" /></p>
            <p>Credential configured: {{ $account->credential_reference ? 'Yes' : 'No' }}</p>
            <p>Last login: {{ $fmt($account->last_login_at) }}</p>
            <p>Last successful login: {{ $fmt($account->last_success_at) }}</p>
            <p>Last checked: {{ $fmt($account->last_checked_at) }}</p>
            @if ($account->login_status === \App\Enums\AccountLoginStatus::RateLimited && $account->cooldown_until)<p>Retry after: {{ $fmt($account->cooldown_until) }}</p>@endif
            <p>Latest error: {{ $account->last_error_code }} {{ $account->last_error_message }}</p>
        </section>
        <section class="panel">
            <h2>Usage and quota</h2>
            <p>Usage status: <x-account.usage-status-badge :status="$account->usage_status" /></p>
            <p>Probe result: {{ $account->last_used_at && $account->usage_checked_at && $account->last_used_at->equalTo($account->usage_checked_at) ? 'Succeeded' : 'Not successful or not checked' }}</p>
            <p>Quota source: {{ $account->usageSnapshots->first()?->source ?? 'Unknown' }}</p>
            <p>Used percentage: {{ $account->usageSnapshots->first()?->used_percent ?? 'Not available' }}</p>
            <p>Remaining value: {{ $account->usageSnapshots->first()?->remaining_value ?? 'Not available' }}</p>
            <p>Reset time: {{ $fmt($account->usage_reset_at) }}</p>
            <p>Retry time: {{ $fmt($account->usage_retry_at) }}</p>
            <p>Last usage check: {{ $fmt($account->usage_checked_at) }}</p>
            <p>Message: {{ $account->usage_message ?: 'No usage check yet.' }}</p>
        </section>
        <section class="panel">
            <h2>Runtime</h2>
            <p>Browser profile configured: {{ $account->browser_profile_path ? 'Yes' : 'No' }}</p>
            <p>Codex home configured: {{ $account->codex_home_path ? 'Yes' : 'No' }}</p>
            <p>Runtime directory configured: {{ $account->browser_profile_path && $account->codex_home_path ? 'Yes' : 'No' }}</p>
        </section>
    </div>

    <section class="panel">
        <h2>Validation checklist</h2>
        @foreach ($validationChecklist as $label => $result)
            <p>{{ $label }}: {{ $result }}</p>
        @endforeach
        <p class="muted">To verify persistence, restart account-worker manually, then click Check session. LacLong does not mark persistence PASS from login alone.</p>
    </section>

    <h2>Latest login jobs</h2>
    <table><thead><tr><th>Job UUID</th><th>Action</th><th>Status</th><th>Started</th><th>Elapsed</th><th>Verification required</th><th>Latest safe message</th></tr></thead><tbody>@foreach ($account->loginJobs as $job)<tr><td><a href="{{ route('accounts.jobs.show', [$account, $job]) }}">{{ $job->job_uuid }}</a></td><td>{{ $job->type->value }}</td><td><x-account.job-status-badge :status="$job->status" /></td><td>{{ $fmt($job->started_at) }}</td><td>{{ $job->started_at ? (int) $job->started_at->diffInSeconds($job->finished_at ?? now()).'s' : 'n/a' }}</td><td>{{ $job->requires_user_action ? 'Yes' : 'No' }}</td><td>{{ $job->error_message ?? 'No error.' }}</td></tr>@endforeach</tbody></table>

    <h2>Latest account events</h2>
    <table><tbody>@foreach ($account->events as $event)<tr><td>{{ $event->severity->value }}</td><td>{{ $event->event_type }}</td><td>{{ $event->message }}</td><td>{{ $fmt($event->created_at) }}</td></tr>@endforeach</tbody></table>

    <h2>Latest usage snapshots</h2>
    <table><thead><tr><th>Limit type</th><th>Used</th><th>Remaining</th><th>Used percent</th><th>Reset</th><th>Source</th><th>Recorded</th></tr></thead><tbody>@foreach ($account->usageSnapshots as $snapshot)<tr><td>{{ $snapshot->limit_type }}</td><td>{{ $snapshot->used_value }}</td><td>{{ $snapshot->remaining_value ?? 'n/a' }}</td><td>{{ $snapshot->used_percent ?? 'n/a' }}</td><td>{{ $fmt($snapshot->reset_at) }}</td><td>{{ $snapshot->source }}</td><td>{{ $fmt($snapshot->recorded_at) }}</td></tr>@endforeach</tbody></table>
</x-dynamic-component>
