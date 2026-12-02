<?php

declare(strict_types=1);

return [
    'host' => getenv('DB_HOST') ?: '127.0.0.1',
    'port' => getenv('DB_PORT') ?: '3307',
    'database' => getenv('DB_DATABASE') ?: 'reconciliation_db',
    'username' => getenv('DB_USERNAME') ?: 'app_user',
    'password' => getenv('DB_PASSWORD') ?: 'app_password',
    'charset' => 'utf8mb4',
];
