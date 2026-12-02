<?php

declare(strict_types=1);

namespace App\Http;

use App\Application\PaymentEventProcessor;
use App\Domain\InvalidStateTransitionException;
use Nyholm\Psr7\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class PaymentEventController
{
    public function __construct(
        private readonly PaymentEventProcessor $processor
    ) {
    }

    public function store(ServerRequestInterface $request): ResponseInterface
    {
        $raw = (string) $request->getBody();
        $data = json_decode($raw, true);

        if (!is_array($data)) {
            return $this->json(['error' => 'Invalid JSON payload.'], 400);
        }

        foreach (['external_order_ref', 'gateway_name', 'gateway_tx_ref', 'event_type', 'amount', 'status'] as $field) {
            if (!isset($data[$field]) || trim((string) $data[$field]) === '') {
                return $this->json(['error' => sprintf('Missing required field: %s', $field)], 422);
            }
        }

        if (!is_numeric($data['amount']) || (float) $data['amount'] <= 0) {
            return $this->json(['error' => 'Amount must be a positive number.'], 422);
        }

        try {
            $result = $this->processor->process($data);
            return $this->json(['data' => $result], 201);
        } catch (InvalidStateTransitionException $e) {
            return $this->json(['error' => $e->getMessage()], 422);
        }
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function json(array $payload, int $status): ResponseInterface
    {
        $body = json_encode($payload, JSON_THROW_ON_ERROR);
        return new Response($status, ['Content-Type' => 'application/json'], $body);
    }
}
