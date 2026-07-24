<?php

declare(strict_types=1);

namespace App\Enums;

enum AccountVerificationStatus: string
{
    case Unknown = 'UNKNOWN';
    case NotRequired = 'NOT_REQUIRED';
    case Required = 'REQUIRED';
    case CaptchaRequired = 'CAPTCHA_REQUIRED';
    case MfaRequired = 'MFA_REQUIRED';
    case EmailVerificationRequired = 'EMAIL_VERIFICATION_REQUIRED';
    case DeviceConfirmationRequired = 'DEVICE_CONFIRMATION_REQUIRED';
    case Verified = 'VERIFIED';
}
