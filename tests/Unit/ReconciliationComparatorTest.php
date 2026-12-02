<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\ReconciliationComparator;
use PHPUnit\Framework\TestCase;

final class ReconciliationComparatorTest extends TestCase
{
    private ReconciliationComparator $comparator;

    protected function setUp(): void
    {
        $this->comparator = new ReconciliationComparator();
    }

    public function testMatchesIdenticalRecords(): void
    {
        $result = $this->comparator->compare(
            ['order_id' => 101, 'gateway_tx_ref' => 'tx_101', 'amount' => '1499.00', 'status' => 'captured'],
            ['gateway_tx_ref' => 'tx_101', 'amount' => '1499.00', 'status' => 'captured']
        );

        $this->assertTrue($result['matched']);
    }

    public function testDetectsAmountMismatch(): void
    {
        $result = $this->comparator->compare(
            ['order_id' => 102, 'gateway_tx_ref' => 'tx_102', 'amount' => '1499.00', 'status' => 'refunded'],
            ['gateway_tx_ref' => 'tx_102', 'amount' => '1299.00', 'status' => 'refunded']
        );

        $this->assertFalse($result['matched']);
        $this->assertSame('amount_mismatch', $result['discrepancy_type']);
        $this->assertSame('1499.00', $result['expected_amount']);
        $this->assertSame('1299.00', $result['actual_amount']);
    }

    public function testDetectsMissingGatewayTransaction(): void
    {
        $result = $this->comparator->compare(
            ['order_id' => 103, 'gateway_tx_ref' => 'tx_103', 'amount' => '999.00', 'status' => 'captured'],
            null
        );

        $this->assertFalse($result['matched']);
        $this->assertSame('missing_gateway_tx', $result['discrepancy_type']);
    }
}
