<?php
/**
 * Detalle del ticket para el técnico. Puede ver cualquier ticket (RF010),
 * pero solo el técnico responsable ve el formulario de atención (RF012, RF013, RF015).
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/tickets.php';

$usuario = requerir_rol(ROL_TECNICO);

$ticket = obtener_ticket((int) ($_GET['id'] ?? 0));
if ($ticket === null) {
    flash('danger', 'El ticket solicitado no existe.');
    redirigir('tecnico/tickets.php');
}
$seguimientos = seguimientos_de_ticket((int) $ticket['id_ticket']);

$esResponsable = (int) $ticket['id_tecnico'] === (int) $usuario['id_usuario'];
$disponible    = $ticket['estado'] === 'pendiente' && $ticket['id_tecnico'] === null;
$resuelto      = $ticket['estado'] === 'resuelto';

$errores = $_SESSION['seg_errores'] ?? [];
$valores = $_SESSION['seg_datos'] ?? ['comentario' => '', 'estado' => 'en_proceso'];
unset($_SESSION['seg_errores'], $_SESSION['seg_datos']);

$pageTitle  = 'Ticket #' . $ticket['id_ticket'];
$menuActivo = $esResponsable ? 'tecnico/mis_tickets.php' : 'tecnico/tickets.php';
$volverUrl  = $esResponsable ? 'tecnico/mis_tickets.php' : 'tecnico/tickets.php';
$mostrarEmpleado = true;
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/ticket_detalle.php';
?>
<?php if ($disponible): ?>
<section class="card">
    <h2>Ticket disponible</h2>
    <p>Este ticket está pendiente y no tiene técnico. Si lo asume, quedará bajo su responsabilidad y pasará a "En proceso".</p>
    <form method="post" action="<?= e(url('tecnico/ticket_asumir.php')) ?>"
          onsubmit="return confirm('¿Desea asumir la atención de este ticket?');">
        <?= csrf_campo() ?>
        <input type="hidden" name="id" value="<?= (int) $ticket['id_ticket'] ?>">
        <button type="submit" class="btn btn--primary">Asumir ticket</button>
    </form>
</section>
<?php elseif ($esResponsable && !$resuelto): ?>
<section class="card card--form">
    <h2>Registrar seguimiento</h2>
    <form method="post" action="<?= e(url('tecnico/ticket_seguimiento.php')) ?>" novalidate>
        <?= csrf_campo() ?>
        <input type="hidden" name="id" value="<?= (int) $ticket['id_ticket'] ?>">

        <div class="field <?= isset($errores['comentario']) ? 'has-error' : '' ?>">
            <label for="comentario">Comentario u observación</label>
            <textarea id="comentario" name="comentario" rows="5" maxlength="1000" required
                      placeholder="Describa las acciones realizadas o el avance de la atención."><?= e($valores['comentario']) ?></textarea>
            <?php if (isset($errores['comentario'])): ?><small class="error"><?= e($errores['comentario']) ?></small><?php endif; ?>
        </div>

        <div class="field <?= isset($errores['estado']) ? 'has-error' : '' ?>">
            <label for="estado">Estado del ticket tras este seguimiento</label>
            <select id="estado" name="estado">
                <option value="en_proceso" <?= $valores['estado'] === 'en_proceso' ? 'selected' : '' ?>>En proceso (continúa la atención)</option>
                <option value="resuelto"   <?= $valores['estado'] === 'resuelto' ? 'selected' : '' ?>>Resuelto (finalizar atención)</option>
            </select>
            <small class="hint">Un ticket resuelto ya no admite más cambios.</small>
            <?php if (isset($errores['estado'])): ?><small class="error"><?= e($errores['estado']) ?></small><?php endif; ?>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn--primary">Guardar seguimiento</button>
        </div>
    </form>
</section>
<section class="card card--form">
    <h2>¿No puede continuar con este ticket?</h2>
    <p class="muted">Al liberarlo vuelve a la lista de disponibles para que otro técnico lo asuma. Su motivo queda en el historial.</p>
    <form method="post" action="<?= e(url('tecnico/ticket_liberar.php')) ?>"
          onsubmit="return confirm('¿Liberar este ticket y devolverlo a disponibles?');">
        <?= csrf_campo() ?>
        <input type="hidden" name="id" value="<?= (int) $ticket['id_ticket'] ?>">
        <div class="field">
            <label for="motivo">Motivo</label>
            <textarea id="motivo" name="motivo" rows="3" maxlength="1000" required placeholder="Ej: Estaré fuera de la oficina esta semana."></textarea>
        </div>
        <button type="submit" class="btn btn--outline">Liberar ticket</button>
    </form>
</section>
<?php elseif ($resuelto): ?>
<div class="alert alert--success">Este ticket fue resuelto y su historial se conserva sin cambios.</div>
<?php else: ?>
<div class="alert alert--info">Este ticket está siendo atendido por otro técnico. Usted solo puede consultarlo.</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
