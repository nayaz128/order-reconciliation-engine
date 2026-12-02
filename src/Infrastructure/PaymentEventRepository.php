<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Domain\PaymentStateMachine;
use DateTimeImmutable;
use PDO;
use Throwable;

final class PaymentEventRepository
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly PaymentStateMachine $stateMachine
    ) {
    }

    /**
     * @return array{idempotency_key: string, request_hash: string, response_code: int, response_body: string}|null
     */
    public function findIdempotencyRecord(string $key): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT idempotency_key, request_hash, response_code, response_body
             FROM idempotency_keys
             WHERE idempotency_key = :key AND expires_at > NOW()
             LIMIT 1'
        );
        $stmt->execute(['key' => $key]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    public function saveIdempotencyRecord(
        string $key,
        string $endpoint,
        string $requestHash,
        int $responseCode,
        string $responseBody,
        int $ttlSeconds = 86400
    ): void {
        $expiresAt = (new DateTimeImmutable(sprintf('+%d seconds', $ttlSeconds)))->format('Y-m-d H:i:s');

        $stmt = $this->pdo->prepare(
            'INSERT INTO idempotency_keys (idempotency_key, endpoint, request_hash, response_code, response_body, expires_at)
             VALUES (:key, :endpoint, :hash, :code, :body, :expires_at)'
        );
        $stmt->execute([
            'key' => $key,
            'endpoint' => $endpoint,
            'hash' => $requestHash,
            'code' => $responseCode,
            'body' => $responseBody,
            'expires_at' => $expiresAt,
        ]);
    }

    /**
     * @param array{
     *     external_order_ref: string,
     *     currency: string,
     *     total_amount: string,
     *     gateway_name: string,
     *     gateway_tx_ref: string,
     *     event_type: string,
     *     amount: string,
     *     status: string,
     *     payload: array<string, mixed>
     * } $event
     * @return array{order_id: int, external_order_ref: string, order_status: string, transaction_id: int}
     */
    public function recordPaymentEvent(array $event): array
    {
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(
                'SELECT id, external_order_ref, status
                 FROM orders
                 WHERE external_order_ref = :ref
                 FOR UPDATE'
            );
            $stmt->execute(['ref' => $event['external_order_ref']]);
            $order = $stmt->fetch();

            if ($order === false) {
                $this->stateMachine->assertTransition('pending', $event['status']);

                $insertOrder = $this->pdo->prepare(
                    'INSERT INTO orders (external_order_ref, currency, total_amount, status)
                     VALUES (:ref, :currency, :total_amount, :status)'
                );
                $insertOrder->execute([
                    'ref' => $event['external_order_ref'],
                    'currency' => strtoupper($event['currency']),
                    'total_amount' => $event['total_amount'],
                    'status' => $event['status'],
                ]);
                $orderId = (int) $this->pdo->lastInsertId();
                $nextOrderStatus = $event['status'];
            } else {
                $orderId = (int) $order['id'];
                $currentStatus = (string) $order['status'];
                $nextOrderStatus = $event['status'];

                $this->stateMachine->assertTransition($currentStatus, $nextOrderStatus);

                if ($currentStatus !== $nextOrderStatus) {
                    $updateOrder = $this->pdo->prepare(
                        'UPDATE orders SET status = :status WHERE id = :id'
                    );
                    $updateOrder->execute([
                        'status' => $nextOrderStatus,
                        'id' => $orderId,
                    ]);
                }
            }

            $insertTx = $this->pdo->prepare(
                'INSERT INTO payment_transactions
                    (order_id, gateway_name, gateway_tx_ref, event_type, amount, status, payload_json)
                 VALUES
                    (:order_id, :gateway_name, :gateway_tx_ref, :event_type, :amount, :status, :payload_json)'
            );
            $insertTx->execute([
                'order_id' => $orderId,
                'gateway_name' => $event['gateway_name'],
                'gateway_tx_ref' => $event['gateway_tx_ref'],
                'event_type' => $event['event_type'],
                'amount' => $event['amount'],
                'status' => $event['status'],
                'payload_json' => json_encode($event['payload'], JSON_THROW_ON_ERROR),
            ]);
            $txId = (int) $this->pdo->lastInsertId();

            $this->pdo->commit();

            return [
                'order_id' => $orderId,
                'external_order_ref' => $event['external_order_ref'],
                'order_status' => $nextOrderStatus,
                'transaction_id' => $txId,
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
