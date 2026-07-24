<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\Accounts\AccountBulkActionService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessBulkAccountLogin implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(
        public readonly array $accountIds,
        public readonly string $action = 'connect',
    ) {}

    public function handle(AccountBulkActionService $bulkActions): void
    {
        $bulkActions->run($this->accountIds, $this->action);
    }
}
