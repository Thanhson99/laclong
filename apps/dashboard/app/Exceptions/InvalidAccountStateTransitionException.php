<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class InvalidAccountStateTransitionException extends RuntimeException
{
    public static function forTransition(string $field, string $from, string $to): self
    {
        return new self("Invalid account {$field} transition from {$from} to {$to}.");
    }
}
