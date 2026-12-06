<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_login();

$pdo = pdoActual();
$error = null;
$success = flash('success');
$role = $_SESSION['rol_nombre'] ?? '';
$canManageLoans = in_array($role, ['administrador', 'operador'], true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canManageLoans) {
        http_response_code(403);
        $error = 'Tu rol no tiene permiso para registrar préstamos o devoluciones.';
    } elseif (!csrf_is_valid($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        $error = 'La sesión del formulario expiró. Recarga la página e inténtalo de nuevo.';
    } else {
        $action = request_string($_POST, 'action');

        if ($action === 'create_loan') {
            $memberId = filter_var($_POST['id_socio'] ?? null, FILTER_VALIDATE_INT);
            $bookId = filter_var($_POST['id_libro'] ?? null, FILTER_VALIDATE_INT);
            $quantity = filter_var($_POST['cantidad'] ?? null, FILTER_VALIDATE_INT);
            $days = filter_var($_POST['dias'] ?? null, FILTER_VALIDATE_INT);

            if (!$memberId || !$bookId || !$quantity || $quantity < 1 || $quantity > 3 || !$days || $days < 1 || $days > 30) {
                $error = 'Selecciona un socio y un libro, y verifica la cantidad y el plazo.';
            } else {
                try {
                    $pdo->beginTransaction();
                    $statement = $pdo->prepare(
                        'CALL sp_registrar_prestamo(?, ?, ?, ?, ?, @id_prestamo_generado)'
                    );
                    $statement->execute([
                        $memberId,
                        (int) $_SESSION['usuario_id'],
                        $bookId,
                        $quantity,
                        $days,
                    ]);
                    $statement->closeCursor();
                    $loanId = (int) $pdo->query('SELECT @id_prestamo_generado')->fetchColumn();
                    $pdo->commit();
                    flash('success', "El préstamo #{$loanId} se registró correctamente.");
                    redirect('/modules/loans/index.php');
                } catch (PDOException $exception) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    error_log('Error al registrar un préstamo: ' . $exception->getMessage());
                    $detail = strtolower((string) ($exception->errorInfo[2] ?? ''));
                    if (str_contains($detail, 'multa pendiente')) {
                        $error = 'El socio tiene un préstamo con multa pendiente y no puede recibir otro préstamo.';
                    } elseif (str_contains($detail, 'stock disponible insuficiente')) {
                        $error = 'No hay suficientes ejemplares disponibles para esa cantidad.';
                    } elseif (str_contains($detail, 'socio no existe')) {
                        $error = 'El socio seleccionado no está activo.';
                    } else {
                        $error = 'No fue posible registrar el préstamo. Revisa los datos e inténtalo de nuevo.';
                    }
                }
            }
        } elseif ($action === 'return_book') {
            $detailId = filter_var($_POST['id_detalle'] ?? null, FILTER_VALIDATE_INT);

            if (!$detailId) {
                $error = 'No se encontró el detalle del préstamo que se desea devolver.';
            } else {
                try {
                    $pdo->beginTransaction();
                    $statement = $pdo->prepare(
                        'CALL sp_registrar_devolucion(?, 15.00, @multa_calculada)'
                    );
                    $statement->execute([$detailId]);
                    $statement->closeCursor();
                    $fine = (float) $pdo->query('SELECT @multa_calculada')->fetchColumn();
                    $pdo->commit();
                    $message = $fine > 0
                        ? 'Devolución registrada. La multa calculada es $' . number_format($fine, 2) . '.'
                        : 'Devolución registrada correctamente.';
                    flash('success', $message);
                    redirect('/modules/loans/index.php');
                } catch (PDOException $exception) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    error_log('Error al registrar una devolución: ' . $exception->getMessage());
                    $detail = strtolower((string) ($exception->errorInfo[2] ?? ''));
                    $error = str_contains($detail, 'ya fue devuelto')
                        ? 'Este ejemplar ya se había devuelto.'
                        : 'No fue posible registrar la devolución. Actualiza la página e inténtalo de nuevo.';
                }
            }
        } else {
            http_response_code(400);
            $error = 'La acción solicitada no es válida.';
        }
    }
}

$members = $pdo->query(
    'SELECT id_socio, nombre, apellidos
     FROM socios
     WHERE activo = 1
     ORDER BY apellidos, nombre'
)->fetchAll();
$availableBooks = $pdo->query(
    'SELECT id_libro, titulo, stock_disponible
     FROM libros
     WHERE activo = 1 AND stock_disponible > 0
     ORDER BY titulo'
)->fetchAll();
$loans = $pdo->query(
    "SELECT dp.id_detalle, p.id_prestamo, p.fecha_prestamo, p.fecha_limite, p.estado,
            CONCAT(s.nombre, ' ', s.apellidos) AS socio,
            l.titulo AS libro, dp.cantidad, dp.fecha_devuelto,
            dp.dias_retraso, dp.monto_multa,
            GREATEST(DATEDIFF(CURDATE(), p.fecha_limite), 0) AS dias_vencido
     FROM prestamos p
     INNER JOIN socios s ON s.id_socio = p.id_socio
     INNER JOIN detalle_prestamo dp ON dp.id_prestamo = p.id_prestamo
     INNER JOIN libros l ON l.id_libro = dp.id_libro
     ORDER BY p.fecha_prestamo DESC, dp.id_detalle DESC
     LIMIT 100"
)->fetchAll();
$activeCount = count(array_filter(
    $loans,
    static fn(array $loan): bool => $loan['fecha_devuelto'] === null
));
$overdueCount = count(array_filter(
    $loans,
    static fn(array $loan): bool => $loan['fecha_devuelto'] === null && (int) $loan['dias_vencido'] > 0
));

$pageTitle = 'Préstamos y devoluciones';
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="mb-6">
    <p class="mb-2 text-sm font-semibold text-indigo-600">Operación bibliotecaria</p>
    <h1 class="text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">Préstamos y devoluciones</h1>
    <p class="mt-1 text-sm text-slate-500">Registra préstamos y mantén actualizado el inventario.</p>
</div>

<?php if ($success !== null): ?>
    <div role="status" class="mb-5 flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
        <i data-lucide="circle-check" class="h-4 w-4 shrink-0"></i><?= e($success) ?>
    </div>
<?php endif; ?>
<?php if ($error !== null): ?>
    <div role="alert" class="mb-5 flex items-center gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
        <i data-lucide="circle-alert" class="h-4 w-4 shrink-0"></i><?= e($error) ?>
    </div>
<?php endif; ?>

<section class="mb-6 grid gap-4 sm:grid-cols-2">
    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <p class="text-sm font-medium text-slate-500">Ejemplares pendientes</p>
        <p class="mt-2 text-3xl font-bold text-sky-600"><?= number_format($activeCount) ?></p>
    </article>
    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <p class="text-sm font-medium text-slate-500">Vencidos</p>
        <p class="mt-2 text-3xl font-bold <?= $overdueCount > 0 ? 'text-rose-600' : 'text-emerald-600' ?>"><?= number_format($overdueCount) ?></p>
    </article>
</section>

<section class="mb-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
        <h2 class="font-bold text-slate-900">Registrar préstamo</h2>
        <p class="mt-1 text-sm text-slate-500">La base de datos valida las multas pendientes y descuenta el inventario.</p>
    </div>
    <?php if (!$canManageLoans): ?>
        <p class="px-5 py-5 text-sm text-slate-500 sm:px-6">Tu rol tiene acceso de solo lectura a los préstamos.</p>
    <?php elseif ($members === [] || $availableBooks === []): ?>
        <p class="px-5 py-5 text-sm text-slate-500 sm:px-6">Se requiere al menos un socio activo y un libro disponible para registrar un préstamo.</p>
    <?php else: ?>
        <form method="post" class="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-[1.2fr_1.5fr_.55fr_.65fr_auto] lg:items-end sm:px-6">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="create_loan">
            <div>
                <label for="id_socio" class="mb-1.5 block text-xs font-semibold text-slate-600">Socio</label>
                <select id="id_socio" name="id_socio" required class="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                    <?php foreach ($members as $member): ?>
                        <option value="<?= (int) $member['id_socio'] ?>"><?= e($member['nombre'] . ' ' . $member['apellidos']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="id_libro" class="mb-1.5 block text-xs font-semibold text-slate-600">Libro disponible</label>
                <select id="id_libro" name="id_libro" required class="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                    <?php foreach ($availableBooks as $book): ?>
                        <option value="<?= (int) $book['id_libro'] ?>"><?= e($book['titulo']) ?> (<?= (int) $book['stock_disponible'] ?> disponibles)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="cantidad" class="mb-1.5 block text-xs font-semibold text-slate-600">Cantidad</label>
                <input id="cantidad" name="cantidad" type="number" min="1" max="3" value="1" required class="h-10 w-full rounded-lg border border-slate-300 px-3 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
            </div>
            <div>
                <label for="dias" class="mb-1.5 block text-xs font-semibold text-slate-600">Plazo (días)</label>
                <input id="dias" name="dias" type="number" min="1" max="30" value="7" required class="h-10 w-full rounded-lg border border-slate-300 px-3 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
            </div>
            <button type="submit" class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-200">
                <i data-lucide="plus" class="h-4 w-4"></i>Registrar
            </button>
        </form>
    <?php endif; ?>
</section>

<section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="flex flex-col gap-1 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div>
            <h2 class="font-bold text-slate-900">Historial de movimientos</h2>
            <p class="mt-1 text-sm text-slate-500">Tarifa de retraso: $15.00 MXN por día.</p>
        </div>
        <span class="text-xs text-slate-400">Últimos <?= count($loans) ?> ejemplares</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[850px] text-left text-sm">
            <thead class="border-b border-slate-100 bg-slate-50 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-5 py-3">Préstamo</th>
                    <th class="px-5 py-3">Socio</th>
                    <th class="px-5 py-3">Libro</th>
                    <th class="px-5 py-3">Fecha límite</th>
                    <th class="px-5 py-3">Estado / multa</th>
                    <th class="px-5 py-3 text-right">Acción</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if ($loans === []): ?>
                    <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">Aún no hay préstamos registrados.</td></tr>
                <?php else: ?>
                    <?php foreach ($loans as $loan): ?>
                        <?php
                        $returned = $loan['fecha_devuelto'] !== null;
                        $statusClass = $loan['estado'] === 'Devuelto'
                            ? 'bg-emerald-50 text-emerald-700'
                            : ($loan['estado'] === 'Con Multa' ? 'bg-rose-50 text-rose-700' : 'bg-sky-50 text-sky-700');
                        ?>
                        <tr class="transition hover:bg-slate-50">
                            <td class="px-5 py-4 font-mono text-xs font-semibold text-slate-500">#<?= (int) $loan['id_prestamo'] ?></td>
                            <td class="px-5 py-4 font-medium text-slate-800"><?= e($loan['socio']) ?></td>
                            <td class="px-5 py-4">
                                <span class="block max-w-xs truncate font-medium text-slate-800"><?= e($loan['libro']) ?></span>
                                <span class="text-xs text-slate-400"><?= (int) $loan['cantidad'] ?> ejemplar(es)</span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4">
                                <span class="text-slate-700"><?= e($loan['fecha_limite']) ?></span>
                                <?php if (!$returned && (int) $loan['dias_vencido'] > 0): ?>
                                    <span class="mt-1 block text-xs font-semibold text-rose-600"><?= (int) $loan['dias_vencido'] ?> día(s) de retraso</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold <?= $statusClass ?>"><?= e($loan['estado']) ?></span>
                                <?php if ((float) $loan['monto_multa'] > 0): ?>
                                    <span class="mt-1 block text-xs font-semibold text-rose-600">$<?= number_format((float) $loan['monto_multa'], 2) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="px-5 py-4 text-right">
                                <?php if (!$returned && $canManageLoans): ?>
                                    <form method="post" onsubmit="return confirm('¿Confirmar la devolución de este ejemplar?');">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="return_book">
                                        <input type="hidden" name="id_detalle" value="<?= (int) $loan['id_detalle'] ?>">
                                        <button type="submit" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-emerald-700">Registrar devolución</button>
                                    </form>
                                <?php elseif ($returned): ?>
                                    <span class="text-xs text-slate-400">Devuelto <?= e($loan['fecha_devuelto']) ?></span>
                                <?php else: ?>
                                    <span class="text-xs text-slate-400">Solo lectura</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
