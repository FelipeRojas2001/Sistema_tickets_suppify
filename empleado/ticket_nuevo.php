<?php
/** Crear ticket (RF007): se asocia al empleado autenticado con estado "pendiente". */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/tickets.php';

$usuario = requerir_rol(ROL_EMPLEADO);

$errores = [];
$valores = ['titulo' => '', 'descripcion' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valido($_POST['csrf'] ?? null)) {
        $errores['general'] = 'La solicitud no es válida. Recargue la página e intente de nuevo.';
    } else {
        [$errores, $datos] = validar_ticket($_POST);
        $valores = $datos;
        if (!$errores) {
            try {
                $id = crear_ticket((int) $usuario['id_usuario'], $datos['titulo'], $datos['descripcion']);
                flash('success', "Su solicitud fue registrada como ticket #{$id} con estado pendiente.");
                redirigir('empleado/ticket_ver.php?id=' . $id); // evita reenvío del formulario
            } catch (PDOException $ex) {
                error_log('[Suppify] ' . $ex->getMessage());
                $errores['general'] = 'No fue posible registrar el ticket. Intente nuevamente.';
            }
        }
    }
}

$pageTitle  = 'Crear ticket';
$menuActivo = 'empleado/ticket_nuevo.php';
require __DIR__ . '/../includes/header.php';
?>
<h1>Crear ticket</h1>
<p class="lead">Describa el problema técnico que necesita atender.</p>

<section class="card card--form">
    <?php if (isset($errores['general'])): ?>
        <div class="alert alert--danger" role="alert"><?= e($errores['general']) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('empleado/ticket_nuevo.php')) ?>" novalidate>
        <?= csrf_campo() ?>

        <div class="field <?= isset($errores['titulo']) ? 'has-error' : '' ?>">
            <label for="titulo">Título</label>
            <input type="text" id="titulo" name="titulo" value="<?= e($valores['titulo']) ?>" maxlength="150" required
                   placeholder="Ej: La impresora de contabilidad no imprime">
            <?php if (isset($errores['titulo'])): ?><small class="error"><?= e($errores['titulo']) ?></small><?php endif; ?>
        </div>

        <div class="field <?= isset($errores['descripcion']) ? 'has-error' : '' ?>">
            <label for="descripcion">Descripción del problema</label>
            <textarea id="descripcion" name="descripcion" rows="7" maxlength="2000" required
                      placeholder="Indique qué sucede, desde cuándo y cualquier mensaje de error."><?= e($valores['descripcion']) ?></textarea>
            <small class="hint"><span id="contador">0</span>/2000 caracteres</small>
            <?php if (isset($errores['descripcion'])): ?><small class="error"><?= e($errores['descripcion']) ?></small><?php endif; ?>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn--primary">Enviar solicitud</button>
            <a class="btn btn--outline" href="<?= e(url('empleado/tickets.php')) ?>">Cancelar</a>
        </div>
    </form>
</section>
<script>
    (function () {
        var ta = document.getElementById('descripcion'), c = document.getElementById('contador');
        function act() { c.textContent = ta.value.length; }
        ta.addEventListener('input', act); act();
    })();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
