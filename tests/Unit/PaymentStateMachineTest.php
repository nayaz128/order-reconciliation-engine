<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\InvalidStateTransitionException;
use App\Domain\PaymentStateMachine;
use PHPUnit\Framework\TestCase;

final class PaymentStateMachineTest extends TestCase
{
    private PaymentStateMachine $machine;

    protected function setUp(): void
    {
        $this->machine = new PaymentStateMachine();
    }

    public function testAllowsValidPaymentAndRtoTransitions(): void
    {
        $this->machine->assertTransition('pending', 'captured');
        $this->machine->assertTransition('captured', 'rto_pending');
        $this->machine->assertTransition('rto_pending', 'rto_reconciled');

        $this->assertTrue($this->machine->canTransition('rto_reconciled', 'rto_reconciled'));
    }

    public function testRejectsInvalidStateTransition(): void
    {
        $this->expectException(InvalidStateTransitionException::class);
        $this->machine->assertTransition('pending', 'refunded');
    }
}
