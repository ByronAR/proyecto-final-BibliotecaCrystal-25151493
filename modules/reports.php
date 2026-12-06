<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_login();

$fechaInicio = trim((string) ($_GET['fecha_inicio'] ?? ''));
$fechaFin = trim((string) ($_GET['fecha_fin'] ?? ''));
$error = null;
$loans = [];
$rawStockMinimo = $_GET['stock_minimo'] ?? null;
$stockMinimo = $rawStockMinimo === null || $rawStockMinimo === ''
    ? 2
    : filter_var($rawStockMinimo, FILTER_VALIDATE_INT);
if ($stockMinimo === false || $stockMinimo < 0 || $stockMinimo > 100) {
    $error = 'El umbral de stock debe ser un número entre 0 y 100.';
    $stockMinimo = 2;
}
$reportRequested = $fechaInicio !== '' || $fechaFin !== '';

if ($reportRequested) {
    $validStart = preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaInicio)
        && checkdate((int) substr($fechaInicio, 5, 2), (int) substr($fechaInicio, 8, 2), (int) substr($fechaInicio, 0, 4));
    $validEnd = preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaFin)
        && checkdate((int) substr($fechaFin, 5, 2), (int) substr($fechaFin, 8, 2), (int) substr($fechaFin, 0, 4));

    if (!$validStart || !$validEnd || $fechaInicio > $fechaFin) {
        $error = 'Selecciona un rango de fechas válido.';
    } else {
        $statement = pdoActual()->prepare('CALL sp_reporte_prestamos_fechas(?, ?)');
        $statement->execute([$fechaInicio, $fechaFin]);
        $loans = $statement->fetchAll();
        $statement->closeCursor();
    }
}

$categoryStatement = pdoActual()->prepare('CALL sp_reporte_estadisticas_categorias(?)');
$categoryStatement->execute([$stockMinimo]);
$categories = $categoryStatement->fetchAll();
$categoryStatement->closeCursor();

$pageTitle = 'Reportes';
require __DIR__ . '/../includes/header.php';
?>
<div class="mb-6">
    <p class="mb-2 text-sm font-semibold text-indigo-600">Análisis y seguimiento</p>
    <h1 class="text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">Reportes</h1>
    <p class="mt-1 text-sm text-slate-500">Consulta los préstamos y el estado del inventario de la biblioteca.</p>
</div>

<?php if ($error !== null): ?>
    <div role="alert" class="mb-5 flex items-center gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
        <i data-lucide="circle-alert" class="h-4 w-4 shrink-0"></i>
        <?= e($error) ?>
    </div>
<?php endif; ?>

<section class="mb-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="flex flex-col gap-4 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div>
            <div class="flex items-center gap-2">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                    <i data-lucide="calendar-range" class="h-4 w-4"></i>
                </span>
                <h2 class="font-bold text-slate-900">Préstamos por periodo</h2>
            </div>
            <p class="mt-2 text-sm text-slate-500">Selecciona un rango para consultar los movimientos.</p>
        </div>
        <form method="get" class="grid gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
            <input type="hidden" name="stock_minimo" value="<?= (int) $stockMinimo ?>">
            <div>
                <label for="fecha_inicio" class="mb-1.5 block text-xs font-semibold text-slate-600">Desde</label>
                <input id="fecha_inicio" name="fecha_inicio" type="date" value="<?= e($fechaInicio) ?>" required
                    class="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-700 outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
            </div>
            <div>
                <label for="fecha_fin" class="mb-1.5 block text-xs font-semibold text-slate-600">Hasta</label>
                <input id="fecha_fin" name="fecha_fin" type="date" value="<?= e($fechaFin) ?>" required
                    class="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-700 outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
            </div>
            <button type="submit" class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-200">
                <i data-lucide="search" class="h-4 w-4"></i>
                Consultar
            </button>
        </form>
    </div>

    <?php if ($reportRequested && $error === null && $loans === []): ?>
        <div class="px-5 py-10 text-center sm:px-6">
            <span class="mx-auto mb-3 flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-slate-500">
                <i data-lucide="inbox" class="h-5 w-5"></i>
            </span>
            <p class="font-semibold text-slate-700">Sin resultados para este periodo</p>
            <p class="mt-1 text-sm text-slate-500">Prueba con otras fechas para consultar préstamos.</p>
        </div>
    <?php elseif ($loans !== []): ?>
        <div class="flex items-center justify-between px-5 py-3 text-xs text-slate-500 sm:px-6">
            <span><?= count($loans) ?> registros encontrados</span>
            <span><?= e($fechaInicio) ?> — <?= e($fechaFin) ?></span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[850px] text-left text-sm">
                <thead class="border-y border-slate-100 bg-slate-50 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Préstamo</th>
                        <th class="px-5 py-3">Socio</th>
                        <th class="px-5 py-3">Libro</th>
                        <th class="px-5 py-3">Prestado</th>
                        <th class="px-5 py-3">Fecha límite</th>
                        <th class="px-5 py-3">Devuelto</th>
                        <th class="px-5 py-3 text-right">Multa</th>
                        <th class="px-5 py-3">Estado</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($loans as $loan): ?>
                        <?php
                        $statusClass = match ($loan['estado']) {
                            'Activo' => 'bg-sky-50 text-sky-700',
                            'Devuelto' => 'bg-emerald-50 text-emerald-700',
                            default => 'bg-amber-50 text-amber-700',
                        };
                        ?>
                        <tr class="transition hover:bg-slate-50">
                            <td class="px-5 py-4 font-mono text-xs font-semibold text-slate-500">#<?= (int) $loan['id_prestamo'] ?></td>
                            <td class="px-5 py-4 font-medium text-slate-800"><?= e($loan['socio']) ?></td>
                            <td class="max-w-[240px] px-5 py-4">
                                <span class="block truncate font-medium text-slate-800"><?= e($loan['libro']) ?></span>
                                <span class="text-xs text-slate-400"><?= (int) ($loan['cantidad'] ?? 1) ?> ejemplar(es)</span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-slate-600"><?= e($loan['fecha_prestamo']) ?></td>
                            <td class="whitespace-nowrap px-5 py-4 text-slate-600"><?= e($loan['fecha_limite']) ?></td>
                            <td class="whitespace-nowrap px-5 py-4 text-slate-600"><?= e($loan['fecha_devuelto']) ?></td>
                            <td class="whitespace-nowrap px-5 py-4 text-right font-medium text-slate-700">$<?= number_format((float) $loan['monto_multa'], 2) ?></td>
                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold <?= $statusClass ?>"><?= e($loan['estado']) ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="px-5 py-8 text-sm text-slate-500 sm:px-6">
            Selecciona las fechas para ver los préstamos de un periodo.
        </div>
    <?php endif; ?>
</section>

<section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="flex flex-col gap-1 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div>
            <h2 class="font-bold text-slate-900">Inventario por categoría</h2>
            <p class="mt-1 text-sm text-slate-500">Títulos, ejemplares y actividad de cada categoría.</p>
        </div>
        <form method="get" class="flex flex-wrap items-end gap-2">
            <?php if ($fechaInicio !== ''): ?><input type="hidden" name="fecha_inicio" value="<?= e($fechaInicio) ?>"><?php endif; ?>
            <?php if ($fechaFin !== ''): ?><input type="hidden" name="fecha_fin" value="<?= e($fechaFin) ?>"><?php endif; ?>
            <label for="stock_minimo" class="text-xs font-semibold text-slate-600">Alerta de stock ≤</label>
            <input id="stock_minimo" name="stock_minimo" type="number" min="0" max="100" value="<?= (int) $stockMinimo ?>"
                class="h-9 w-20 rounded-lg border border-slate-300 px-2 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
            <button type="submit" class="h-9 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">Aplicar</button>
        </form>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[760px] text-left text-sm">
            <thead class="border-b border-slate-100 bg-slate-50 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-5 py-3">Categoría</th>
                    <th class="px-5 py-3 text-right">Títulos</th>
                    <th class="px-5 py-3 text-right">Ejemplares</th>
                    <th class="px-5 py-3 text-right">Disponibles</th>
                    <th class="px-5 py-3 text-right">Stock bajo</th>
                    <th class="px-5 py-3 text-right">Préstamos</th>
                    <th class="px-5 py-3 text-right">Multas</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if ($categories === []): ?>
                    <tr><td colspan="7" class="px-5 py-8 text-center text-slate-500">No hay información de inventario.</td></tr>
                <?php else: ?>
                    <?php foreach ($categories as $category): ?>
                        <tr class="transition hover:bg-slate-50">
                            <td class="px-5 py-4 font-semibold text-slate-800"><?= e($category['categoria']) ?></td>
                            <td class="px-5 py-4 text-right text-slate-600"><?= number_format((int) $category['total_titulos']) ?></td>
                            <td class="px-5 py-4 text-right text-slate-600"><?= number_format((int) $category['ejemplares_totales']) ?></td>
                            <td class="px-5 py-4 text-right font-semibold text-emerald-700"><?= number_format((int) $category['ejemplares_disponibles']) ?></td>
                            <td class="px-5 py-4 text-right">
                                <?php if ((int) $category['titulos_stock_bajo'] > 0): ?>
                                    <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700"><?= (int) $category['titulos_stock_bajo'] ?></span>
                                <?php else: ?>
                                    <span class="text-slate-400">0</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-5 py-4 text-right text-slate-600"><?= number_format((int) $category['total_veces_prestado']) ?></td>
                            <td class="px-5 py-4 text-right text-slate-600">$<?= number_format((float) $category['multas_generadas'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
