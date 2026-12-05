<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_login();

$fechaInicio = trim((string) ($_GET['fecha_inicio'] ?? ''));
$fechaFin = trim((string) ($_GET['fecha_fin'] ?? ''));
$error = null;
$loans = [];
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

$stockMinimo = 2;
$categoryStatement = pdoActual()->prepare('CALL sp_reporte_estadisticas_categorias(?)');
$categoryStatement->execute([$stockMinimo]);
$categories = $categoryStatement->fetchAll();
$categoryStatement->closeCursor();

$pageTitle = 'Reportes';
require __DIR__ . '/../includes/header.php';
?>
<section class="card">
    <h1>Reportes</h1>
    <h2>Préstamos por periodo</h2>
    <form method="get">
        <p>
            <label for="fecha_inicio">Desde</label>
            <input id="fecha_inicio" name="fecha_inicio" type="date" value="<?= e($fechaInicio) ?>" required>
            <label for="fecha_fin">Hasta</label>
            <input id="fecha_fin" name="fecha_fin" type="date" value="<?= e($fechaFin) ?>" required>
            <button class="button" type="submit">Consultar</button>
        </p>
    </form>

    <?php if ($error !== null): ?>
        <p role="alert"><?= e($error) ?></p>
    <?php elseif ($reportRequested && $loans === []): ?>
        <p>No hay préstamos en ese periodo.</p>
    <?php elseif ($loans !== []): ?>
        <table>
            <thead>
                <tr>
                    <th>Préstamo</th>
                    <th>Socio</th>
                    <th>Libro</th>
                    <th>Prestado</th>
                    <th>Fecha límite</th>
                    <th>Devuelto</th>
                    <th>Multa</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($loans as $loan): ?>
                <tr>
                    <td><?= (int) $loan['id_prestamo'] ?></td>
                    <td><?= e($loan['socio']) ?></td>
                    <td><?= e($loan['libro']) ?></td>
                    <td><?= e($loan['fecha_prestamo']) ?></td>
                    <td><?= e($loan['fecha_limite']) ?></td>
                    <td><?= e($loan['fecha_devuelto']) ?></td>
                    <td><?= number_format((float) $loan['monto_multa'], 2) ?></td>
                    <td><?= e($loan['estado']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<section class="card">
    <h2>Inventario por categoría</h2>
    <p>Stock bajo: <?= $stockMinimo ?> ejemplares disponibles o menos.</p>
    <table>
        <thead>
            <tr>
                <th>Categoría</th>
                <th>Títulos</th>
                <th>Ejemplares</th>
                <th>Disponibles</th>
                <th>Títulos con stock bajo</th>
                <th>Préstamos</th>
                <th>Multas</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($categories as $category): ?>
            <tr>
                <td><?= e($category['categoria']) ?></td>
                <td><?= (int) $category['total_titulos'] ?></td>
                <td><?= (int) $category['ejemplares_totales'] ?></td>
                <td><?= (int) $category['ejemplares_disponibles'] ?></td>
                <td><?= (int) $category['titulos_stock_bajo'] ?></td>
                <td><?= (int) $category['total_veces_prestado'] ?></td>
                <td><?= number_format((float) $category['multas_generadas'], 2) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
