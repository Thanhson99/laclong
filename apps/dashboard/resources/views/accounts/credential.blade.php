<x-dynamic-component component="accounts.layout" title="Credential">
    <h1>Credential for {{ $account->account_code }}</h1>
    <p class="muted">Credential configured: {{ $account->credential_reference ? 'Yes' : 'No' }}</p>
    <form method="post" action="{{ route('accounts.credential.store', $account) }}">
        @csrf
        <label class="field">Email or username<input name="username" value="{{ old('username', $account->email) }}" required></label>
        <label class="field">Password<input name="password" type="password" required></label>
        <label class="field">Password confirmation<input name="password_confirmation" type="password" required></label>
        <button>Replace credential</button>
    </form>
    @if ($account->credential_reference)
        <form method="post" action="{{ route('accounts.credential.destroy', $account) }}" style="margin-top: 1rem">
            @csrf @method('delete')
            <button>Remove credential</button>
        </form>
    @endif
</x-dynamic-component>
