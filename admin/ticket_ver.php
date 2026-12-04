<?php
/** Detalle de un ticket (cualquiera) - Administrador. */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/tickets.php';

$usuario = requerir_rol(ROL_ADMIN);

$ticket = obtener_ticket((int) ($_GET['id'] ?? 0));
if ($ticket === null) {
    flash('danger', 'El ticket solicitado no existe.');
    redirigir('admin/tickets.php');
}
$seguimientos = seguimientos_de_ticket((int) $ticket['id_ticket']);

$pageTitle  = 'Ticket #' . $ticket['id_ticket'];
$menuActivo = 'admin/tickets.php';
$volverUrl = 'admin/tickets.php';
$mostrarEmpleado = true;
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/ticket_detalle.php';
$abierto = $ticket['estado'] !== 'resuelto';
?>
<?php if ($abierto): ?>
<section class="card">
    <h2>Acciones del administrador</h2>
    <p><a class="btn btn--outline" href="<?= e(url('admin/ticket_form.php?id=' . (int) $ticket['id_ticket'])) ?>">Modificar título y descripción</a></p>

    <?php if ($ticket['id_tecnico'] !== null): ?>
    <form method="post" action="<?= e(url('admin/ticket_accion.php')) ?>" class="stack"
          onsubmit="return confirm('¿Quitar el técnico de este ticket y devolverlo a disponibles?');">
        <?= csrf_campo() ?>
        <input type="hidden" name="id" value="<?= (int) $ticket['id_ticket'] ?>">
        <input type="hidden" name="accion" value="liberar">
        <div class="field">
            <label for="motivo_liberar">Quitar técnico asignado (el ticket vuelve a disponibles)</label>
            <textarea id="motivo_liberar" name="motivo" rows="2" maxlength="1000" required placeholder="Motivo de la reasignación"></textarea>
        </div>
        <button type="submit" class="btn btn--outline">Quitar técnico</button>
    </form>
    <hr>
    <?php endif; ?>

    <form method="post" action="<?= e(url('admin/ticket_accion.php')) ?>" class="stack"
          onsubmit="return confirm('¿Cancelar este ticket? Quedará registrado como resuelto con el motivo indicado.');">
        <?= csrf_campo() ?>
        <input type="hidden" name="id" value="<?= (int) $ticket['id_ticket'] ?>">
        <input type="hidden" name="accion" value="cancelar">
        <div class="field">
            <label for="motivo_cancelar">Cancelar ticket (se registra como resuelto, con el motivo en el historial)</label>
            <textarea id="motivo_cancelar" name="motivo" rows="2" maxlength="1000" required placeholder="Motivo de la cancelación"></textarea>
        </div>
        <button type="submit" class="btn btn--danger">Cancelar ticket</button>
    </form>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php';
