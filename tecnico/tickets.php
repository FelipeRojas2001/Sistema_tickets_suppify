<?php
/**
 * RF010 - Consultar tickets de todos los empleados y ver cuáles están disponibles.
 * Vista "disponibles" (pendientes sin técnico) o "todos".
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/usuarios.php';
require_once __DIR__ . '/../includes/tickets.php';

$usuario = requerir_rol(ROL_TECNICO);

$vista  = ($_GET['vista'] ?? 'disponibles') === 'todos' ? 'todos' : 'disponibles';
$pagina = (int) ($_GET['p'] ?? 1);

$where = $vista === 'disponibles' ? "t.estado = 'pendiente' AND t.id_tecnico IS NULL" : '1 = 1';
$from  = 'FROM tickets t
          INNER JOIN usuarios e ON e.id_usuario = t.id_empleado
          LEFT  JOIN usuarios tc ON tc.id_usuario = t.id_tecnico';

$total = (int) db()->query("SELECT COUNT(*) $from WHERE $where")->fetchColumn();
$porPagina = 10;
[$offset, $pagina, $paginas] = paginar($total, $porPagina, $pagina);

$filas = db()->query(
    "SELECT t.id_ticket, t.titulo, t.estado, t.id_tecnico, t.fecha_creacion, e.nombre AS empleado, tc.nombre AS tecnico
       $from WHERE $where
      ORDER BY t.fecha_creacion ASC, t.id_ticket ASC
      LIMIT $porPagina OFFSET $offset"
)->fetchAll();

$pageTitle  = 'Tickets';
$menuActivo = 'tecnico/tickets.php';
require __DIR__ . '/../includes/header.php';
?>
<h1>Tickets</h1>
<p class="lead"><?= $vista === 'disponibles' ? 'Solicitudes pendientes que aún no tienen técnico asignado.' : 'Todos los tickets registrados por los empleados.' ?></p>

<div class="tabs">
    <a href="<?= e(url('tecnico/tickets.php?vista=disponibles')) ?>" class="<?= $vista === 'disponibles' ? 'is-active' : '' ?>">Disponibles</a>
    <a href="<?= e(url('tecnico/tickets.php?vista=todos')) ?>" class="<?= $vista === 'todos' ? 'is-active' : '' ?>">Todos</a>
    <span class="muted"><?= $total ?> ticket(s)</span>
</div>

<div class="table-wrap">
    <table class="table">
        <thead>
            <tr><th>N.º</th><th>Título</th><th>Empleado</th><th>Estado</th><th>Técnico</th><th>Creado</th><th class="col-actions">Acciones</th></tr>
        </thead>
        <tbody>
        <?php if (!$filas): ?>
            <tr><td colspan="7" class="empty"><?= $vista === 'disponibles' ? 'No hay tickets disponibles por el momento.' : 'No hay tickets registrados.' ?></td></tr>
        <?php endif; ?>
        <?php foreach ($filas as $f):
            $disponible = $f['estado'] === 'pendiente' && $f['id_tecnico'] === null; ?>
            <tr>
                <td>#<?= (int) $f['id_ticket'] ?></td>
                <td><?= e($f['titulo']) ?></td>
                <td><?= e($f['empleado']) ?></td>
                <td><?= badge_estado($f['estado']) ?></td>
                <td><?= $f['tecnico'] ? e($f['tecnico']) : '<span class="muted">Disponible</span>' ?></td>
                <td><?= e(fecha_hora($f['fecha_creacion'])) ?></td>
                <td class="col-actions">
                    <a class="btn btn--outline btn--sm" href="<?= e(url('tecnico/ticket_ver.php?id=' . (int) $f['id_ticket'])) ?>">Ver</a>
                    <?php if ($disponible): ?>
                        <form method="post" action="<?= e(url('tecnico/ticket_asumir.php')) ?>" class="inline-form"
                              onsubmit="return confirm('¿Desea asumir la atención de este ticket?');">
                            <?= csrf_campo() ?>
                            <input type="hidden" name="id" value="<?= (int) $f['id_ticket'] ?>">
                            <button type="submit" class="btn btn--primary btn--sm">Asumir</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if ($paginas > 1): ?>
    <nav class="pagination" aria-label="Paginación">
        <?php if ($pagina > 1): ?><a href="<?= e(url('tecnico/tickets.php') . '?' . http_build_query(['vista' => $vista, 'p' => $pagina - 1])) ?>">&laquo; Anterior</a><?php endif; ?>
        <span>Página <?= $pagina ?> de <?= $paginas ?></span>
        <?php if ($pagina < $paginas): ?><a href="<?= e(url('tecnico/tickets.php') . '?' . http_build_query(['vista' => $vista, 'p' => $pagina + 1])) ?>">Siguiente &raquo;</a><?php endif; ?>
    </nav>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
