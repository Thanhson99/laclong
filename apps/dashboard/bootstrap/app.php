<?php

use App\Console\Commands\AccountStatusCommand;
use App\Console\Commands\CheckAccountsCommand;
use App\Console\Commands\ConnectAccountsCommand;
use App\Console\Commands\ContinueAccountCommand;
use App\Console\Commands\LoginAccountCommand;
use App\Console\Commands\ReconnectAccountsCommand;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([
        AccountStatusCommand::class,
        CheckAccountsCommand::class,
        ConnectAccountsCommand::class,
        ContinueAccountCommand::class,
        LoginAccountCommand::class,
        ReconnectAccountsCommand::class,
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->create();
