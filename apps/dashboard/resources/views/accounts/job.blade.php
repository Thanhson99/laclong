<x-dynamic-component component="accounts.layout" title="{{ $account->account_code }} job">
    @php
        $tz = config('app.timezone');
        $fmt = fn ($value) => $value ? $value->timezone($tz)->format('F j, Y g:i A') : 'Never';
    @endphp

    <div class="page-title">
        <div>
            <h1>{{ $job->type->value }} job</h1>
            <p class="muted">{{ $account->account_code }} - {{ $job->job_uuid }}</p>
        </div>
        <a class="button" href="{{ route('accounts.show', $account) }}">Back to account</a>
    </div>

    <section class="panel" id="job-status-panel" data-status-url="{{ route('accounts.jobs.status', [$account, $job]) }}">
        <p>Status: <span data-job-field="status">{{ $job->status->value }}</span></p>
        <p>Started at: <span data-job-field="startedAt">{{ $fmt($job->started_at) }}</span></p>
        <p>Elapsed time: <span data-job-field="elapsed">{{ $job->started_at ? (int) $job->started_at->diffInSeconds($job->finished_at ?? now()).'s' : 'n/a' }}</span></p>
        <p>Verification required: <span data-job-field="verification">{{ $job->requires_user_action ? 'Yes' : 'No' }}</span></p>
        <p>Latest safe message: <span data-job-field="message">{{ $job->error_message ?? 'Waiting for worker.' }}</span></p>
    </section>

    <script>
        (() => {
            const panel = document.getElementById('job-status-panel');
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
