@props(['status', 'type' => 'generic'])
@php
    $value = $status instanceof \BackedEnum ? $status->value : (string) ($status ?: 'UNKNOWN');
    $class = match ($value) {
        'CONNECTED', 'HEALTHY', 'AVAILABLE', 'SUCCEEDED', 'VERIFIED', 'NOT_REQUIRED' => 'status-ok',
        'PENDING', 'LOGIN_QUEUED', 'QUEUED', 'DISPATCHED', 'RUNNING', 'WAITING_FOR_USER', 'UNKNOWN', 'LIMITED', 'UNSUPPORTED' => 'status-warn',
        'REAUTH_REQUIRED', 'PASSWORD_INVALID', 'RATE_LIMITED', 'EXHAUSTED', 'EXPIRED', 'REVOKED', 'MISSING', 'UNAVAILABLE', 'FAILED', 'TIMED_OUT', 'ERROR' => 'status-bad',
        'DISABLED', 'CANCELLED' => 'status-muted',
        default => 'status',
    };
@endphp
<span {{ $attributes->merge(['class' => 'status '.$class]) }}>{{ str_replace('_', ' ', $value) }}</span>
