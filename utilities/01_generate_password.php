<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

fwrite(STDOUT, 'Contraseña a convertir en hash: ');
$password = rtrim((string) fgets(STDIN), "\r\n");

if ($password === '') {
    fwrite(STDERR, "La contraseña no puede estar vacía.\n");
    exit(1);
}

fwrite(STDOUT, password_hash($password, PASSWORD_DEFAULT) . PHP_EOL);
