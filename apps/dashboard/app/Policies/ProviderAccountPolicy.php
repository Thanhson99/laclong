<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ProviderAccount;
use Illuminate\Contracts\Auth\Authenticatable;

class ProviderAccountPolicy
{
    public function viewAny(?Authenticatable $user = null): bool
    {
        return true;
    }

    public function view(?Authenticatable $user, ProviderAccount $account): bool
    {
        return true;
    }

    public function create(?Authenticatable $user = null): bool
    {
        return true;
    }

    public function update(?Authenticatable $user, ProviderAccount $account): bool
    {
        return true;
    }
}
