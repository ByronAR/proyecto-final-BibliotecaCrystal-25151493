<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../includes/db.php';

fwrite(STDOUT, 'Usuario de biblioteca: ');
$username = trim((string) fgets(STDIN));
if ($username === '') {
    fwrite(STDERR, "Debes indicar un usuario.\n");
    exit(1);
}

fwrite(STDOUT, 'Nueva contraseña (mínimo 12 caracteres): ');
$password = rtrim((string) fgets(STDIN), "\r\n");
fwrite(STDOUT, 'Confirma la contraseña: ');
$confirmation = rtrim((string) fgets(STDIN), "\r\n");

if (strlen($password) < 12) {
    fwrite(STDERR, "La contraseña debe tener al menos 12 caracteres.\n");
    exit(1);
}

if (!hash_equals($password, $confirmation)) {
    fwrite(STDERR, "Las contraseñas no coinciden.\n");
    exit(1);
}

$statement = getPDO('admin')->prepare(
    'UPDATE usuarios SET contrasena = :contrasena WHERE usuario = :usuario'
);
$statement->execute([
    'contrasena' => password_hash($password, PASSWORD_DEFAULT),
    'usuario' => $username,
]);

if ($statement->rowCount() !== 1) {
    fwrite(STDERR, "No se encontró el usuario indicado; no se actualizó ninguna cuenta.\n");
    exit(1);
}

fwrite(STDOUT, "Contraseña actualizada para {$username}.\n");
