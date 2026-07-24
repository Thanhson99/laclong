<form method="post" action="{{ $action }}">
    @csrf
    @if ($method === 'put') @method('put') @endif
    <div class="grid">
        @if (! $account)
            <label class="field">Provider<select name="provider_id">@foreach ($providers as $provider)<option value="{{ $provider->id }}">{{ $provider->name }}</option>@endforeach</select></label>
        @endif
        <label class="field">Email<input name="email" type="email" value="{{ old('email', $account?->email) }}" required></label>
        <label class="field">Display name<input name="display_name" value="{{ old('display_name', $account?->display_name) }}"></label>
        <label class="field">Plan<input name="plan" value="{{ old('plan', $account?->plan) }}"></label>
        <label class="field">Priority<input name="priority" type="number" value="{{ old('priority', $account?->priority ?? 100) }}"></label>
        <label class="field">Enabled<select name="enabled"><option value="1" @selected(old('enabled', $account?->enabled ?? true))>Yes</option><option value="0" @selected(! old('enabled', $account?->enabled ?? true))>No</option></select></label>
    </div>
    <label class="field">Notes<textarea name="notes" rows="4">{{ old('notes', $account?->metadata['notes'] ?? '') }}</textarea></label>
    <button>Save</button>
</form>
