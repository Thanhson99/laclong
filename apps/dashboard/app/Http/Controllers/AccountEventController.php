<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\AccountEventResource;
use App\Models\ProviderAccount;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AccountEventController extends Controller
{
    public function index(ProviderAccount $account): AnonymousResourceCollection
    {
        return AccountEventResource::collection($account->events()->latest()->paginate(50));
    }
}
