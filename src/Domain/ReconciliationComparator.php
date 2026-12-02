<?php

declare(strict_types=1);

namespace App\Domain;

final class ReconciliationComparator
{
    /**
     * @param array{gateway_tx_ref: string, amount: string, status: string, order_id?: int|null}|null $localRecord
     * @param array{gateway_tx_ref: string, amount: string, status: string}|null $gatewayRecord
     * @return array{
     *     matched: bool,
     *     discrepancy_type?: string,
     *     order_id?: int|null,
     *     gateway_tx_ref: string,
     *     expected_amount?: string,
     *     actual_amount?: string,
     *     reason?: string
     * }
     */
    public function compare(?array $localRecord, ?array $gatewayRecord): array
    {
        if ($localRecord === null && $gatewayRecord === null) {
            throw new \InvalidArgumentException('Both localRecord and gatewayRecord cannot be null.');
        }

        if ($localRecord === null) {
            return [
                'matched' => false,
                'discrepancy_type' => 'missing_local_tx',
                'order_id' => null,
                'gateway_tx_ref' => $gatewayRecord['gateway_tx_ref'],
                'expected_amount' => '0.00',
                'actual_amount' => $gatewayRecord['amount'],
                'reason' => 'Transaction exists in gateway settlement but is missing locally.',
            ];
        }

        if ($gatewayRecord === null) {
            return [
                'matched' => false,
                'discrepancy_type' => 'missing_gateway_tx',
                'order_id' => $localRecord['order_id'] ?? null,
                'gateway_tx_ref' => $localRecord['gateway_tx_ref'],
                'expected_amount' => $localRecord['amount'],
                'actual_amount' => '0.00',
                'reason' => 'Transaction exists locally but is missing from gateway settlement.',
            ];
        }

        $txRef = $localRecord['gateway_tx_ref'];
        $orderId = $localRecord['order_id'] ?? null;

        if (bccomp($localRecord['amount'], $gatewayRecord['amount'], 2) !== 0) {
            return [
                'matched' => false,
                'discrepancy_type' => 'amount_mismatch',
                'order_id' => $orderId,
                'gateway_tx_ref' => $txRef,
                'expected_amount' => $localRecord['amount'],
                'actual_amount' => $gatewayRecord['amount'],
                'reason' => sprintf(
                    'Amount mismatch: expected %s locally, got %s in gateway settlement.',
                    $localRecord['amount'],
                    $gatewayRecord['amount']
                ),
            ];
        }

        if ($localRecord['status'] !== $gatewayRecord['status']) {
            return [
                'matched' => false,
                'discrepancy_type' => 'status_mismatch',
                'order_id' => $orderId,
                'gateway_tx_ref' => $txRef,
                'expected_amount' => $localRecord['amount'],
                'actual_amount' => $gatewayRecord['amount'],
                'reason' => sprintf(
                    'Status mismatch: expected "%s" locally, got "%s" in gateway settlement.',
                    $localRecord['status'],
                    $gatewayRecord['status']
                ),
            ];
        }

        return [
            'matched' => true,
            'order_id' => $orderId,
            'gateway_tx_ref' => $txRef,
        ];
    }
}
