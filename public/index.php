<?php

declare(strict_types=1);

use App\Application\PaymentEventProcessor;
use App\Domain\PaymentStateMachine;
use App\Http\IdempotencyMiddleware;
use App\Http\PaymentEventController;
use App\Infrastructure\DatabaseConnection;
use App\Infrastructure\PaymentEventRepository;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Factory\AppFactory;

require __DIR__ . '/../vendor/autoload.php';

$dbConfig = require __DIR__ . '/../config/database.php';
$pdo = DatabaseConnection::create($dbConfig);
$stateMachine = new PaymentStateMachine();
$repository = new PaymentEventRepository($pdo, $stateMachine);
$processor = new PaymentEventProcessor($repository);
$controller = new PaymentEventController($processor);
$idempotencyMiddleware = new IdempotencyMiddleware($repository);

$app = AppFactory::create();
$app->addErrorMiddleware(true, true, true);

$app->get('/health', function (Request $request, Response $response): Response {
    $payload = json_encode([
        'status' => 'ok',
        'php_version' => PHP_VERSION,
        'timestamp' => time(),
    ], JSON_THROW_ON_ERROR);

    $response->getBody()->write($payload);
    return $response->withHeader('Content-Type', 'application/json');
});

$app->post('/api/v1/payments/events', [$controller, 'store'])
    ->add($idempotencyMiddleware);

$app->run();
