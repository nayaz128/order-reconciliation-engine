<?php

declare(strict_types=1);

namespace App\Http;

use App\Infrastructure\PaymentEventRepository;
use Nyholm\Psr7\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class IdempotencyMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly PaymentEventRepository $repository
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $key = trim($request->getHeaderLine('Idempotency-Key'));
        if ($key === '') {
            $body = json_encode(['error' => 'Missing required Idempotency-Key header.'], JSON_THROW_ON_ERROR);
            return new Response(400, ['Content-Type' => 'application/json'], $body);
        }

        $rawBody = (string) $request->getBody();
        $requestHash = hash('sha256', $request->getMethod() . ':' . $request->getUri()->getPath() . ':' . $rawBody);

        $existing = $this->repository->findIdempotencyRecord($key);
        if ($existing !== null) {
            if (!hash_equals($existing['request_hash'], $requestHash)) {
                $conflictBody = json_encode([
                    'error' => 'Idempotency-Key already used with a different request payload.',
                ], JSON_THROW_ON_ERROR);
                return new Response(409, ['Content-Type' => 'application/json'], $conflictBody);
            }

            return new Response(
                (int) $existing['response_code'],
                ['Content-Type' => 'application/json', 'X-Idempotency-Replayed' => 'true'],
                (string) $existing['response_body']
            );
        }

        $request = $request->withAttribute('idempotency_key', $key)
            ->withAttribute('idempotency_request_hash', $requestHash);

        $response = $handler->handle($request);

        if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 500) {
            $this->repository->saveIdempotencyRecord(
                $key,
                $request->getUri()->getPath(),
                $requestHash,
                $response->getStatusCode(),
                (string) $response->getBody()
            );
        }

        return $response;
    }
}
