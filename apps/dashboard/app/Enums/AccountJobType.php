<?php

declare(strict_types=1);

namespace App\Enums;

enum AccountJobType: string
{
    case Login = 'LOGIN';
    case CheckSession = 'CHECK_SESSION';
    case TestCodex = 'TEST_CODEX';
    case CheckUsage = 'CHECK_USAGE';
    case Reconnect = 'RECONNECT';
    case Logout = 'LOGOUT';
    case ContinueVerification = 'CONTINUE_VERIFICATION';
    case Validate = 'VALIDATE';
}
