<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ImportProviderAccountsRequest;
use App\Models\Provider;
use App\Services\Accounts\ProviderAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

class AccountImportController extends Controller
{
    public function create(): View
    {
        return view('accounts.import', ['preview' => null, 'errorsByRow' => []]);
    }

    public function store(ImportProviderAccountsRequest $request, ProviderAccountService $accounts): View|RedirectResponse
    {
        $rows = $this->parseCsv($request->file('csv')->getRealPath());
        [$preview, $errors] = $this->validateRows($rows);

        if (! $request->boolean('confirm') || $errors !== []) {
            return view('accounts.import', ['preview' => $preview, 'errorsByRow' => $errors]);
        }

        foreach ($preview as $row) {
            $accounts->create($row['data']);
        }

        return redirect()->route('accounts.index')->with('status', count($preview).' account(s) imported.');
    }

    public function template(): Response
    {
        return response((string) file_get_contents(base_path('../examples/provider-accounts.template.csv')), 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="provider-accounts.template.csv"',
        ]);
    }

    private function parseCsv(string $path): array
    {
        $handle = fopen($path, 'rb');
        $header = fgetcsv($handle) ?: [];
        $rows = [];

        while (($row = fgetcsv($handle)) !== false) {
            $rows[] = array_combine($header, $row) ?: [];
        }

        fclose($handle);

        return $rows;
    }

    private function validateRows(array $rows): array
    {
        $preview = [];
        $errors = [];

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $provider = Provider::query()->where('slug', $row['provider'] ?? '')->first();
            $rowErrors = [];

            if (! filter_var($row['email'] ?? '', FILTER_VALIDATE_EMAIL)) {
                $rowErrors[] = 'Invalid email.';
            }

            if (! $provider) {
                $rowErrors[] = 'Unknown provider.';
            }

            $data = [
                'provider_id' => $provider?->id,
                'email' => $row['email'] ?? '',
                'display_name' => $row['display_name'] ?? null,
                'plan' => $row['plan'] ?? null,
                'priority' => (int) ($row['priority'] ?? 100),
                'enabled' => filter_var($row['enabled'] ?? true, FILTER_VALIDATE_BOOLEAN),
                'notes' => $row['notes'] ?? null,
            ];

            if ($rowErrors !== []) {
                $errors[$line] = $rowErrors;
            }

            $preview[] = ['line' => $line, 'data' => $data, 'provider_slug' => $row['provider'] ?? null];
        }

        return [$preview, $errors];
    }
}
