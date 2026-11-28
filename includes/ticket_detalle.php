<?php
/**
 * Parcial: detalle de un ticket con responsable y seguimiento (RF009).
 * Variables: $ticket (array), $seguimientos (array), $volverUrl (string), $mostrarEmpleado (bool)
 */
declare(strict_types=1);
$mostrarEmpleado = $mostrarEmpleado ?? false;
?>
<div class="page-head">
    <div>
        <h1>Ticket #<?= (int) $ticket['id_ticket'] ?></h1>
        <p class="lead"><?= e($ticket['titulo']) ?></p>
    </div>
    <a class="btn btn--outline" href="<?= e(url($volverUrl)) ?>">&laquo; Volver al listado</a>
</div>

<section class="card">
    <dl class="detail">
        <div><dt>Estado</dt><dd><?= badge_estado($ticket['estado']) ?></dd></div>
        <?php if ($mostrarEmpleado): ?>
            <div><dt>Empleado</dt><dd><?= e($ticket['empleado']) ?> (<?= e($ticket['cedula_empleado']) ?>)</dd></div>
        <?php endif; ?>
        <div><dt>Técnico responsable</dt><dd><?= $ticket['tecnico'] ? e($ticket['tecnico']) : '<span class="muted">Aún sin técnico asignado</span>' ?></dd></div>
        <div><dt>Fecha de creación</dt><dd><?= e(fecha_hora($ticket['fecha_creacion'])) ?></dd></div>
        <div><dt>Última actualización</dt><dd><?= e(fecha_hora($ticket['fecha_actualizacion'])) ?></dd></div>
        <div><dt>Fecha de resolución</dt><dd><?= e(fecha_hora($ticket['fecha_resolucion'])) ?></dd></div>
    </dl>

    <h2>Descripción del problema</h2>
    <p class="prewrap"><?= e($ticket['descripcion']) ?></p>
</section>

<section class="card">
    <h2>Historial de seguimiento</h2>
    <?php if (!$seguimientos): ?>
        <p class="muted">Todavía no hay comentarios de seguimiento para este ticket.</p>
    <?php else: ?>
        <ol class="timeline">
            <?php foreach ($seguimientos as $s): ?>
                <li>
                    <div class="timeline__head">
                        <strong><?= e($s['tecnico']) ?></strong>
                        <?= badge_estado($s['estado']) ?>
                        <small class="muted"><?= e(fecha_hora($s['fecha'])) ?></small>
                    </div>
                    <p class="prewrap"><?= e($s['comentario']) ?></p>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
</section>
