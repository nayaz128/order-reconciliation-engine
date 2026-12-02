<?php

declare(strict_types=1);

namespace App\Domain;

final class PaymentStateMachine
{
    /**
     * Allowed transitions map: current_status => [allowed_next_statuses...]
     *
     * @var array<string, list<string>>
     */
    private const ALLOWED_TRANSITIONS = [
        'pending' => ['authorized', 'captured', 'failed', 'cancelled'],
        'authorized' => ['captured', 'voided', 'failed'],
        'captured' => ['refund_pending', 'rto_pending', 'settled'],
        'settled' => ['refund_pending', 'rto_pending'],
        'refund_pending' => ['refunded', 'captured'],
        'rto_pending' => ['rto_reconciled', 'refund_pending', 'captured'],
        'refunded' => [],
        'rto_reconciled' => [],
        'voided' => [],
        'failed' => [],
        'cancelled' => [],
    ];

    public function canTransition(string $currentStatus, string $nextStatus): bool
    {
        if ($currentStatus === $nextStatus) {
            return true;
        }

        return in_array($nextStatus, self::ALLOWED_TRANSITIONS[$currentStatus] ?? [], true);
    }

    /**
     * @throws InvalidStateTransitionException
     */
    public function assertTransition(string $currentStatus, string $nextStatus): void
    {
        if (!$this->canTransition($currentStatus, $nextStatus)) {
            throw new InvalidStateTransitionException($currentStatus, $nextStatus);
        }
    }
}
