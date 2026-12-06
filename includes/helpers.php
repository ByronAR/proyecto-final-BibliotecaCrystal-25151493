<?php
// includes/helpers.php

/** Escapa texto para HTML */
function e(?string $str): string
{
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

function request_string(array $source, string $key): string
{
    $value = $source[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function utf8_length(string $value): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($value, 'UTF-8');
    }

    $length = preg_match_all('/./us', $value);
    return $length === false ? PHP_INT_MAX : $length;
}

/** Construye una URL local respetando si la aplicación está en una subcarpeta. */
function app_url(string $path): string
{
    $documentRoot = isset($_SERVER['DOCUMENT_ROOT'])
        ? realpath($_SERVER['DOCUMENT_ROOT'])
        : false;
    $applicationRoot = realpath(__DIR__ . '/..');
    $basePath = '';

    if ($documentRoot !== false && $applicationRoot !== false) {
        $documentRoot = rtrim(str_replace('\\', '/', $documentRoot), '/');
        $applicationRoot = rtrim(str_replace('\\', '/', $applicationRoot), '/');

        if (strcasecmp($applicationRoot, $documentRoot) !== 0) {
            $documentPrefix = $documentRoot . '/';
            if (strncasecmp($applicationRoot, $documentPrefix, strlen($documentPrefix)) === 0) {
                $basePath = '/' . substr($applicationRoot, strlen($documentPrefix));
            }
        }
    }

    return $basePath . '/' . ltrim($path, '/');
}

/** Redirige y corta ejecución */
function redirect(string $url): void
{
    header('Location: ' . app_url($url));
    exit;
}

/** Flash message: set o get */
function flash(string $key, ?string $msg = null): ?string
{
    if ($msg !== null) {
        $_SESSION['flash'][$key] = $msg;
        return null;
    }
    $val = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $val;
}

function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_is_valid(mixed $token): bool
{
    return isset($_SESSION['csrf_token'])
        && is_string($_SESSION['csrf_token'])
        && is_string($token)
        && hash_equals($_SESSION['csrf_token'], $token);
}

/** ¿Hay sesión activa? */
function estaLogueado(): bool
{
    return isset($_SESSION['usuario_id'], $_SESSION['rol_nombre']);
}

/** ¿El usuario actual tiene alguno de estos roles? */
function esRol(string ...$roles): bool
{
    if (!estaLogueado()) return false;
    return in_array($_SESSION['rol_nombre'] ?? '', $roles, true);
}

/** Exige uno de estos roles o corta con 403 */
function requiereRol(string ...$roles): void
{
    if (!esRol(...$roles)) {
        http_response_code(403);
        die('<div style="font-family:sans-serif;padding:2rem">'
          . '<h2>403 — Acceso denegado</h2>'
          . '<p>No tienes permisos para esta sección.</p>'
          . '<a href="' . e(app_url('/index.php')) . '">Volver al inicio</a></div>');
    }
}
