<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AccountLoginJob;
use Illuminate\Contracts\Auth\Authenticatable;

class AccountLoginJobPolicy
{
    public function view(?Authenticatable $user, AccountLoginJob $job): bool
    {
        return true;
    }

    public function create(?Authenticatable $user = null): bool
    {
        return true;
    }
}
