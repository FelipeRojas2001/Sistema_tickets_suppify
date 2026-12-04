<?php
/** RF014 - Consultar los tickets asignados al técnico autenticado. */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/usuarios.php';
require_once __DIR__ . '/../includes/tickets.php';

$usuario = requerir_rol(ROL_TECNICO);

$estado = in_array($_GET['estado'] ?? '', ['en_proceso', 'resuelto'], true) ? $_GET['estado'] : '';
$pagina = (int) ($_GET['p'] ?? 1);

$where = 't.id_tecnico = :tec';
$params = [':tec' => $usuario['id_usuario']];
if ($estado !== '') {
    $where .= ' AND t.estado = :estado';
    $params[':estado'] = $estado;
}

$stmt = db()->prepare("SELECT COUNT(*) FROM tickets t WHERE $where");
$stmt->execute($params);
$total = (int) $stmt->fetchColumn();
$porPagina = 10;
[$offset, $pagina, $paginas] = paginar($total, $porPagina, $pagina);

$stmt = db()->prepare(
    "SELECT t.id_ticket, t.titulo, t.estado, t.fecha_creacion, t.fecha_actualizacion, e.nombre AS empleado
       FROM tickets t INNER JOIN usuarios e ON e.id_usuario = t.id_empleado
      WHERE $where
      ORDER BY FIELD(t.estado, 'en_proceso', 'resuelto'), t.fecha_creacion DESC
      LIMIT $porPagina OFFSET $offset"
);
$stmt->execute($params);
$filas = $stmt->fetchAll();

$pageTitle  = 'Mis tickets asignados';
$menuActivo = 'tecnico/mis_tickets.php';
require __DIR__ . '/../includes/header.php';
?>
<h1>Mis tickets asignados</h1>
<p class="lead"><?= $total ?> ticket(s).</p>

<form method="get" class="filters" action="<?= e(url('tecnico/mis_tickets.php')) ?>">
    <select name="estado" aria-label="Filtrar por estado">
        <option value="">Todos los estados</option>
        <?php foreach (['en_proceso', 'resuelto'] as $clave): ?>
            <option value="<?= e($clave) ?>" <?= $estado === $clave ? 'selected' : '' ?>><?= e(etiqueta_estado($clave)) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn--outline">Filtrar</button>
</form>

<div class="table-wrap">
    <table class="table">
        <thead>
            <tr><th>N.º</th><th>Título</th><th>Empleado</th><th>Estado</th><th>Creado</th><th>Actualizado</th><th class="col-actions">Acciones</th></tr>
        </thead>
        <tbody>
        <?php if (!$filas): ?>
            <tr><td colspan="7" class="empty">No tiene tickets asignados.</td></tr>
        <?php endif; ?>
        <?php foreach ($filas as $f): ?>
            <tr>
                <td>#<?= (int) $f['id_ticket'] ?></td>
                <td><?= e($f['titulo']) ?></td>
                <td><?= e($f['empleado']) ?></td>
                <td><?= badge_estado($f['estado']) ?></td>
                <td><?= e(fecha_hora($f['fecha_creacion'])) ?></td>
                <td><?= e(fecha_hora($f['fecha_actualizacion'])) ?></td>
                <td class="col-actions"><a class="btn btn--primary btn--sm" href="<?= e(url('tecnico/ticket_ver.php?id=' . (int) $f['id_ticket'])) ?>">Atender</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if ($paginas > 1): ?>
    <nav class="pagination" aria-label="Paginación">
        <?php if ($pagina > 1): ?><a href="<?= e(url('tecnico/mis_tickets.php') . '?' . http_build_query(['estado' => $estado, 'p' => $pagina - 1])) ?>">&laquo; Anterior</a><?php endif; ?>
        <span>Página <?= $pagina ?> de <?= $paginas ?></span>
        <?php if ($pagina < $paginas): ?><a href="<?= e(url('tecnico/mis_tickets.php') . '?' . http_build_query(['estado' => $estado, 'p' => $pagina + 1])) ?>">Siguiente &raquo;</a><?php endif; ?>
    </nav>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
