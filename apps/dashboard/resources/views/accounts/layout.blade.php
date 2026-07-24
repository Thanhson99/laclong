<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Accounts' }} - LacLong</title>
    <style>
        body { color: #17202a; font-family: ui-sans-serif, system-ui, sans-serif; margin: 0; }
        header, main { padding: 1.25rem 1.5rem; }
        header { align-items: center; border-bottom: 1px solid #d8dee4; display: flex; gap: 1rem; justify-content: space-between; }
        a { color: #0f5e9c; text-decoration: none; }
        .actions, form.inline { align-items: center; display: flex; flex-wrap: wrap; gap: .5rem; }
        button, .button, input, select, textarea { border: 1px solid #c9d1d9; border-radius: 6px; font: inherit; padding: .45rem .65rem; }
        button, .button { background: #f6f8fa; cursor: pointer; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border-bottom: 1px solid #d8dee4; padding: .65rem; text-align: left; vertical-align: top; }
        th { white-space: nowrap; }
        .cards { display: grid; gap: .75rem; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); margin: 1rem 0; }
        .card { border: 1px solid #d8dee4; border-radius: 8px; padding: .75rem; }
        .panel { border: 1px solid #d8dee4; border-radius: 8px; margin: 1rem 0; padding: 1rem; }
        .page-title { align-items: center; display: flex; gap: 1rem; justify-content: space-between; }
        .muted { color: #57606a; }
        .grid { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); }
        .field { display: grid; gap: .35rem; margin-bottom: .8rem; }
        .status { background: #eef1f4; border-radius: 999px; display: inline-block; padding: .1rem .45rem; }
        .error { color: #b42318; }
        .checkbox { align-items: center; display: inline-flex; gap: .35rem; }
        .table-wrap { overflow-x: auto; }
        dialog { border: 1px solid #c9d1d9; border-radius: 8px; max-width: 440px; }
    </style>
</head>
<body>
<header>
    <strong><a href="{{ route('accounts.index') }}">LacLong Accounts</a></strong>
    <nav class="actions">
        <a class="button" href="{{ route('accounts.create') }}">New account</a>
        <a class="button" href="{{ route('accounts.import.create') }}">Import CSV</a>
    </nav>
</header>
<main>
    @if (session('status'))
        <p class="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <div class="error">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif
    {{ $slot }}
</main>
</body>
</html>
