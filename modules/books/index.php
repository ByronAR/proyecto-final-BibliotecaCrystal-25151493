<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';
require_login();

$books = pdoActual()->query(
    "SELECT l.id_libro, l.titulo, l.isbn, l.stock_disponible,
            c.nombre AS categoria,
            GROUP_CONCAT(CONCAT(a.nombre, ' ', a.apellidos)
                         ORDER BY a.apellidos, a.nombre SEPARATOR ', ') AS autores
     FROM libros l
     INNER JOIN categorias c ON c.id_categoria = l.id_categoria
     LEFT JOIN libro_autor la ON la.id_libro = l.id_libro
     LEFT JOIN autores a ON a.id_autor = la.id_autor
     WHERE l.activo = 1
     GROUP BY l.id_libro, l.titulo, l.isbn, l.stock_disponible, c.nombre
     ORDER BY l.titulo"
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
                <tr>
                    <th>Título</th>
                    <th>Autor(es)</th>
                    <th>ISBN</th>
                    <th>Categoría</th>
                    <th>Disponibles</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($books as $book): ?>
                <tr>
                    <td><?= e($book['titulo']) ?></td>
                    <td><?= e($book['autores'] ?? 'Sin autor') ?></td>
                    <td><?= e($book['isbn']) ?></td>
                    <td><?= e($book['categoria']) ?></td>
                    <td><?= (int) $book['stock_disponible'] ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
