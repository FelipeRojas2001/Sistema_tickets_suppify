<?php
declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Suppify — Gestión de soporte y tickets</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="topbar">
        <div class="topbar__brand">
            <a href="index.php" class="brand" style="text-decoration: none;">Suppi<span>fy</span></a>
        </div>
        <div class="topbar__user">
            <a href="login.php" class="btn btn--primary btn--sm">Iniciar sesión</a>
        </div>
    </header>

    <main class="content" style="margin: 0 auto;">
        <section class="card hero">
            <p class="lead">Plataforma de soporte y seguimiento</p>
            <h1>Centraliza y resuelve solicitudes sin perder el hilo</h1>
            <p class="muted">
                Suppify organiza cada requerimiento desde que entra hasta que se cierra, con estados claros,
                historial de seguimiento y acceso según el rol de cada persona en el equipo.
            </p>
            <div class="quick">
                <a href="login.php" class="btn btn--primary">Entrar al sistema</a>
            </div>
        </section>

        <section id="como-funciona" style="margin-top: 2rem;">
            <h2>Estados y visibilidad en tiempo real</h2>
            <div class="stats">
                <article class="stat stat--pendiente">
                    <span class="stat__value">Pendiente</span>
                    <span class="stat__label">Recién registrados</span>
                    <small>Listos para revisión y asignación</small>
                </article>
                <article class="stat stat--proceso">
                    <span class="stat__value">En proceso</span>
                    <span class="stat__label">En atención activa</span>
                    <small>Seguimiento continuo y actualizaciones</small>
                </article>
                <article class="stat stat--resuelto">
                    <span class="stat__value">Resuelto</span>
                    <span class="stat__label">Atendidos y cerrados</span>
                    <small>Historial trazable para consulta</small>
                </article>
            </div>
        </section>

        <section class="card">
            <h2>Qué puedes hacer en Suppify</h2>
            <div class="detail">
                <div>
                    <dt>Registro ordenado</dt>
                    <dd>Cada caso queda documentado con contexto y estado actual.</dd>
                </div>
                <div>
                    <dt>Roles y permisos</dt>
                    <dd>Cada perfil accede a la vista y acciones que le corresponden.</dd>
                </div>
                <div>
                    <dt>Historial claro</dt>
                    <dd>Revisa avances y cambios sin depender de mensajes sueltos.</dd>
                </div>
            </div>
        </section>
    </main>
</body>
</html>