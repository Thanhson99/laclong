<x-dynamic-component component="accounts.layout" title="Import accounts">
    <h1>Import Accounts</h1>
    <p><a href="{{ route('accounts.import.template') }}">Download CSV template</a></p>
    <form method="post" enctype="multipart/form-data" action="{{ route('accounts.import.store') }}">
        @csrf
        <label class="field">CSV file<input type="file" name="csv" accept=".csv,text/csv" required></label>
        <button>Preview rows</button>
        <button name="confirm" value="1">Confirm import</button>
    </form>
    @if ($preview)
        <h2>Preview</h2>
        <table><thead><tr><th>Line</th><th>Email</th><th>Provider</th><th>Plan</th><th>Errors</th></tr></thead><tbody>
        @foreach ($preview as $row)
            <tr><td>{{ $row['line'] }}</td><td>{{ $row['data']['email'] }}</td><td>{{ $row['provider_slug'] }}</td><td>{{ $row['data']['plan'] }}</td><td class="error">{{ implode(' ', $errorsByRow[$row['line']] ?? []) }}</td></tr>
        @endforeach
        </tbody></table>
    @endif
</x-dynamic-component>
