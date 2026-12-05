<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';

require_login();
$books = database()->query(
    'SELECT b.id, b.title, b.isbn, b.available_copies, c.name AS category
     FROM books b
     LEFT JOIN categories c ON c.id = b.category_id
     ORDER BY b.title'
)->fetchAll();

$pageTitle = 'Catálogo de libros';
require __DIR__ . '/../../includes/header.php';
?>
<section class="card">
    <h1>Catálogo de libros</h1>
    <?php if ($books === []): ?>
        <p>Aún no hay libros registrados.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr><th>Título</th><th>ISBN</th><th>Categoría</th><th>Disponibles</th></tr>
            </thead>
            <tbody>
            <?php foreach ($books as $book): ?>
                <tr>
                    <td><?= htmlspecialchars($book['title'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($book['isbn'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($book['category'] ?? 'Sin categoría', ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= (int) $book['available_copies'] ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
