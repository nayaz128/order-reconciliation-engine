<?php

declare(strict_types=1);

namespace App\Domain;

use DomainException;

final class InvalidStateTransitionException extends DomainException
{
    public function __construct(string $currentStatus, string $nextStatus)
    {
        parent::__construct(
            sprintf('Invalid state transition from "%s" to "%s".', $currentStatus, $nextStatus)
        );
    }
}
