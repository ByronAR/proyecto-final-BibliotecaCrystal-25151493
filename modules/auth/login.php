<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

start_session();
if (estaLogueado()) {
    redirect('/modules/books/index.php');
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['usuario'] ?? ''));
    $password = $_POST['password'] ?? '';

    if ($username !== '' && is_string($password)) {
        $statement = getPDO('login')->prepare(
            'SELECT id_usuario, usuario, contrasena, rol
             FROM usuarios
             WHERE usuario = :usuario AND activo = 1'
        );
        $statement->execute(['usuario' => $username]);
        $user = $statement->fetch();

        if ($user && password_verify($password, $user['contrasena'])) {
            session_regenerate_id(true);
            $_SESSION['usuario_id'] = (int) $user['id_usuario'];
            $_SESSION['usuario'] = $user['usuario'];
            $_SESSION['rol_nombre'] = $user['rol'];
            redirect('/modules/books/index.php');
        }
    }

    $error = 'Usuario o contraseña incorrectos.';
}

$pageTitle = 'Iniciar sesión';
require __DIR__ . '/../../includes/header.php';
?>
<section class="card">
    <h1>Iniciar sesión</h1>
    <?php if ($error !== null): ?>
        <p role="alert"><?= e($error) ?></p>
    <?php endif; ?>
    <form method="post">
        <p>
            <label for="usuario">Usuario</label><br>
            <input id="usuario" name="usuario" type="text" autocomplete="username" required>
        </p>
        <p>
            <label for="password">Contraseña</label><br>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
        </p>
        <button class="button" type="submit">Entrar</button>
    </form>
</section>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
