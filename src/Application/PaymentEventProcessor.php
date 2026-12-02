<?php

declare(strict_types=1);

namespace App\Application;

use App\Infrastructure\PaymentEventRepository;

final class PaymentEventProcessor
{
    public function __construct(
        private readonly PaymentEventRepository $repository
    ) {
    }

    /**
     * @param array<string, mixed> $input
     * @return array{order_id: int, external_order_ref: string, order_status: string, transaction_id: int}
     */
    public function process(array $input): array
    {
        return $this->repository->recordPaymentEvent([
            'external_order_ref' => (string) $input['external_order_ref'],
            'currency' => (string) ($input['currency'] ?? 'AED'),
            'total_amount' => number_format((float) ($input['total_amount'] ?? $input['amount']), 2, '.', ''),
            'gateway_name' => (string) $input['gateway_name'],
            'gateway_tx_ref' => (string) $input['gateway_tx_ref'],
            'event_type' => (string) $input['event_type'],
            'amount' => number_format((float) $input['amount'], 2, '.', ''),
            'status' => (string) $input['status'],
            'payload' => $input,
        ]);
    }
}
