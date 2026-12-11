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
    <title>Panel de control</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="dashboard">
        <div class="dashboard-body">
            <aside class="dashboard-sidebar">
                <nav>
                    <a href="/dashboard.php" class="active">Panel</a>
                    <a href="/logout.php" class="logout-link">Cerrar sesión</a>
                </nav>
            </aside>

            <main class="dashboard-main">
                <section class="welcome-card">
                    <div class="welcome-badge">Escrito de bienvenida del usuario logueado</div>
                    <h1>Bienvenido <?= SecurityHelper::escape($user['first_name'] ?? 'Usuario') ?> <?= SecurityHelper::escape($user['last_name'] ?? '') ?> a tu dashboard</h1>
                    <p>Esta es una vista protegida. Aquí podés agregar contenido del sistema.</p>
                    <button type="button" class="btn btn-primary btn-logout" id="btnLogout">Cerrar sesión</button>
                </section>
            </main>
        </div>
    </div>

    <script src="/assets/js/auth.js"></script>
    <script>
        document.getElementById('btnLogout').addEventListener('click', async () => {
            const result = await window.Auth.fetchJson('/logout.php', { method: 'POST' });
            if (result && result.success) {
                window.location.href = '/login.php';
            }
        });
    </script>
</body>
</html>
