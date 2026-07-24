<?php

declare(strict_types=1);

return [
    'storage_root' => env('LACLONG_ACCOUNT_STORAGE_ROOT', storage_path('laclong/accounts')),
    'login_timeout' => (int) env('LACLONG_ACCOUNT_LOGIN_TIMEOUT', 300),
    'login_concurrency' => (int) env('LACLONG_ACCOUNT_LOGIN_CONCURRENCY', 1),
    'job_max_attempts' => (int) env('LACLONG_ACCOUNT_JOB_MAX_ATTEMPTS', 1),
    'worker_base_url' => env('LACLONG_WORKER_BASE_URL', 'http://account-worker:3010'),
    'worker_internal_token' => env('LACLONG_WORKER_INTERNAL_TOKEN'),
    'credential_vault_driver' => env('LACLONG_CREDENTIAL_VAULT_DRIVER', PHP_OS_FAMILY === 'Darwin' ? 'keychain' : 'encrypted-file'),
    'credential_vault_path' => env('LACLONG_CREDENTIAL_VAULT_PATH', storage_path('laclong/vault')),
    'credential_master_key' => env('LACLONG_CREDENTIAL_MASTER_KEY', ''),
];
