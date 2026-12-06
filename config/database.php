<?php

declare(strict_types=1);

$host = getenv('DB_HOST') ?: 'localhost';
$port = getenv('DB_PORT') ?: '3306';
$database = getenv('DB_NAME') ?: 'biblioteca_db';

$profiles = [
    'login' => ['app_login', 'DB_LOGIN_PASSWORD', 'LoginApp2026*'],
    'admin' => ['usr_admin', 'DB_ADMIN_PASSWORD', 'AdminWeb2026*'],
    'operador' => ['usr_operador', 'DB_OPERADOR_PASSWORD', 'OperadorWeb2026*'],
    'auditor' => ['usr_auditor', 'DB_AUDITOR_PASSWORD', 'AuditorWeb2026*'],
];

$users = [];
foreach ($profiles as $profile => [$defaultUser, $passwordVariable, $defaultPassword]) {
    $users[$profile] = [
        'user' => getenv('DB_' . strtoupper($profile) . '_USER') ?: $defaultUser,
        'pass' => getenv($passwordVariable) ?: $defaultPassword,
    ];
}

return [
    'database' => $database,
    'dsn' => sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $host,
        $port,
        $database
    ),
    'options' => [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ],
    'users' => $users,
];
