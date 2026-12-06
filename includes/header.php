<?php

declare(strict_types=1);

$pageTitle = $pageTitle ?? 'Sistema de biblioteca';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$username = $_SESSION['usuario'] ?? 'Usuario';
$role = $_SESSION['rol_nombre'] ?? 'usuario';
$roleLabels = [
    'administrador' => 'Administrador',
    'operador' => 'Operador',
    'auditor' => 'Auditor',
];
$roleLabel = $roleLabels[$role] ?? ucfirst($role);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | Biblioteca Crystal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        .page-enter { animation: pageEnter .35s ease-out both; }
        @keyframes pageEnter {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body class="min-h-screen bg-slate-100 text-slate-800">
    <div class="min-h-screen lg:grid lg:grid-cols-[250px_minmax(0,1fr)]">
        <aside class="fixed inset-y-0 left-0 z-30 hidden w-[250px] flex-col bg-[#111827] px-5 py-6 lg:flex">
            <a href="<?= e(app_url('/index.php')) ?>" class="flex items-center gap-3 px-2 text-white">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-500 shadow-lg shadow-indigo-950/40">
                    <i data-lucide="library" class="h-5 w-5"></i>
                </span>
                <span>
                    <span class="block text-[15px] font-bold leading-tight">Biblioteca</span>
                    <span class="block text-xs font-medium text-indigo-300">Crystal</span>
                </span>
            </a>

            <nav class="mt-10 space-y-1">
                <a href="<?= e(app_url('/index.php')) ?>" class="flex items-center gap-3 rounded-xl px-3.5 py-3 text-sm font-medium text-slate-300 transition hover:bg-white/5 hover:text-white">
                    <i data-lucide="layout-dashboard" class="h-4 w-4"></i>
                    Inicio
                </a>
                <a href="<?= e(app_url('/modules/books/index.php')) ?>" class="flex items-center gap-3 rounded-xl px-3.5 py-3 text-sm font-medium text-slate-300 transition hover:bg-white/5 hover:text-white">
                    <i data-lucide="book-open" class="h-4 w-4"></i>
                    Libros
                </a>
                <a href="<?= e(app_url('/modules/loans/index.php')) ?>" class="flex items-center gap-3 rounded-xl px-3.5 py-3 text-sm font-medium text-slate-300 transition hover:bg-white/5 hover:text-white">
                    <i data-lucide="arrow-left-right" class="h-4 w-4"></i>
                    Préstamos
                </a>
                <a href="<?= e(app_url('/modules/members/index.php')) ?>" class="flex items-center gap-3 rounded-xl px-3.5 py-3 text-sm font-medium text-slate-300 transition hover:bg-white/5 hover:text-white">
                    <i data-lucide="users-round" class="h-4 w-4"></i>
                    Socios
                </a>
                <a href="<?= e(app_url('/modules/reports.php')) ?>" class="flex items-center gap-3 rounded-xl px-3.5 py-3 text-sm font-medium text-slate-300 transition hover:bg-white/5 hover:text-white">
                    <i data-lucide="chart-no-axes-combined" class="h-4 w-4"></i>
                    Reportes
                </a>
                <?php if ($role === 'administrador'): ?>
                    <a href="<?= e(app_url('/modules/backups.php')) ?>" class="flex items-center gap-3 rounded-xl px-3.5 py-3 text-sm font-medium text-slate-300 transition hover:bg-white/5 hover:text-white">
                        <i data-lucide="database-backup" class="h-4 w-4"></i>
                        Respaldos
                    </a>
                <?php endif; ?>
            </nav>

            <div class="mt-auto rounded-2xl border border-white/10 bg-white/5 p-4">
                <div class="mb-3 flex items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-indigo-500 text-sm font-bold text-white">
                        <?= e(strtoupper(substr($username, 0, 1))) ?>
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-white"><?= e($username) ?></p>
                        <p class="text-xs text-slate-400"><?= e($roleLabel) ?></p>
                    </div>
                </div>
                <a href="<?= e(app_url('/modules/auth/logout.php')) ?>" class="flex items-center justify-center gap-2 rounded-lg border border-white/10 py-2 text-xs font-semibold text-slate-300 transition hover:bg-white/10 hover:text-white">
                    <i data-lucide="log-out" class="h-3.5 w-3.5"></i>
                    Cerrar sesión
                </a>
            </div>
        </aside>

        <div class="min-w-0 lg:col-start-2">
            <header class="sticky top-0 z-20 border-b border-slate-200 bg-white/95 px-4 backdrop-blur sm:px-6 lg:px-8">
                <div class="flex h-16 items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-indigo-600">Biblioteca Crystal</p>
                        <p class="text-sm font-semibold text-slate-900"><?= e($pageTitle) ?></p>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="hidden text-right sm:block">
                            <p class="text-sm font-semibold text-slate-900"><?= e($username) ?></p>
                            <p class="text-xs text-slate-500"><?= e($roleLabel) ?></p>
                        </div>
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-indigo-600 text-sm font-bold text-white">
                            <?= e(strtoupper(substr($username, 0, 1))) ?>
                        </span>
                        <a href="<?= e(app_url('/modules/auth/logout.php')) ?>" class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600 lg:hidden" aria-label="Cerrar sesión">
                            <i data-lucide="log-out" class="h-4 w-4"></i>
                        </a>
                    </div>
                </div>
                <nav class="-mx-4 flex gap-1 overflow-x-auto border-t border-slate-100 px-4 py-2 lg:hidden">
                    <a href="<?= e(app_url('/index.php')) ?>" class="whitespace-nowrap rounded-lg px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100">Inicio</a>
                    <a href="<?= e(app_url('/modules/books/index.php')) ?>" class="whitespace-nowrap rounded-lg px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100">Libros</a>
                    <a href="<?= e(app_url('/modules/loans/index.php')) ?>" class="whitespace-nowrap rounded-lg px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100">Préstamos</a>
                    <a href="<?= e(app_url('/modules/members/index.php')) ?>" class="whitespace-nowrap rounded-lg px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100">Socios</a>
                    <a href="<?= e(app_url('/modules/reports.php')) ?>" class="whitespace-nowrap rounded-lg px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100">Reportes</a>
                    <?php if ($role === 'administrador'): ?>
                        <a href="<?= e(app_url('/modules/backups.php')) ?>" class="whitespace-nowrap rounded-lg px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100">Respaldos</a>
                    <?php endif; ?>
                </nav>
            </header>

            <main class="page-enter mx-auto min-h-[calc(100vh-7rem)] w-full max-w-[1500px] p-4 sm:p-6 lg:p-8">
