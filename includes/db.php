<?php

declare(strict_types=1);

function database(): PDO
{
    static $connection;

    if (!$connection instanceof PDO) {
        $connection = require __DIR__ . '/../config/database.php';
    }

    return $connection;
}
