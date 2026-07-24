<x-dynamic-component component="accounts.layout" title="Edit account">
    <h1>Edit {{ $account->account_code }}</h1>
    @include('accounts.form', ['action' => route('accounts.update', $account), 'method' => 'put', 'account' => $account])
</x-dynamic-component>
