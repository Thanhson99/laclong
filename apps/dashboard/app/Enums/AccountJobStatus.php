<?php

declare(strict_types=1);

namespace App\Enums;

enum AccountJobStatus: string
{
    case Queued = 'QUEUED';
    case Dispatched = 'DISPATCHED';
    case Running = 'RUNNING';
    case WaitingForUser = 'WAITING_FOR_USER';
    case Succeeded = 'SUCCEEDED';
    case Failed = 'FAILED';
    case Cancelled = 'CANCELLED';
    case TimedOut = 'TIMED_OUT';
}
