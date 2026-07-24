<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\AccountLoginJob;
use App\Models\ProviderAccount;
use App\Policies\AccountLoginJobPolicy;
use App\Policies\ProviderAccountPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        ProviderAccount::class => ProviderAccountPolicy::class,
        AccountLoginJob::class => AccountLoginJobPolicy::class,
    ];
}
