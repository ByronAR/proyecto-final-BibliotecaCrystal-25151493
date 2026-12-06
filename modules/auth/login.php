<?php

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

start_session();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['usuario'] ?? ''));
    $password = $_POST['password'] ?? '';

    if ($username !== '' && is_string($password) && $password !== '') {
        try {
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
                redirect('/index.php');
            }
        } catch (PDOException $exception) {
            error_log('Error de base de datos durante el inicio de sesión: ' . $exception->getMessage());
            $error = 'No fue posible conectarse a la base de datos.';
        } catch (RuntimeException $exception) {
            error_log('Error de configuración durante el inicio de sesión: ' . $exception->getMessage());
            $error = 'El sistema no está disponible en este momento.';
        }
    }

    if ($error === null) {
        $error = 'Usuario o contraseña incorrectos.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión | BiblioTech</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        .login-card { animation: enter 0.45s ease-out both; }
        @keyframes enter {
            from { opacity: 0; transform: translateY(14px) scale(.985); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .library-pattern {
            background-image:
                linear-gradient(rgba(255,255,255,.07) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,.07) 1px, transparent 1px);
            background-size: 32px 32px;
        }
    </style>
</head>
<body class="min-h-screen bg-slate-100 text-slate-800 antialiased selection:bg-indigo-100 selection:text-indigo-700">
    <main class="min-h-screen grid lg:grid-cols-[1.08fr_.92fr]">
        <section class="library-pattern relative hidden overflow-hidden bg-[#111827] lg:flex lg:flex-col lg:justify-between p-12 xl:p-16">
            <div class="absolute -left-24 -top-24 h-72 w-72 rounded-full bg-indigo-500/20 blur-3xl"></div>
            <div class="absolute bottom-0 right-0 h-96 w-96 rounded-full bg-sky-400/10 blur-3xl"></div>

            <a href="<?= e(app_url('/index.php')) ?>" class="relative z-10 flex items-center gap-3 text-white">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/15">
                    <i data-lucide="library" class="h-6 w-6"></i>
                </span>
                <span class="text-xl font-bold tracking-tight">BiblioTech</span>
            </a>

            <div class="relative z-10 max-w-xl">
                <p class="mb-5 text-sm font-semibold uppercase tracking-[0.25em] text-indigo-300">Sistema bibliotecario</p>
                <h2 class="text-4xl font-bold leading-tight text-white xl:text-5xl">
                    Gestiona tu biblioteca con claridad y control.
                </h2>
                <p class="mt-5 max-w-lg text-base leading-7 text-slate-300">
                    Consulta el catálogo, administra préstamos y genera reportes desde una sola plataforma.
                </p>
                <div class="mt-8 grid max-w-lg grid-cols-3 gap-3">
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-4 backdrop-blur-sm">
                        <i data-lucide="book-open" class="mb-3 h-5 w-5 text-indigo-300"></i>
                        <p class="text-sm font-semibold text-white">Catálogo</p>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-4 backdrop-blur-sm">
                        <i data-lucide="calendar-check" class="mb-3 h-5 w-5 text-indigo-300"></i>
                        <p class="text-sm font-semibold text-white">Préstamos</p>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-4 backdrop-blur-sm">
                        <i data-lucide="chart-column" class="mb-3 h-5 w-5 text-indigo-300"></i>
                        <p class="text-sm font-semibold text-white">Reportes</p>
                    </div>
                </div>
            </div>

            <p class="relative z-10 text-sm text-slate-400">Biblioteca Crystal · Proyecto Integral PHP y MySQL</p>
        </section>

        <section class="flex min-h-screen items-center justify-center bg-slate-50 px-5 py-10 sm:px-8">
            <div class="login-card w-full max-w-[430px]">
                <div class="mb-8 flex items-center justify-between lg:hidden">
                    <a href="<?= e(app_url('/index.php')) ?>" class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-lg shadow-indigo-200">
                            <i data-lucide="library" class="h-5 w-5"></i>
                        </span>
                        <span class="text-lg font-bold text-slate-900">BiblioTech</span>
                    </a>
                </div>

                <div class="mb-8">
                    <p class="mb-2 text-sm font-semibold text-indigo-600">Bienvenido</p>
                    <h1 class="text-3xl font-bold tracking-tight text-slate-950">Iniciar sesión</h1>
                    <p class="mt-2 text-sm text-slate-500">Ingresa tus datos para acceder al sistema.</p>
                </div>

                <form method="POST" action="" class="space-y-5" autocomplete="on">
                    <?php if ($error !== null): ?>
                        <div role="alert" class="flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                            <i data-lucide="circle-alert" class="mt-0.5 h-4 w-4 shrink-0"></i>
                            <span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    <?php endif; ?>

                    <div>
                        <label for="login-user" class="mb-2 block text-sm font-semibold text-slate-700">Usuario</label>
                        <div class="relative">
                            <i data-lucide="user" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                            <input
                                type="text"
                                id="login-user"
                                name="usuario"
                                value="<?= htmlspecialchars($_POST['usuario'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                required
                                autocomplete="username"
                                placeholder="Ingresa tu usuario"
                                class="h-12 w-full rounded-xl border border-slate-300 bg-white pl-11 pr-4 text-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
                            >
                        </div>
                    </div>

                    <div>
                        <label for="login-pass" class="mb-2 block text-sm font-semibold text-slate-700">Contraseña</label>
                        <div class="relative">
                            <i data-lucide="lock-keyhole" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                            <input
                                type="password"
                                id="login-pass"
                                name="password"
                                required
                                autocomplete="current-password"
                                placeholder="Ingresa tu contraseña"
                                class="h-12 w-full rounded-xl border border-slate-300 bg-white pl-11 pr-12 text-sm outline-none transition placeholder:text-slate-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"
                            >
                            <button type="button" id="toggle-password" aria-label="Mostrar contraseña"
                                class="absolute right-3 top-1/2 flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600">
                                <i data-lucide="eye" class="h-4 w-4"></i>
                            </button>
                        </div>
                    </div>
<!--
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <p class="mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-500">Acceso rápido · demostración</p>
                        <div class="grid grid-cols-3 gap-2">
                            <button type="button" onclick="quickFill('admin_biblio')"
                                class="rounded-lg border border-indigo-200 bg-white px-2 py-2 text-xs font-semibold text-indigo-700 transition hover:border-indigo-300 hover:bg-indigo-50">
                                Administrador
                            </button>
                            <button type="button" onclick="quickFill('operador_turno1')"
                                class="rounded-lg border border-emerald-200 bg-white px-2 py-2 text-xs font-semibold text-emerald-700 transition hover:border-emerald-300 hover:bg-emerald-50">
                                Operador
                            </button>
                            <button type="button" onclick="quickFill('auditor_interno')"
                                class="rounded-lg border border-amber-200 bg-white px-2 py-2 text-xs font-semibold text-amber-700 transition hover:border-amber-300 hover:bg-amber-50">
                                Auditor
                            </button>
                        </div>
                    </div>
-->
                    <button type="submit"
                        class="flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 text-sm font-bold text-white shadow-lg shadow-indigo-200 transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-200 active:translate-y-px">
                        <i data-lucide="log-in" class="h-4 w-4"></i>
                        Iniciar sesión
                    </button>
                </form>

                <p class="mt-8 text-center text-xs text-slate-400">Acceso autorizado únicamente para personal de la biblioteca.</p>
            </div>
        </section>
    </main>

    <script>
        lucide.createIcons();

        function quickFill(user) {
            document.getElementById('login-user').value = user;
            document.getElementById('login-pass').value = 'Biblio2026*';
        }

        const passwordInput = document.getElementById('login-pass');
        const togglePassword = document.getElementById('toggle-password');

        togglePassword.addEventListener('click', function () {
            const isPassword = passwordInput.type === 'password';
            passwordInput.type = isPassword ? 'text' : 'password';
            togglePassword.innerHTML = isPassword
                ? '<i data-lucide="eye-off" class="h-4 w-4"></i>'
                : '<i data-lucide="eye" class="h-4 w-4"></i>';
            togglePassword.setAttribute('aria-label', isPassword ? 'Ocultar contraseña' : 'Mostrar contraseña');
            lucide.createIcons();
        });
    </script>
</body>
</html>
