<?php

declare(strict_types=1);

fwrite(STDERR, 'Contraseña para generar el hash: ');
$password = fgets(STDIN);

if ($password === false || trim($password) === '') {
    fwrite(STDERR, "La contraseña no puede estar vacía.\n");
    exit(2);
}

echo password_hash(rtrim($password, "\r\n"), PASSWORD_DEFAULT) . PHP_EOL;
