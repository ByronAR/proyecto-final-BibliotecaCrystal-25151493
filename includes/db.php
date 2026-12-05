<?php
// includes/db.php
// Conexión PDO con caché por perfil.

function getPDO(string $perfil = 'login'): PDO
{
    static $pool = [];

    if (isset($pool[$perfil])) {
        return $pool[$perfil];
    }

    $config = require __DIR__ . '/../config/database.php';

    if (!isset($config['users'][$perfil])) {
        throw new RuntimeException("Perfil de conexión no válido: $perfil");
    }

    $creds = $config['users'][$perfil];
    if ($creds['pass'] === '') {
        throw new RuntimeException("Configura la contraseña del perfil de conexión: $perfil");
    }

    return $pool[$perfil] = new PDO(
        $config['dsn'],
        $creds['user'],
        $creds['pass'],
        $config['options']
    );
}

/**
 * Devuelve la conexión correspondiente al usuario logueado en la app.
 * Si no hay sesión, devuelve la conexión de login (solo lectura).
 */
function pdoActual(): PDO
{
    if (session_status() !== PHP_SESSION_ACTIVE || !isset($_SESSION['rol_nombre'])) {
        return getPDO('login');
    }

    $perfil = [
        'administrador' => 'admin',
        'operador' => 'operador',
        'auditor' => 'auditor',
    ][$_SESSION['rol_nombre']] ?? null;

    if ($perfil === null) {
        throw new RuntimeException('El rol de usuario de la sesión no es válido.');
    }

    return getPDO($perfil);
}