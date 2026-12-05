<?php

declare(strict_types=1);

$pageTitle = $pageTitle ?? 'Sistema de biblioteca';
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="/assets/css/styles.css">
</head>
<body>
<header class="site-header">
    <a href="/">Sistema de biblioteca</a>
    <?php if (function_exists('estaLogueado') && estaLogueado()): ?>
        <nav aria-label="Navegación principal">
            <a href="/modules/books/index.php">Libros</a>
            <a href="/modules/reports.php">Reportes</a>
            <?php if (esRol('administrador')): ?>
                <a href="/modules/backups.php">Respaldos</a>
            <?php endif; ?>
            <a href="/modules/auth/logout.php">Salir (<?= htmlspecialchars($_SESSION['usuario'] ?? '', ENT_QUOTES, 'UTF-8') ?>)</a>
        </nav>
    <?php endif; ?>
</header>
<main class="container">
