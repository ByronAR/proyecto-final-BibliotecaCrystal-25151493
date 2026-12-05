<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_login();

$pageTitle = 'Reportes';
require __DIR__ . '/../includes/header.php';
?>
<section class="card">
    <h1>Reportes</h1>
    <p>Los reportes de préstamos se pueden consultar mediante los procedimientos de <code>sql/05_procedures.sql</code>.</p>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
