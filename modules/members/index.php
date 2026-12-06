<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_login();

$pdo = pdoActual();
$error = null;
$success = flash('success');
$canManageMembers = in_array($_SESSION['rol_nombre'] ?? '', ['administrador', 'operador'], true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canManageMembers) {
        http_response_code(403);
        $error = 'Tu rol no tiene permiso para registrar socios.';
    } elseif (!csrf_is_valid($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        $error = 'La sesión del formulario expiró. Recarga la página e inténtalo de nuevo.';
    } else {
        $name = request_string($_POST, 'nombre');
        $surname = request_string($_POST, 'apellidos');
        $email = request_string($_POST, 'correo');
        $phone = request_string($_POST, 'telefono');

        if ($name === '' || $surname === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Escribe el nombre, los apellidos y un correo electrónico válido.';
        } elseif (utf8_length($name) > 100 || utf8_length($surname) > 100 || utf8_length($email) > 120 || utf8_length($phone) > 20) {
            $error = 'Uno de los campos supera la longitud permitida.';
        } else {
            try {
                $statement = $pdo->prepare(
                    'INSERT INTO socios (nombre, apellidos, correo, telefono, activo)
                     VALUES (:nombre, :apellidos, :correo, :telefono, 1)'
                );
                $statement->execute([
                    'nombre' => $name,
                    'apellidos' => $surname,
                    'correo' => $email,
                    'telefono' => $phone !== '' ? $phone : null,
                ]);
                flash('success', 'El socio se registró correctamente.');
                redirect('/modules/members/index.php');
            } catch (PDOException $exception) {
                error_log('Error al registrar un socio: ' . $exception->getMessage());
                $error = (string) ($exception->errorInfo[1] ?? '') === '1062'
                    ? 'Ya existe un socio registrado con ese correo electrónico.'
                    : 'No fue posible registrar el socio. Revisa los datos e inténtalo de nuevo.';
            }
        }
    }
}

$members = $pdo->query(
    'SELECT id_socio, nombre, apellidos, correo, telefono, fecha_registro
     FROM socios
     WHERE activo = 1
     ORDER BY apellidos, nombre'
)->fetchAll();

$pageTitle = 'Socios';
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="mb-6">
    <p class="mb-2 text-sm font-semibold text-indigo-600">Comunidad lectora</p>
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">Padrón de socios</h1>
            <p class="mt-1 text-sm text-slate-500">Administra las personas habilitadas para solicitar préstamos.</p>
        </div>
        <span class="inline-flex w-fit items-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-500 shadow-sm">
            <i data-lucide="users-round" class="h-3.5 w-3.5"></i><?= number_format(count($members)) ?> socios activos
        </span>
    </div>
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

<?php if ($canManageMembers): ?>
    <section class="mb-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
            <h2 class="font-bold text-slate-900">Registrar socio</h2>
            <p class="mt-1 text-sm text-slate-500">Los socios nuevos quedan activos al guardar el formulario.</p>
        </div>
        <form method="post" class="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1.2fr_1fr_auto] lg:items-end sm:px-6">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="create_member">
            <div>
                <label for="nombre" class="mb-1.5 block text-xs font-semibold text-slate-600">Nombre(s)</label>
                <input id="nombre" name="nombre" value="<?= e((string) ($_POST['nombre'] ?? '')) ?>" required maxlength="100"
                    class="h-10 w-full rounded-lg border border-slate-300 px-3 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
            </div>
            <div>
                <label for="apellidos" class="mb-1.5 block text-xs font-semibold text-slate-600">Apellidos</label>
                <input id="apellidos" name="apellidos" value="<?= e((string) ($_POST['apellidos'] ?? '')) ?>" required maxlength="100"
                    class="h-10 w-full rounded-lg border border-slate-300 px-3 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
            </div>
            <div>
                <label for="correo" class="mb-1.5 block text-xs font-semibold text-slate-600">Correo electrónico</label>
                <input id="correo" name="correo" type="email" value="<?= e((string) ($_POST['correo'] ?? '')) ?>" required maxlength="120"
                    class="h-10 w-full rounded-lg border border-slate-300 px-3 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
            </div>
            <div>
                <label for="telefono" class="mb-1.5 block text-xs font-semibold text-slate-600">Teléfono</label>
                <input id="telefono" name="telefono" value="<?= e((string) ($_POST['telefono'] ?? '')) ?>" maxlength="20"
                    class="h-10 w-full rounded-lg border border-slate-300 px-3 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
            </div>
            <button type="submit" class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-200">
                <i data-lucide="user-plus" class="h-4 w-4"></i>Guardar socio
            </button>
        </form>
    </section>
<?php else: ?>
    <div class="mb-6 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-500">
        Tu rol tiene acceso de solo lectura al padrón de socios.
    </div>
<?php endif; ?>

<section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="flex flex-col gap-4 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div>
            <h2 class="font-bold text-slate-900">Socios activos</h2>
            <p class="mt-1 text-xs text-slate-500"><span id="member-count" aria-live="polite"><?= number_format(count($members)) ?></span> registros</p>
        </div>
        <label class="relative block w-full sm:max-w-xs">
            <span class="sr-only">Buscar socios</span>
            <i data-lucide="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
            <input id="member-search" type="search" placeholder="Buscar por nombre o correo..."
                class="h-10 w-full rounded-lg border border-slate-300 pl-10 pr-3 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
        </label>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[700px] text-left text-sm">
            <thead class="border-b border-slate-100 bg-slate-50 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-5 py-3">Socio</th>
                    <th class="px-5 py-3">Correo electrónico</th>
                    <th class="px-5 py-3">Teléfono</th>
                    <th class="px-5 py-3">Registro</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($members as $member): ?>
                    <?php $searchText = $member['nombre'] . ' ' . $member['apellidos'] . ' ' . $member['correo'] . ' ' . ($member['telefono'] ?? ''); ?>
                    <tr class="member-row transition hover:bg-slate-50" data-search="<?= e($searchText) ?>">
                        <td class="px-5 py-4">
                            <span class="font-semibold text-slate-800"><?= e($member['nombre'] . ' ' . $member['apellidos']) ?></span>
                        </td>
                        <td class="px-5 py-4 text-slate-600"><?= e($member['correo']) ?></td>
                        <td class="px-5 py-4 text-slate-600"><?= e($member['telefono'] ?? '—') ?></td>
                        <td class="whitespace-nowrap px-5 py-4 text-slate-500"><?= e(substr((string) $member['fecha_registro'], 0, 10)) ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr id="no-member-results" class="<?= $members === [] ? '' : 'hidden' ?>">
                    <td colspan="4" class="px-5 py-10 text-center text-sm text-slate-500"><?= $members === [] ? 'Aún no hay socios registrados.' : 'No encontramos socios con ese criterio.' ?></td>
                </tr>
            </tbody>
        </table>
    </div>
</section>
<script>
    const memberSearch = document.getElementById('member-search');
    if (memberSearch) {
        const rows = Array.from(document.querySelectorAll('.member-row'));
        const emptyState = document.getElementById('no-member-results');
        const count = document.getElementById('member-count');

        memberSearch.addEventListener('input', function () {
            const query = this.value.trim().toLocaleLowerCase();
            let visible = 0;
            rows.forEach(function (row) {
                const matches = row.dataset.search.toLocaleLowerCase().includes(query);
                row.classList.toggle('hidden', !matches);
                if (matches) visible++;
            });
            count.textContent = visible.toLocaleString();
            emptyState.classList.toggle('hidden', visible > 0);
            if (rows.length === 0) emptyState.classList.remove('hidden');
        });
    }
</script>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
