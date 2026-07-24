<x-dynamic-component component="accounts.layout" title="Create account">
    <h1>Create Account</h1>
    @include('accounts.form', ['action' => route('accounts.store'), 'method' => 'post', 'account' => null])
</x-dynamic-component>
