<?php
/** Consultar tickets propios (RF008) con estado y técnico responsable (RF009). */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/usuarios.php';
require_once __DIR__ . '/../includes/tickets.php';

$usuario = requerir_rol(ROL_EMPLEADO);

$estado = array_key_exists($_GET['estado'] ?? '', ESTADOS_TICKET) ? $_GET['estado'] : '';
$pagina = (int) ($_GET['p'] ?? 1);

// El filtro por empleado autenticado SIEMPRE se aplica en el servidor
$where = 't.id_empleado = :emp';
$params = [':emp' => $usuario['id_usuario']];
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
    "SELECT t.id_ticket, t.titulo, t.estado, t.fecha_creacion, tc.nombre AS tecnico
       FROM tickets t LEFT JOIN usuarios tc ON tc.id_usuario = t.id_tecnico
      WHERE $where
      ORDER BY t.fecha_creacion DESC, t.id_ticket DESC
      LIMIT $porPagina OFFSET $offset"
);
$stmt->execute($params);
$filas = $stmt->fetchAll();

$pageTitle  = 'Mis tickets';
$menuActivo = 'empleado/tickets.php';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Mis tickets</h1>
        <p class="lead"><?= $total ?> ticket(s).</p>
    </div>
    <a class="btn btn--primary" href="<?= e(url('empleado/ticket_nuevo.php')) ?>">+ Crear ticket</a>
</div>

<form method="get" class="filters" action="<?= e(url('empleado/tickets.php')) ?>">
    <select name="estado" aria-label="Filtrar por estado">
        <option value="">Todos los estados</option>
        <?php foreach (ESTADOS_TICKET as $clave => $texto): ?>
            <option value="<?= e($clave) ?>" <?= $estado === $clave ? 'selected' : '' ?>><?= e($texto) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn--outline">Filtrar</button>
</form>

<div class="table-wrap">
    <table class="table">
        <thead>
            <tr><th>N.º</th><th>Título</th><th>Estado</th><th>Técnico responsable</th><th>Creado</th><th class="col-actions">Detalle</th></tr>
        </thead>
        <tbody>
        <?php if (!$filas): ?>
            <tr><td colspan="6" class="empty">Aún no tiene tickets registrados.</td></tr>
        <?php endif; ?>
        <?php foreach ($filas as $f): ?>
            <tr>
                <td>#<?= (int) $f['id_ticket'] ?></td>
                <td><?= e($f['titulo']) ?></td>
                <td><?= badge_estado($f['estado']) ?></td>
                <td><?= $f['tecnico'] ? e($f['tecnico']) : '<span class="muted">Sin asignar</span>' ?></td>
                <td><?= e(fecha_hora($f['fecha_creacion'])) ?></td>
                <td class="col-actions"><a class="btn btn--outline btn--sm" href="<?= e(url('empleado/ticket_ver.php?id=' . (int) $f['id_ticket'])) ?>">Ver</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if ($paginas > 1): ?>
    <nav class="pagination" aria-label="Paginación">
        <?php if ($pagina > 1): ?><a href="<?= e(url('empleado/tickets.php') . '?' . http_build_query(['estado' => $estado, 'p' => $pagina - 1])) ?>">&laquo; Anterior</a><?php endif; ?>
        <span>Página <?= $pagina ?> de <?= $paginas ?></span>
        <?php if ($pagina < $paginas): ?><a href="<?= e(url('empleado/tickets.php') . '?' . http_build_query(['estado' => $estado, 'p' => $pagina + 1])) ?>">Siguiente &raquo;</a><?php endif; ?>
    </nav>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
