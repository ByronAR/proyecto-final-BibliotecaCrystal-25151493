<?php

declare(strict_types=1);

function start_session(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start([
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
            'use_strict_mode' => true,
        ]);
    }
}

function require_login(): void
{
    start_session();

    if (!isset($_SESSION['user_id'])) {
        header('Location: /modules/auth/login.php');
        exit;
    }
}

function current_user_role(): ?string
{
    start_session();
    return isset($_SESSION['role']) ? (string) $_SESSION['role'] : null;
}
