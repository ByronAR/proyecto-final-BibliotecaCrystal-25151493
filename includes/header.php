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
</header>
<main class="container">
