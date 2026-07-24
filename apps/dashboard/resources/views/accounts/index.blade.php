<x-dynamic-component component="accounts.layout" title="Accounts">
    @php
        $tz = config('app.timezone');
        $fmt = fn ($value) => $value ? $value->timezone($tz)->format('F j, Y g:i A') : 'Never';
        $verificationRequired = fn ($account) => in_array($account->verification_status, [
            \App\Enums\AccountVerificationStatus::Required,
            \App\Enums\AccountVerificationStatus::CaptchaRequired,
            \App\Enums\AccountVerificationStatus::MfaRequired,
            \App\Enums\AccountVerificationStatus::EmailVerificationRequired,
            \App\Enums\AccountVerificationStatus::DeviceConfirmationRequired,
        ], true);
    @endphp

    <div class="page-title">
        <div>
            <h1>Provider Accounts</h1>
            <p class="muted">Manual Codex account validation and session checks.</p>
        </div>
        <a class="button" href="{{ route('accounts.import.create') }}">Import CSV</a>
    </div>

    <div class="cards">
        @foreach ($summary as $label => $value)
            @php
                $href = match ($label) {
                    'connected' => route('accounts.index', ['login_status' => 'CONNECTED']),
                    'healthy_sessions' => route('accounts.index', ['session_status' => 'HEALTHY']),
                    'pending' => route('accounts.index', ['login_status' => 'PENDING']),
                    'reauthentication_required' => route('accounts.index', ['login_status' => 'REAUTH_REQUIRED']),
                    'verification_required' => route('accounts.index', ['verification_status' => 'REQUIRED']),
                    'usage_available' => route('accounts.index', ['usage_status' => 'AVAILABLE']),
                    'rate_limited' => route('accounts.index', ['usage_status' => 'RATE_LIMITED']),
                    'disabled' => route('accounts.index', ['enabled' => 0]),
                    'errors' => route('accounts.index', ['usage_status' => 'ERROR']),
                    default => route('accounts.index'),
                };
            @endphp
            <a class="card" href="{{ $href }}"><div class="muted">{{ str_replace('_', ' ', ucfirst($label)) }}</div><strong>{{ $value }}</strong></a>
        @endforeach
    </div>

    <section class="panel">
        <h2>Quick Add Account</h2>
        <form method="post" action="{{ route('accounts.store') }}" class="actions">
            @csrf
            @if ($defaultProvider)
                <input type="hidden" name="provider_id" value="{{ $defaultProvider->id }}">
                <span class="status">OpenAI Codex</span>
            @else
                <select name="provider_id" required>
                    @foreach ($providers as $provider)<option value="{{ $provider->id }}">{{ $provider->name }}</option>@endforeach
                </select>
            @endif
            <input name="email" type="email" required placeholder="Email">
            <input name="display_name" placeholder="Display name">
            <input name="plan" placeholder="Plan">
            <input name="priority" type="number" min="0" value="100" aria-label="Priority">
            <label class="checkbox"><input type="checkbox" name="enabled" value="1" checked> Enabled</label>
            <button>Add account</button>
        </form>
    </section>

    <form id="filters" method="get" class="actions panel">
        <input name="search" value="{{ request('search') }}" placeholder="Email or account code">
        <select name="provider_id"><option value="">Provider</option>@foreach ($providers as $provider)<option value="{{ $provider->id }}" @selected(request('provider_id') == $provider->id)>{{ $provider->name }}</option>@endforeach</select>
        <select name="login_status"><option value="">Login status</option>@foreach ($loginStatuses as $status)<option value="{{ $status->value }}" @selected(request('login_status') === $status->value)>{{ $status->value }}</option>@endforeach</select>
        <select name="session_status"><option value="">Session status</option>@foreach ($sessionStatuses as $status)<option value="{{ $status->value }}" @selected(request('session_status') === $status->value)>{{ $status->value }}</option>@endforeach</select>
        <select name="verification_status"><option value="">Verification status</option>@foreach ($verificationStatuses as $status)<option value="{{ $status->value }}" @selected(request('verification_status') === $status->value)>{{ $status->value }}</option>@endforeach</select>
        <select name="usage_status"><option value="">Usage status</option>@foreach ($usageStatuses as $status)<option value="{{ $status->value }}" @selected(request('usage_status') === $status->value)>{{ $status->value }}</option>@endforeach</select>
        <input name="plan" value="{{ request('plan') }}" placeholder="Plan">
        <select name="enabled"><option value="">Enabled</option><option value="1" @selected(request('enabled') === '1')>Yes</option><option value="0" @selected(request('enabled') === '0')>No</option></select>
        <select name="has_active_job"><option value="">Has active job</option><option value="1" @selected(request('has_active_job') === '1')>Yes</option><option value="0" @selected(request('has_active_job') === '0')>No</option></select>
        <select name="sort">
            <option value="priority" @selected(request('sort', 'priority') === 'priority')>Priority</option>
            <option value="account_code" @selected(request('sort') === 'account_code')>Account code</option>
            <option value="email" @selected(request('sort') === 'email')>Email</option>
            <option value="last_checked_at" @selected(request('sort') === 'last_checked_at')>Last checked</option>
            <option value="usage_checked_at" @selected(request('sort') === 'usage_checked_at')>Last usage check</option>
            <option value="created_at" @selected(request('sort') === 'created_at')>Created date</option>
        </select>
        <select name="per_page"><option value="25" @selected(request('per_page', 25) == 25)>25</option><option value="50" @selected(request('per_page') == 50)>50</option><option value="100" @selected(request('per_page') == 100)>100</option></select>
        <button>Apply filters</button>
        <a class="button" href="{{ route('accounts.index') }}">Clear filters</a>
    </form>

    <form id="bulk" method="post" action="{{ route('accounts.bulk-actions.store') }}">@csrf</form>
    <div class="actions" style="margin: 1rem 0">
        <select name="action" form="bulk"><option value="check">Check session selected</option><option value="usage">Check usage selected</option><option value="enable">Enable selected</option><option value="disable">Disable selected</option></select>
        <button form="bulk">Apply</button>
    </div>

    <div class="table-wrap">
        <table>
            <thead><tr><th></th><th>Account code</th><th>Email</th><th>Display name</th><th>Provider</th><th>Plan</th><th>Login</th><th>Session</th><th>Usage</th><th>Quota / Reset</th><th>Priority</th><th>Enabled</th><th>Last login</th><th>Last session check</th><th>Last usage check</th><th>Latest error</th><th>Actions</th></tr></thead>
            <tbody>
            @foreach ($accounts as $account)
                @php
                    $activeJob = $account->loginJobs()->active()->latest()->first();
                    $canLogin = $account->enabled && ! $activeJob && $account->session_status !== \App\Enums\AccountSessionStatus::Healthy;
                    $canCheckSession = $account->enabled && ! $activeJob && filled($account->codex_home_path);
                    $canCheckUsage = $account->enabled && ! $activeJob && $account->session_status === \App\Enums\AccountSessionStatus::Healthy;
                    $canReconnect = $account->enabled && ! $activeJob && (in_array($account->login_status, [\App\Enums\AccountLoginStatus::ReauthRequired], true) || in_array($account->session_status, [\App\Enums\AccountSessionStatus::Expired, \App\Enums\AccountSessionStatus::Revoked, \App\Enums\AccountSessionStatus::Missing], true));
                    $quota = match ($account->usage_status?->value) {
                        'AVAILABLE' => $account->usage_message ? 'Available. Exact quota unavailable.' : 'Available',
                        'LIMITED' => 'Available. Exact quota unavailable.',
                        'RATE_LIMITED' => 'Rate limited'.($account->usage_retry_at ? '. Retry: '.$fmt($account->usage_retry_at) : ''),
                        'EXHAUSTED' => 'Exhausted'.($account->usage_reset_at ? '. Reset: '.$fmt($account->usage_reset_at) : '. Reset: unknown'),
                        'UNSUPPORTED' => 'Exact quota unavailable',
                        'ERROR' => $account->usage_message ?: 'Usage check failed',
                        default => $account->login_status === \App\Enums\AccountLoginStatus::RateLimited && $account->cooldown_until ? 'Retry after: '.$fmt($account->cooldown_until) : 'Unknown',
                    };
                @endphp
                <tr>
                    <td><input form="bulk" type="checkbox" name="account_ids[]" value="{{ $account->id }}"></td>
                    <td><a href="{{ route('accounts.show', $account) }}">{{ $account->account_code }}</a></td>
                    <td><a href="{{ route('accounts.show', $account) }}">{{ $account->email }}</a></td>
                    <td>{{ $account->display_name }}</td>
                    <td>{{ $account->provider->name }}</td>
                    <td>{{ $account->plan }}</td>
                    <td><x-account.login-status-badge :status="$account->login_status" /></td>
                    <td><x-account.session-status-badge :status="$account->session_status" /></td>
                    <td><x-account.usage-status-badge :status="$account->usage_status" /></td>
                    <td>{{ $quota }}<br><span class="muted">{{ $account->usage_checked_at ? 'Recorded: '.$fmt($account->usage_checked_at) : 'No usage check yet' }}</span></td>
                    <td>{{ $account->priority }}</td>
                    <td>{{ $account->enabled ? 'Yes' : 'No' }}</td>
                    <td>{{ $fmt($account->last_login_at) }}</td>
                    <td>{{ $fmt($account->last_checked_at) }}</td>
                    <td>{{ $fmt($account->usage_checked_at) }}</td>
                    <td>{{ $account->last_error_code }} {{ $account->last_error_message }}</td>
                    <td class="actions">
                        <a href="{{ route('accounts.show', $account) }}">View</a>
                        <a href="{{ route('accounts.edit', $account) }}">Edit</a>
                        @if ($canLogin)
                            <button type="button" onclick="document.getElementById('login-{{ $account->id }}').showModal()">Login manually</button>
                        @endif
                        @if ($canCheckSession)<form method="post" action="{{ route('accounts.check-session', $account) }}">@csrf<button>Check session</button></form>@endif
                        @if ($canCheckUsage)<form method="post" action="{{ route('accounts.check-usage', $account) }}">@csrf<button>Check usage</button></form>@endif
                        <form method="post" action="{{ route('accounts.validate', $account) }}">@csrf<button @disabled(! $account->enabled || $activeJob)>Validate account</button></form>
                        @if ($verificationRequired($account) || $activeJob?->status === \App\Enums\AccountJobStatus::WaitingForUser)<form method="post" action="{{ route('accounts.continue-verification', $account) }}">@csrf<button>Continue verification</button></form>@endif
                        @if ($canReconnect)<form method="post" action="{{ route('accounts.reconnect', $account) }}">@csrf<button>Reconnect</button></form>@endif
                        <form method="post" action="{{ route($account->enabled ? 'accounts.disable' : 'accounts.enable', $account) }}">@csrf<button>{{ $account->enabled ? 'Disable' : 'Enable' }}</button></form>
                        <form method="post" action="{{ route('accounts.destroy', $account) }}" onsubmit="return confirm('Delete {{ $account->account_code }}?')">@csrf @method('delete')<button>Delete</button></form>
                        <dialog id="login-{{ $account->id }}">
                            <h3>Login manually</h3>
                            <p>Account: {{ $account->account_code }}</p>
                            <p>Email expected: {{ $account->email }}</p>
                            <p>Login mode: Manual</p>
                            <p>A browser window will open. Please log in using the expected account. Complete MFA, CAPTCHA or email verification manually if requested.</p>
                            <form method="post" action="{{ route('accounts.login.manual', $account) }}" class="actions">@csrf<button>Start login</button><button type="button" onclick="this.closest('dialog').close()">Cancel</button></form>
                        </dialog>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <section class="panel" id="job-status-panel" @if ($latestJob) data-status-url="{{ route('accounts.job-status', $latestJob->providerAccount) }}" @endif>
        <h2>Login job status</h2>
        @if ($latestJob)
            <p>Job UUID: <span data-job-field="uuid">{{ $latestJob->job_uuid }}</span></p>
            <p>Account code: <span data-job-field="accountCode">{{ $latestJob->providerAccount->account_code }}</span></p>
            <p>Action: <span data-job-field="action">{{ $latestJob->type->value }}</span></p>
            <p>Status: <span data-job-field="status">{{ $latestJob->status->value }}</span></p>
            <p>Started at: <span data-job-field="startedAt">{{ $fmt($latestJob->started_at) }}</span></p>
            <p>Elapsed time: <span data-job-field="elapsed">{{ $latestJob->started_at ? (int) $latestJob->started_at->diffInSeconds($latestJob->finished_at ?? now()).'s' : 'n/a' }}</span></p>
            <p>Verification required: <span data-job-field="verification">{{ $latestJob->requires_user_action ? 'Yes' : 'No' }}</span></p>
            <p>Latest safe message: <span data-job-field="message">{{ $latestJob->error_message ?? 'Waiting for worker.' }}</span></p>
        @else
            <p class="muted">No login jobs yet.</p>
        @endif
    </section>

    <div class="actions" style="margin-top: 1rem">
        @if ($accounts->previousPageUrl())<a class="button" href="{{ $accounts->previousPageUrl() }}">Previous</a>@endif
        <span class="muted">Page {{ $accounts->currentPage() }} of {{ $accounts->lastPage() }}</span>
        @if ($accounts->nextPageUrl())<a class="button" href="{{ $accounts->nextPageUrl() }}">Next</a>@endif
    </div>

    <script>
        (() => {
            const panel = document.getElementById('job-status-panel');
            if (!panel || !panel.dataset.statusUrl) return;
            const terminal = ['SUCCEEDED', 'FAILED', 'TIMED_OUT', 'CANCELLED'];
            const set = (name, value) => {
                const target = panel.querySelector(`[data-job-field="${name}"]`);
                if (target) target.textContent = value ?? 'n/a';
            };
            const poll = async () => {
                const response = await fetch(panel.dataset.statusUrl, { headers: { Accept: 'application/json' } });
                if (!response.ok) return;
                const payload = await response.json();
                if (!payload.job) return;
                set('uuid', payload.job.uuid);
                set('accountCode', payload.accountCode);
                set('action', payload.job.action);
                set('status', payload.job.status);
                set('startedAt', payload.job.startedAt ?? 'n/a');
                set('elapsed', payload.job.elapsedSeconds === null ? 'n/a' : `${payload.job.elapsedSeconds}s`);
                set('verification', payload.job.verificationRequired ? 'Yes' : 'No');
                set('message', payload.job.safeMessage);
                if (!terminal.includes(payload.job.status)) window.setTimeout(poll, 3000);
            };
            window.setTimeout(poll, 3000);
        })();
    </script>
</x-dynamic-component>
