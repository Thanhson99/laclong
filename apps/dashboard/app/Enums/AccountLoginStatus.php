<?php

declare(strict_types=1);

namespace App\Enums;

enum AccountLoginStatus: string
{
    case Pending = 'PENDING';
    case LoginQueued = 'LOGIN_QUEUED';
    case LoginRunning = 'LOGIN_RUNNING';
    case Connected = 'CONNECTED';
    case ReauthRequired = 'REAUTH_REQUIRED';
    case PasswordInvalid = 'PASSWORD_INVALID';
    case Locked = 'LOCKED';
    case RateLimited = 'RATE_LIMITED';
    case Disabled = 'DISABLED';
    case Error = 'ERROR';
}
