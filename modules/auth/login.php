<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

start_session();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'] ?? '';

    if ($email && is_string($password)) {
        $statement = database()->prepare(
            'SELECT u.id, u.password_hash, r.name AS role
             FROM users u
             JOIN roles r ON r.id = u.role_id
             WHERE u.email = :email AND u.is_active = 1'
        );
        $statement->execute(['email' => $email]);
        $user = $statement->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['role'] = $user['role'];
            header('Location: /modules/books/index.php');
            exit;
        }
    }

    $error = 'Correo o contraseña incorrectos.';
}

$pageTitle = 'Iniciar sesión';
require __DIR__ . '/../../includes/header.php';
?>
<section class="card">
    <h1>Iniciar sesión</h1>
    <?php if ($error !== null): ?>
        <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
    <form method="post">
        <p>
            <label for="email">Correo electrónico</label><br>
            <input id="email" name="email" type="email" autocomplete="username" required>
        </p>
        <p>
            <label for="password">Contraseña</label><br>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
        </p>
        <button class="button" type="submit">Entrar</button>
    </form>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
