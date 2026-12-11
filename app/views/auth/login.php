<?php
declare(strict_types=1);
use App\Helpers\SecurityHelper;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Iniciar sesión</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="auth-page">
        <div class="auth-card">
            <div class="auth-header">
                <h1>Bienvenido</h1>
                <p>Inicia sesión para acceder a tu panel de control</p>
            </div>

            <?php
            $error = \App\Helpers\ResponseHelper::consumeFlash('error');
            $success = \App\Helpers\ResponseHelper::consumeFlash('success');
            if ($error): ?>
                <div class="alert alert-error"><?= SecurityHelper::escape($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><?= SecurityHelper::escape($success) ?></div>
            <?php endif; ?>

            <form id="loginForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?= SecurityHelper::escape($csrf_token) ?>">

                <div class="field">
                    <label for="email">Correo electrónico</label>
                    <input type="email" id="email" name="email" placeholder="nombre@ejemplo.com"
                           required autocomplete="email">
                    <span class="field-error" id="emailError"></span>
                </div>

                <div class="field password-field">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password" placeholder="••••••••"
                           required autocomplete="current-password">
                    <button type="button" class="toggle-password" aria-label="Mostrar contraseña">👁</button>
                    <span class="field-error" id="passwordError"></span>
                </div>

                <div class="field actions">
                    <button type="submit" class="btn btn-primary">Iniciar sesión</button>
                </div>

                <p class="footer-text">
                    ¿No tienes cuenta? <a href="/register.php">Regístrate aquí</a>
                </p>
            </form>
        </div>
    </div>

    <script src="/assets/js/auth.js"></script>
    <script>
        document.getElementById('loginForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const form = e.target;
            const data = new FormData(form);
            const result = await window.Auth.submitForm('/login.php', data);
            if (result.success) {
                window.Auth.showMessage(result.message || 'Sesión iniciada.', 'success');
                setTimeout(() => { window.location.href = result.redirect || '/dashboard.php'; }, 800);
            } else {
                window.Auth.showErrors(result.errors || [], form);
            }
        });
    </script>
</body>
</html>
