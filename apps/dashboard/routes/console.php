<?php

use App\Console\Commands\CheckAccountsCommand;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::command(CheckAccountsCommand::class, ['--status' => 'CONNECTED'])
    ->everyThirtyMinutes()
    ->withoutOverlapping();

Schedule::command(CheckAccountsCommand::class, ['--status' => 'RATE_LIMITED'])
    ->everyThirtyMinutes()
    ->withoutOverlapping();

Artisan::command('laclong:status', function (): void {
    $this->info('LacLong dashboard foundation is installed.');
});

Artisan::command('test', function (): int {
    passthru(base_path('vendor/bin/phpunit').' -c '.base_path('phpunit.xml'), $status);

    return (int) $status;
})->purpose('Run the dashboard PHPUnit test suite.');
