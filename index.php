<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
start_session();
require_login();

$success = flash('success');
$actionError = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_fines') {
    if (!in_array($_SESSION['rol_nombre'] ?? '', ['administrador', 'operador'], true)) {
        http_response_code(403);
        $actionError = 'Tu rol no puede ejecutar el cálculo de multas.';
    } elseif (!csrf_is_valid($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        $actionError = 'La sesión del formulario expiró. Recarga la página e inténtalo de nuevo.';
    } else {
        try {
            $pdo = pdoActual();
            $statement = $pdo->prepare('CALL sp_actualizar_multas_vencidas(15.00, @registros_actualizados)');
            $statement->execute();
            $statement->closeCursor();
            $updated = (int) $pdo->query('SELECT @registros_actualizados')->fetchColumn();
            flash('success', "Corte de multas completado. Se actualizaron {$updated} ejemplar(es).");
            redirect('/index.php');
        } catch (PDOException $exception) {
            error_log('Error al ejecutar el corte de multas: ' . $exception->getMessage());
            $actionError = 'No fue posible ejecutar el corte de multas.';
        }
    }
}

$dbError = null;
$stats = [
    'libros' => 0,
    'ejemplares' => 0,
    'disponibles' => 0,
    'socios' => 0,
    'prestamos_activos' => 0,
    'prestamos_multa' => 0,
    'multas' => 0,
];
$pendingLoans = [];
$lowStock = [];
$auditLog = [];

try {
    $pdo = pdoActual();

    $stats['libros'] = (int) $pdo->query(
        'SELECT COUNT(*) FROM libros WHERE activo = 1'
    )->fetchColumn();
    $stock = $pdo->query(
        'SELECT COALESCE(SUM(stock_total), 0), COALESCE(SUM(stock_disponible), 0)
         FROM libros WHERE activo = 1'
    )->fetch(PDO::FETCH_NUM);
    $stats['ejemplares'] = (int) ($stock[0] ?? 0);
    $stats['disponibles'] = (int) ($stock[1] ?? 0);
    $stats['socios'] = (int) $pdo->query(
        'SELECT COUNT(*) FROM socios WHERE activo = 1'
    )->fetchColumn();
    $stats['prestamos_activos'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM prestamos WHERE estado = 'Activo'"
    )->fetchColumn();
    $stats['prestamos_multa'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM prestamos WHERE estado = 'Con Multa'"
    )->fetchColumn();
    $stats['multas'] = (float) $pdo->query(
        'SELECT COALESCE(SUM(monto_multa), 0) FROM detalle_prestamo'
    )->fetchColumn();

    $lowStock = $pdo->query(
        'SELECT titulo, stock_disponible, stock_total
         FROM libros
         WHERE activo = 1 AND stock_disponible <= 2
         ORDER BY stock_disponible ASC, titulo ASC
         LIMIT 5'
    )->fetchAll();

    $pendingLoans = $pdo->query(
        "SELECT dp.id_detalle, p.id_prestamo, p.fecha_limite, p.estado,
                CONCAT(s.nombre, ' ', s.apellidos) AS socio,
                l.titulo AS libro, dp.cantidad, dp.monto_multa,
                GREATEST(DATEDIFF(CURDATE(), p.fecha_limite), 0) AS dias_vencido
         FROM detalle_prestamo dp
         INNER JOIN prestamos p ON p.id_prestamo = dp.id_prestamo
         INNER JOIN socios s ON s.id_socio = p.id_socio
         INNER JOIN libros l ON l.id_libro = dp.id_libro
         WHERE dp.fecha_devuelto IS NULL
         ORDER BY p.fecha_limite ASC
         LIMIT 6"
    )->fetchAll();
    $auditLog = $pdo->query(
        'SELECT tabla_afectada, accion, registro_id, usuario_bd, fecha_hora, detalles
         FROM auditoria_sistema
         ORDER BY fecha_hora DESC, id_auditoria DESC
         LIMIT 6'
    )->fetchAll();
} catch (PDOException $exception) {
    error_log('Error al cargar el dashboard: ' . $exception->getMessage());
    $dbError = 'No fue posible cargar la información de la base de datos.';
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
    <title>Inicio | Biblioteca Crystal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        .dashboard-enter { animation: enter .35s ease-out both; }
        @keyframes enter {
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
                <div>
                    <p class="text-[15px] font-bold leading-tight">Biblioteca</p>
                    <p class="text-xs font-medium text-indigo-300">Crystal</p>
                </div>
            </a>

            <nav class="mt-10 space-y-1">
                <a href="<?= e(app_url('/index.php')) ?>" class="flex items-center gap-3 rounded-xl bg-indigo-500 px-3.5 py-3 text-sm font-semibold text-white shadow-lg shadow-indigo-950/20">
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
                        <?= htmlspecialchars(strtoupper(substr($username, 0, 1)), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-white"><?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?></p>
                        <p class="text-xs text-slate-400"><?= htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                </div>
                <a href="<?= e(app_url('/modules/auth/logout.php')) ?>" class="flex items-center justify-center gap-2 rounded-lg border border-white/10 py-2 text-xs font-semibold text-slate-300 transition hover:bg-white/10 hover:text-white">
                    <i data-lucide="log-out" class="h-3.5 w-3.5"></i>
                    Cerrar sesión
                </a>
            </div>
        </aside>

        <div class="lg:col-start-2">
            <header class="sticky top-0 z-20 border-b border-slate-200 bg-white/95 px-4 backdrop-blur sm:px-6 lg:px-8">
                <div class="flex h-16 items-center justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-indigo-600">Biblioteca Crystal</p>
                        <p class="text-sm font-semibold text-slate-900">Panel principal</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="hidden text-right sm:block">
                            <p class="text-sm font-semibold text-slate-900"><?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="text-xs text-slate-500"><?= htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-indigo-600 text-sm font-bold text-white">
                            <?= htmlspecialchars(strtoupper(substr($username, 0, 1)), ENT_QUOTES, 'UTF-8') ?>
                        </span>
                        <a href="<?= e(app_url('/modules/auth/logout.php')) ?>" class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600 lg:hidden" title="Cerrar sesión">
                            <i data-lucide="log-out" class="h-4 w-4"></i>
                        </a>
                    </div>
                </div>
            </header>
            <nav class="flex gap-1 overflow-x-auto border-b border-slate-200 bg-white px-4 py-2 lg:hidden">
                <a href="<?= e(app_url('/index.php')) ?>" class="whitespace-nowrap rounded-lg bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-700">Inicio</a>
                <a href="<?= e(app_url('/modules/books/index.php')) ?>" class="whitespace-nowrap rounded-lg px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100">Libros</a>
                <a href="<?= e(app_url('/modules/loans/index.php')) ?>" class="whitespace-nowrap rounded-lg px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100">Préstamos</a>
                <a href="<?= e(app_url('/modules/members/index.php')) ?>" class="whitespace-nowrap rounded-lg px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100">Socios</a>
                <a href="<?= e(app_url('/modules/reports.php')) ?>" class="whitespace-nowrap rounded-lg px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100">Reportes</a>
            </nav>

            <main class="dashboard-enter mx-auto max-w-[1500px] p-4 sm:p-6 lg:p-8">
                <section class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h1 class="text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">¡Hola, <?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>!</h1>
                        <p class="mt-1 text-sm text-slate-500">Resumen de la actividad bibliotecaria.</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <a href="<?= e(app_url('/modules/loans/index.php')) ?>" class="inline-flex h-10 items-center gap-2 rounded-lg bg-indigo-600 px-4 text-sm font-semibold text-white transition hover:bg-indigo-700">
                            <i data-lucide="plus" class="h-4 w-4"></i>Nuevo préstamo
                        </a>
                        <?php if (in_array($role, ['administrador', 'operador'], true)): ?>
                            <form method="post" onsubmit="return confirm('¿Actualizar las multas de todos los préstamos vencidos?');">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="update_fines">
                                <button type="submit" class="inline-flex h-10 items-center gap-2 rounded-lg border border-amber-200 bg-amber-50 px-4 text-sm font-semibold text-amber-700 transition hover:bg-amber-100">
                                    <i data-lucide="refresh-cw" class="h-4 w-4"></i>Actualizar multas
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </section>

                <?php if ($success !== null): ?>
                    <div role="status" class="mb-5 flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                        <i data-lucide="circle-check" class="h-4 w-4"></i><?= e($success) ?>
                    </div>
                <?php endif; ?>
                <?php if ($actionError !== null): ?>
                    <div role="alert" class="mb-5 flex items-center gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                        <i data-lucide="circle-alert" class="h-4 w-4"></i><?= e($actionError) ?>
                    </div>
                <?php endif; ?>
                <?php if ($dbError !== null): ?>
                    <div role="alert" class="mb-6 flex items-center gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                        <i data-lucide="circle-alert" class="h-4 w-4"></i>
                        <?= htmlspecialchars($dbError, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <section class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-start justify-between">
                            <div>
                                <p class="text-sm font-medium text-slate-500">Títulos registrados</p>
                                <p class="mt-2 text-3xl font-bold text-slate-950"><?= number_format($stats['libros']) ?></p>
                            </div>
                            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                                <i data-lucide="book-open" class="h-5 w-5"></i>
                            </span>
                        </div>
                        <p class="mt-3 text-xs text-slate-400"><?= number_format($stats['ejemplares']) ?> ejemplares en total</p>
                    </article>

                    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-start justify-between">
                            <div>
                                <p class="text-sm font-medium text-slate-500">Ejemplares disponibles</p>
                                <p class="mt-2 text-3xl font-bold text-emerald-600"><?= number_format($stats['disponibles']) ?></p>
                            </div>
                            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                                <i data-lucide="check-circle-2" class="h-5 w-5"></i>
                            </span>
                        </div>
                        <p class="mt-3 text-xs text-slate-400">Listos para préstamo</p>
                    </article>

                    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-start justify-between">
                            <div>
                                <p class="text-sm font-medium text-slate-500">Préstamos activos</p>
                                <p class="mt-2 text-3xl font-bold text-sky-600"><?= number_format($stats['prestamos_activos']) ?></p>
                            </div>
                            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                                <i data-lucide="calendar-clock" class="h-5 w-5"></i>
                            </span>
                        </div>
                        <p class="mt-3 text-xs text-slate-400"><?= number_format($stats['socios']) ?> socios registrados</p>
                    </article>

                    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-start justify-between">
                            <div>
                                <p class="text-sm font-medium text-slate-500">Préstamos con multa</p>
                                <p class="mt-2 text-3xl font-bold text-rose-600"><?= number_format($stats['prestamos_multa']) ?></p>
                            </div>
                            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                                <i data-lucide="badge-dollar-sign" class="h-5 w-5"></i>
                            </span>
                        </div>
                        <p class="mt-3 text-xs text-slate-400">Monto acumulado: $<?= number_format($stats['multas'], 2) ?></p>
                    </article>
                </section>

                <section class="grid gap-6 xl:grid-cols-[minmax(0,1.55fr)_minmax(280px,.75fr)]">
                    <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                            <div>
                                <h2 class="font-bold text-slate-900">Pendientes de devolución</h2>
                                <p class="mt-0.5 text-xs text-slate-500">Préstamos que todavía tienen ejemplares prestados</p>
                            </div>
                            <a href="<?= e(app_url('/modules/loans/index.php')) ?>" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">Ver todos</a>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="border-b border-slate-100 bg-slate-50 text-xs font-semibold uppercase text-slate-500">
                                    <tr>
                                        <th class="px-5 py-3">Socio</th>
                                        <th class="px-5 py-3">Libro</th>
                                        <th class="px-5 py-3">Límite</th>
                                        <th class="px-5 py-3">Estado</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <?php if ($pendingLoans === []): ?>
                                        <tr>
                                            <td colspan="4" class="px-5 py-8 text-center text-sm text-slate-400">No hay ejemplares pendientes de devolución.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($pendingLoans as $loan): ?>
                                            <tr class="hover:bg-slate-50">
                                                <td class="px-5 py-4 font-medium text-slate-900"><?= e($loan['socio']) ?></td>
                                                <td class="max-w-[220px] px-5 py-4 text-slate-600">
                                                    <span class="block truncate"><?= e($loan['libro']) ?></span>
                                                </td>
                                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">
                                                    <?= e($loan['fecha_limite']) ?>
                                                    <?php if ((int) $loan['dias_vencido'] > 0): ?>
                                                        <span class="mt-1 block text-xs font-semibold text-rose-600"><?= (int) $loan['dias_vencido'] ?> día(s) de retraso</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="px-5 py-4">
                                                    <?php
                                                    $statusClass = $loan['estado'] === 'Con Multa' ? 'bg-rose-50 text-rose-700' : 'bg-sky-50 text-sky-700';
                                                    ?>
                                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold <?= $statusClass ?>">
                                                        <?= e($loan['estado']) ?>
                                                    </span>
                                                    <?php if ((float) $loan['monto_multa'] > 0): ?>
                                                        <span class="mt-1 block text-xs text-rose-600">$<?= number_format((float) $loan['monto_multa'], 2) ?></span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </article>

                    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="mb-4">
                            <h2 class="font-bold text-slate-900">Stock bajo</h2>
                            <p class="mt-0.5 text-xs text-slate-500">Libros con 2 ejemplares o menos</p>
                        </div>
                        <?php if ($lowStock === []): ?>
                            <div class="rounded-xl border border-dashed border-slate-200 py-8 text-center">
                                <i data-lucide="check-circle-2" class="mx-auto mb-2 h-6 w-6 text-emerald-500"></i>
                                <p class="text-sm text-slate-500">No hay alertas de stock.</p>
                            </div>
                        <?php else: ?>
                            <div class="space-y-3">
                                <?php foreach ($lowStock as $book): ?>
                                    <div class="flex items-center gap-3 rounded-xl border border-slate-100 p-3">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                                            <i data-lucide="book" class="h-4 w-4"></i>
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-sm font-semibold text-slate-800"><?= htmlspecialchars($book['titulo'], ENT_QUOTES, 'UTF-8') ?></p>
                                            <p class="mt-0.5 text-xs text-slate-500"><?= (int) $book['stock_disponible'] ?> de <?= (int) $book['stock_total'] ?> disponibles</p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <a href="<?= e(app_url('/modules/books/index.php')) ?>" class="mt-4 flex h-10 items-center justify-center rounded-xl border border-slate-200 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                            Ver catálogo completo
                        </a>
                    </article>
                </section>

                <section class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <div>
                            <h2 class="font-bold text-slate-900">Actividad de auditoría</h2>
                            <p class="mt-0.5 text-xs text-slate-500">Cambios de inventario registrados por los triggers de MySQL.</p>
                        </div>
                        <span class="rounded-lg bg-slate-100 px-2.5 py-1 font-mono text-[11px] text-slate-500">auditoria_sistema</span>
                    </div>
                    <?php if ($auditLog === []): ?>
                        <p class="px-5 py-8 text-center text-sm text-slate-500">Todavía no hay registros de auditoría.</p>
                    <?php else: ?>
                        <div class="divide-y divide-slate-100">
                            <?php foreach ($auditLog as $entry): ?>
                                <div class="flex flex-col gap-1 px-5 py-3 sm:flex-row sm:items-center sm:justify-between">
                                    <div class="min-w-0">
                                        <p class="text-sm font-semibold text-slate-800"><?= e($entry['accion']) ?> · <?= e($entry['tabla_afectada']) ?> #<?= (int) $entry['registro_id'] ?></p>
                                        <p class="truncate text-xs text-slate-500"><?= e($entry['detalles'] ?? '') ?></p>
                                    </div>
                                    <span class="whitespace-nowrap text-xs text-slate-400"><?= e($entry['fecha_hora']) ?> · <?= e($entry['usuario_bd']) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            </main>
        </div>
    </div>
    <script>lucide.createIcons();</script>
</body>
</html>
