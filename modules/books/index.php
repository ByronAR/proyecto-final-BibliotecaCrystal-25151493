<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_login();

$pdo = pdoActual();
$role = $_SESSION['rol_nombre'] ?? '';
$canManageBooks = $role === 'administrador';
$error = null;
$success = flash('success');
$formValues = [
    'id_libro' => '',
    'isbn' => '',
    'titulo' => '',
    'editorial' => '',
    'anio_publicacion' => '',
    'id_categoria' => '',
    'autores' => '',
    'stock_total' => '1',
];
$isEditing = false;

$categories = $pdo->query(
    'SELECT id_categoria, nombre FROM categorias WHERE activo = 1 ORDER BY nombre'
)->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canManageBooks) {
        http_response_code(403);
        $error = 'Tu rol no tiene permiso para modificar el catálogo.';
    } elseif (!csrf_is_valid($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        $error = 'La sesión del formulario expiró. Recarga la página e inténtalo de nuevo.';
    } else {
        $action = request_string($_POST, 'action');
        if ($action === 'save_book') {
            $formValues = [
                'id_libro' => request_string($_POST, 'id_libro'),
                'isbn' => request_string($_POST, 'isbn'),
                'titulo' => request_string($_POST, 'titulo'),
                'editorial' => request_string($_POST, 'editorial'),
                'anio_publicacion' => request_string($_POST, 'anio_publicacion'),
                'id_categoria' => request_string($_POST, 'id_categoria'),
                'autores' => request_string($_POST, 'autores'),
                'stock_total' => request_string($_POST, 'stock_total') ?: '1',
            ];
        }

        if ($action === 'delete_book') {
            $bookId = filter_var($_POST['id_libro'] ?? null, FILTER_VALIDATE_INT);
            if (!$bookId) {
                $error = 'El libro seleccionado no es válido.';
            } else {
                try {
                    $statement = $pdo->prepare(
                        'UPDATE libros SET activo = 0 WHERE id_libro = :id AND activo = 1'
                    );
                    $statement->execute(['id' => $bookId]);
                    if ($statement->rowCount() === 0) {
                        $error = 'El libro no existe o ya fue dado de baja.';
                    } else {
                        flash('success', 'El libro se dio de baja correctamente.');
                        redirect('/modules/books/index.php');
                    }
                } catch (PDOException $exception) {
                    error_log('Error al dar de baja un libro: ' . $exception->getMessage());
                    $error = 'No fue posible dar de baja el libro.';
                }
            }
        } elseif ($action === 'save_book') {
            $bookId = $formValues['id_libro'] !== ''
                ? filter_var($formValues['id_libro'], FILTER_VALIDATE_INT)
                : null;
            $isbn = $formValues['isbn'];
            $title = $formValues['titulo'];
            $publisher = $formValues['editorial'];
            $year = $formValues['anio_publicacion'] === ''
                ? null
                : filter_var($formValues['anio_publicacion'], FILTER_VALIDATE_INT);
            $categoryId = filter_var($formValues['id_categoria'], FILTER_VALIDATE_INT);
            $totalStock = filter_var($formValues['stock_total'], FILTER_VALIDATE_INT);
            $authorNames = array_values(array_unique(array_filter(
                array_map('trim', explode(';', $formValues['autores'])),
                static fn(string $name): bool => $name !== ''
            )));
            $invalidAuthorName = false;
            foreach ($authorNames as $authorName) {
                $parts = preg_split('/\s+/u', $authorName, -1, PREG_SPLIT_NO_EMPTY);
                $surname = count($parts ?: []) > 1 ? (string) array_pop($parts) : '';
                if (utf8_length(implode(' ', $parts ?: [$authorName])) > 100 || utf8_length($surname) > 100) {
                    $invalidAuthorName = true;
                    break;
                }
            }

            if (
                $isbn === '' || utf8_length($isbn) > 20
                || $title === '' || utf8_length($title) > 200
                || utf8_length($publisher) > 100
                || ($formValues['anio_publicacion'] !== '' && (!$year || $year < 1000 || $year > (int) date('Y') + 1))
                || !$categoryId || !in_array($categoryId, array_column($categories, 'id_categoria'), false)
                || !$totalStock || $totalStock < 1
                || $authorNames === []
                || $invalidAuthorName
                || ($formValues['id_libro'] !== '' && !$bookId)
            ) {
                $error = 'Verifica los datos del libro, la categoría, el autor y el inventario.';
                $isEditing = $formValues['id_libro'] !== '';
            } else {
                try {
                    $pdo->beginTransaction();

                    if ($bookId !== null) {
                        $lock = $pdo->prepare(
                            'SELECT stock_total, stock_disponible
                             FROM libros
                             WHERE id_libro = :id AND activo = 1
                             FOR UPDATE'
                        );
                        $lock->execute(['id' => $bookId]);
                        $existingBook = $lock->fetch();
                        if (!$existingBook) {
                            throw new RuntimeException('El libro ya no está disponible para editar.');
                        }

                        $borrowedCopies = (int) $existingBook['stock_total'] - (int) $existingBook['stock_disponible'];
                        if ($totalStock < $borrowedCopies) {
                            throw new RuntimeException('El nuevo total no puede ser menor que los ejemplares prestados.');
                        }

                        $statement = $pdo->prepare(
                            'UPDATE libros
                             SET isbn = :isbn, titulo = :titulo, editorial = :editorial,
                                 anio_publicacion = :anio, stock_total = :stock_total,
                                 stock_disponible = :stock_disponible, id_categoria = :categoria
                             WHERE id_libro = :id'
                        );
                        $statement->execute([
                            'isbn' => $isbn,
                            'titulo' => $title,
                            'editorial' => $publisher !== '' ? $publisher : null,
                            'anio' => $year,
                            'stock_total' => $totalStock,
                            'stock_disponible' => $totalStock - $borrowedCopies,
                            'categoria' => $categoryId,
                            'id' => $bookId,
                        ]);
                        $pdo->prepare('DELETE FROM libro_autor WHERE id_libro = ?')->execute([$bookId]);
                    } else {
                        $statement = $pdo->prepare(
                            'INSERT INTO libros
                                (isbn, titulo, editorial, anio_publicacion, stock_total, stock_disponible, id_categoria, activo)
                             VALUES
                                (:isbn, :titulo, :editorial, :anio, :stock_total, :stock_disponible, :categoria, 1)'
                        );
                        $statement->execute([
                            'isbn' => $isbn,
                            'titulo' => $title,
                            'editorial' => $publisher !== '' ? $publisher : null,
                            'anio' => $year,
                            'stock_total' => $totalStock,
                            'stock_disponible' => $totalStock,
                            'categoria' => $categoryId,
                        ]);
                        $bookId = (int) $pdo->lastInsertId();
                    }

                    $findAuthor = $pdo->prepare(
                        "SELECT id_autor
                         FROM autores
                         WHERE activo = 1
                           AND TRIM(CONCAT_WS(' ', nombre, apellidos)) = :nombre
                         LIMIT 1"
                    );
                    $insertAuthor = $pdo->prepare(
                        "INSERT INTO autores (nombre, apellidos, activo)
                         VALUES (:nombre, :apellidos, 1)"
                    );
                    $linkAuthor = $pdo->prepare(
                        'INSERT INTO libro_autor (id_libro, id_autor) VALUES (:libro, :autor)'
                    );

                    foreach ($authorNames as $authorName) {
                        $findAuthor->execute(['nombre' => $authorName]);
                        $authorId = $findAuthor->fetchColumn();
                        if ($authorId === false) {
                            $authorParts = preg_split('/\s+/u', $authorName, -1, PREG_SPLIT_NO_EMPTY) ?: [$authorName];
                            $authorSurname = count($authorParts) > 1 ? (string) array_pop($authorParts) : '';
                            $insertAuthor->execute([
                                'nombre' => implode(' ', $authorParts),
                                'apellidos' => $authorSurname,
                            ]);
                            $authorId = $pdo->lastInsertId();
                        }
                        $linkAuthor->execute(['libro' => $bookId, 'autor' => $authorId]);
                    }

                    $pdo->commit();
                    flash('success', $formValues['id_libro'] !== ''
                        ? 'Los datos del libro se actualizaron correctamente.'
                        : 'El libro se agregó correctamente al catálogo.');
                    redirect('/modules/books/index.php');
                } catch (PDOException $exception) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    error_log('Error al guardar un libro: ' . $exception->getMessage());
                    $error = (string) ($exception->errorInfo[1] ?? '') === '1062'
                        ? 'Ese ISBN ya está registrado en el catálogo.'
                        : 'No fue posible guardar el libro. Verifica los datos e inténtalo de nuevo.';
                    $isEditing = $formValues['id_libro'] !== '';
                } catch (RuntimeException $exception) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $error = $exception->getMessage();
                    $isEditing = $formValues['id_libro'] !== '';
                }
            }
        } else {
            http_response_code(400);
            $error = 'La acción solicitada no es válida.';
        }
    }
}

$editId = filter_var($_GET['editar'] ?? null, FILTER_VALIDATE_INT);
$editBook = null;
if ($canManageBooks && $editId) {
    $editStatement = $pdo->prepare(
        "SELECT l.id_libro, l.id_categoria, l.isbn, l.titulo, l.editorial, l.anio_publicacion,
                l.stock_total,
                GROUP_CONCAT(DISTINCT TRIM(CONCAT_WS(' ', a.nombre, a.apellidos)) ORDER BY a.nombre SEPARATOR '; ') AS autores
         FROM libros l
         LEFT JOIN libro_autor la ON la.id_libro = l.id_libro
         LEFT JOIN autores a ON a.id_autor = la.id_autor
         WHERE l.id_libro = :id AND l.activo = 1
         GROUP BY l.id_libro"
    );
    $editStatement->execute(['id' => $editId]);
    $editBook = $editStatement->fetch() ?: null;
    if ($editBook) {
        $formValues = [
            'id_libro' => (string) $editBook['id_libro'],
            'isbn' => (string) $editBook['isbn'],
            'titulo' => (string) $editBook['titulo'],
            'editorial' => (string) ($editBook['editorial'] ?? ''),
            'anio_publicacion' => (string) ($editBook['anio_publicacion'] ?? ''),
            'id_categoria' => (string) $editBook['id_categoria'],
            'autores' => (string) ($editBook['autores'] ?? ''),
            'stock_total' => (string) $editBook['stock_total'],
        ];
        $isEditing = true;
    } else {
        $error = 'El libro solicitado no existe o fue dado de baja.';
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $formValues['id_libro'] !== '') {
    $isEditing = true;
}

$statement = $pdo->query(
    "SELECT l.id_libro, l.id_categoria, l.isbn, l.titulo, l.editorial, l.anio_publicacion,
            l.stock_total, l.stock_disponible, c.nombre AS categoria,
            GROUP_CONCAT(DISTINCT TRIM(CONCAT_WS(' ', a.nombre, a.apellidos)) ORDER BY a.nombre SEPARATOR ', ') AS autores
     FROM libros l
     INNER JOIN categorias c ON c.id_categoria = l.id_categoria
     LEFT JOIN libro_autor la ON la.id_libro = l.id_libro
     LEFT JOIN autores a ON a.id_autor = la.id_autor
     WHERE l.activo = 1
     GROUP BY l.id_libro
     ORDER BY l.titulo"
);
$books = $statement->fetchAll();
$totalBooks = count($books);
$totalCopies = array_sum(array_map(static fn(array $book): int => (int) $book['stock_total'], $books));
$availableCopies = array_sum(array_map(static fn(array $book): int => (int) $book['stock_disponible'], $books));
$lowStockCount = count(array_filter(
    $books,
    static fn(array $book): bool => (int) $book['stock_disponible'] <= 2
));

$pageTitle = 'Catálogo de libros';
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="mb-6">
    <p class="mb-2 text-sm font-semibold text-indigo-600">Colección bibliotecaria</p>
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">Catálogo de libros</h1>
            <p class="mt-1 text-sm text-slate-500">Busca títulos, revisa existencias y administra la colección.</p>
        </div>
        <?php if ($canManageBooks): ?>
            <button type="button" id="new-book-button" class="inline-flex h-10 w-fit items-center gap-2 rounded-lg bg-indigo-600 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-200">
                <i data-lucide="plus" class="h-4 w-4"></i>Registrar libro
            </button>
        <?php else: ?>
            <span class="inline-flex w-fit items-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-500 shadow-sm">
                <i data-lucide="user-round" class="h-3.5 w-3.5"></i><?= e(ucfirst($role)) ?> · Solo lectura
            </span>
        <?php endif; ?>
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

<section class="mb-6 grid gap-4 sm:grid-cols-3">
    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <p class="text-sm font-medium text-slate-500">Títulos activos</p>
        <p class="mt-2 text-3xl font-bold text-slate-950"><?= number_format($totalBooks) ?></p>
    </article>
    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <p class="text-sm font-medium text-slate-500">Ejemplares disponibles</p>
        <p class="mt-2 text-3xl font-bold text-emerald-600"><?= number_format($availableCopies) ?></p>
        <p class="mt-1 text-xs text-slate-400">De <?= number_format($totalCopies) ?> en total</p>
    </article>
    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <p class="text-sm font-medium text-slate-500">Títulos con stock bajo</p>
        <p class="mt-2 text-3xl font-bold <?= $lowStockCount > 0 ? 'text-amber-600' : 'text-slate-900' ?>"><?= number_format($lowStockCount) ?></p>
        <p class="mt-1 text-xs text-slate-400">Con 2 ejemplares o menos</p>
    </article>
</section>

<section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="flex flex-col gap-4 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div>
            <h2 class="font-bold text-slate-900">Todos los libros</h2>
            <p class="mt-1 text-xs text-slate-500"><span id="visible-count" aria-live="polite"><?= number_format($totalBooks) ?></span> títulos en el catálogo</p>
        </div>
        <div class="grid gap-2 sm:grid-cols-[minmax(220px,1fr)_200px]">
            <label class="relative block">
                <span class="sr-only">Buscar en el catálogo</span>
                <i data-lucide="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                <input id="book-search" type="search" placeholder="Buscar título, ISBN o autor..."
                    class="h-10 w-full rounded-lg border border-slate-300 bg-white pl-10 pr-3 text-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
            </label>
            <select id="category-filter" class="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-700 outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                <option value="">Todas las categorías</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id_categoria'] ?>"><?= e($category['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full min-w-[900px] text-left text-sm">
            <thead class="border-b border-slate-100 bg-slate-50 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-5 py-3">ISBN</th>
                    <th class="px-5 py-3">Título / editorial</th>
                    <th class="px-5 py-3">Autor(es)</th>
                    <th class="px-5 py-3">Categoría</th>
                    <th class="px-5 py-3 text-right">Disponibilidad</th>
                    <?php if ($canManageBooks): ?><th class="px-5 py-3 text-right">Acciones</th><?php endif; ?>
                </tr>
            </thead>
            <tbody id="book-list" class="divide-y divide-slate-100">
                <?php if ($books === []): ?>
                    <tr><td colspan="<?= $canManageBooks ? 6 : 5 ?>" class="px-5 py-12 text-center text-slate-500">Aún no hay libros registrados en el catálogo.</td></tr>
                <?php else: ?>
                    <?php foreach ($books as $book): ?>
                        <?php
                        $available = (int) $book['stock_disponible'];
                        $searchText = implode(' ', [
                            $book['isbn'],
                            $book['titulo'],
                            $book['editorial'] ?? '',
                            $book['autores'] ?? '',
                            $book['categoria'],
                        ]);
                        $stockClass = $available <= 2 ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700';
                        ?>
                        <tr class="book-row transition hover:bg-slate-50" data-search="<?= e($searchText) ?>" data-category="<?= (int) $book['id_categoria'] ?>">
                            <td class="whitespace-nowrap px-5 py-4 font-mono text-xs text-slate-500"><?= e($book['isbn']) ?></td>
                            <td class="px-5 py-4">
                                <span class="block max-w-xs truncate font-semibold text-slate-900"><?= e($book['titulo']) ?></span>
                                <span class="text-xs text-slate-400"><?= e($book['editorial'] ?? 'Sin editorial') ?><?= $book['anio_publicacion'] ? ' · ' . (int) $book['anio_publicacion'] : '' ?></span>
                            </td>
                            <td class="max-w-[200px] px-5 py-4 text-slate-600"><span class="block truncate"><?= e($book['autores'] ?? 'Sin autor') ?></span></td>
                            <td class="px-5 py-4"><span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700"><?= e($book['categoria']) ?></span></td>
                            <td class="whitespace-nowrap px-5 py-4 text-right">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold <?= $stockClass ?>">
                                    <span class="h-1.5 w-1.5 rounded-full <?= $available <= 2 ? 'bg-amber-500' : 'bg-emerald-500' ?>"></span>
                                    <?= $available ?> / <?= (int) $book['stock_total'] ?>
                                </span>
                            </td>
                            <?php if ($canManageBooks): ?>
                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    <a href="?editar=<?= (int) $book['id_libro'] ?>" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-indigo-600 transition hover:bg-indigo-50">Editar</a>
                                    <form method="post" class="inline" onsubmit="return confirm('¿Dar de baja este libro? No se eliminará el historial de préstamos.');">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="delete_book">
                                        <input type="hidden" name="id_libro" value="<?= (int) $book['id_libro'] ?>">
                                        <button type="submit" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-rose-600 transition hover:bg-rose-50">Dar de baja</button>
                                    </form>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                <tr id="no-book-results" class="hidden">
                    <td colspan="<?= $canManageBooks ? 6 : 5 ?>" class="px-5 py-10 text-center text-sm text-slate-500">No encontramos libros con ese criterio.</td>
                </tr>
            </tbody>
        </table>
    </div>
    <div class="border-t border-slate-100 px-5 py-3 text-xs text-slate-400 sm:px-6">
        La disponibilidad se muestra como ejemplares disponibles / ejemplares totales.
    </div>
</section>

<?php if ($canManageBooks): ?>
    <div id="book-modal" class="<?= $isEditing ? 'flex' : 'hidden' ?> fixed inset-0 z-40 items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm">
        <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
            <div class="sticky top-0 flex items-center justify-between border-b border-slate-100 bg-white px-6 py-4">
                <div>
                    <h2 class="font-bold text-slate-900"><?= $isEditing ? 'Editar libro' : 'Registrar libro' ?></h2>
                    <p class="mt-1 text-xs text-slate-500">Completa los datos de la colección.</p>
                </div>
                <button type="button" id="close-book-modal" class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700" aria-label="Cerrar formulario">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>
            <form method="post" action="<?= e(app_url('/modules/books/index.php')) ?>" class="space-y-4 p-6">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="save_book">
                <input type="hidden" name="id_libro" value="<?= e($formValues['id_libro']) ?>">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="isbn" class="mb-1.5 block text-xs font-semibold text-slate-600">ISBN</label>
                        <input id="isbn" name="isbn" value="<?= e($formValues['isbn']) ?>" maxlength="20" required class="h-10 w-full rounded-lg border border-slate-300 px-3 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                    </div>
                    <div>
                        <label for="anio_publicacion" class="mb-1.5 block text-xs font-semibold text-slate-600">Año de publicación</label>
                        <input id="anio_publicacion" name="anio_publicacion" type="number" min="1000" max="<?= (int) date('Y') + 1 ?>" value="<?= e($formValues['anio_publicacion']) ?>" class="h-10 w-full rounded-lg border border-slate-300 px-3 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                    </div>
                </div>
                <div>
                    <label for="titulo" class="mb-1.5 block text-xs font-semibold text-slate-600">Título</label>
                    <input id="titulo" name="titulo" value="<?= e($formValues['titulo']) ?>" maxlength="200" required class="h-10 w-full rounded-lg border border-slate-300 px-3 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="id_categoria" class="mb-1.5 block text-xs font-semibold text-slate-600">Categoría</label>
                        <select id="id_categoria" name="id_categoria" required class="h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                            <option value="">Selecciona una categoría</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= (int) $category['id_categoria'] ?>" <?= (string) $category['id_categoria'] === $formValues['id_categoria'] ? 'selected' : '' ?>><?= e($category['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="editorial" class="mb-1.5 block text-xs font-semibold text-slate-600">Editorial</label>
                        <input id="editorial" name="editorial" value="<?= e($formValues['editorial']) ?>" maxlength="100" class="h-10 w-full rounded-lg border border-slate-300 px-3 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="autores" class="mb-1.5 block text-xs font-semibold text-slate-600">Autor(es)</label>
                        <input id="autores" name="autores" value="<?= e($formValues['autores']) ?>" required placeholder="Nombre Apellido; Otro Autor" class="h-10 w-full rounded-lg border border-slate-300 px-3 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                        <p class="mt-1 text-xs text-slate-400">Separa varios autores con punto y coma.</p>
                    </div>
                    <div>
                        <label for="stock_total" class="mb-1.5 block text-xs font-semibold text-slate-600">Ejemplares totales</label>
                        <input id="stock_total" name="stock_total" type="number" min="1" value="<?= e($formValues['stock_total']) ?>" required class="h-10 w-full rounded-lg border border-slate-300 px-3 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                        <?php if ($isEditing): ?><p class="mt-1 text-xs text-slate-400">Se conservarán los ejemplares que están prestados.</p><?php endif; ?>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                    <button type="button" id="cancel-book-modal" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100">Cancelar</button>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-700"><?= $isEditing ? 'Guardar cambios' : 'Registrar libro' ?></button>
                </div>
            </form>
        </div>
    </div>
    <script>
        const bookModal = document.getElementById('book-modal');
        const openBookModal = function () {
            bookModal.classList.remove('hidden');
            bookModal.classList.add('flex');
            document.getElementById('isbn').focus();
        };
        const closeBookModal = function () {
            bookModal.classList.add('hidden');
            bookModal.classList.remove('flex');
            if (new URLSearchParams(window.location.search).has('editar')) {
                window.location.href = <?= json_encode(app_url('/modules/books/index.php'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
            }
        };
        document.getElementById('new-book-button').addEventListener('click', openBookModal);
        document.getElementById('close-book-modal').addEventListener('click', closeBookModal);
        document.getElementById('cancel-book-modal').addEventListener('click', closeBookModal);

        const bookSearch = document.getElementById('book-search');
        const categoryFilter = document.getElementById('category-filter');
        const bookRows = Array.from(document.querySelectorAll('.book-row'));
        const noBookResults = document.getElementById('no-book-results');
        const visibleCount = document.getElementById('visible-count');
        const filterBooks = function () {
            const query = bookSearch.value.trim().toLocaleLowerCase();
            const category = categoryFilter.value;
            let visible = 0;
            bookRows.forEach(function (row) {
                const matches = row.dataset.search.toLocaleLowerCase().includes(query)
                    && (category === '' || row.dataset.category === category);
                row.classList.toggle('hidden', !matches);
                if (matches) visible++;
            });
            visibleCount.textContent = visible.toLocaleString();
            noBookResults.classList.toggle('hidden', visible !== 0);
        };
        bookSearch.addEventListener('input', filterBooks);
        categoryFilter.addEventListener('change', filterBooks);
    </script>
<?php else: ?>
    <script>
        const bookSearch = document.getElementById('book-search');
        const categoryFilter = document.getElementById('category-filter');
        const bookRows = Array.from(document.querySelectorAll('.book-row'));
        const noBookResults = document.getElementById('no-book-results');
        const visibleCount = document.getElementById('visible-count');
        const filterBooks = function () {
            const query = bookSearch.value.trim().toLocaleLowerCase();
            const category = categoryFilter.value;
            let visible = 0;
            bookRows.forEach(function (row) {
                const matches = row.dataset.search.toLocaleLowerCase().includes(query)
                    && (category === '' || row.dataset.category === category);
                row.classList.toggle('hidden', !matches);
                if (matches) visible++;
            });
            visibleCount.textContent = visible.toLocaleString();
            noBookResults.classList.toggle('hidden', visible !== 0);
        };
        bookSearch.addEventListener('input', filterBooks);
        categoryFilter.addEventListener('change', filterBooks);
    </script>
<?php endif; ?>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
