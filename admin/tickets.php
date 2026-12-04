<?php
/**
 * Consultar todos los tickets (RF006) - Administrador.
 * Filtros GET: estado, asignacion (todos|sin_tecnico), q, p.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/usuarios.php';
require_once __DIR__ . '/../includes/tickets.php';

$usuario = requerir_rol(ROL_ADMIN);

$estado = array_key_exists($_GET['estado'] ?? '', ESTADOS_TICKET) ? $_GET['estado'] : '';
$asig   = ($_GET['asignacion'] ?? '') === 'sin_tecnico' ? 'sin_tecnico' : '';
$q      = trim((string) ($_GET['q'] ?? ''));
$pagina = (int) ($_GET['p'] ?? 1);

$where = ['1 = 1'];
$params = [];
if ($estado !== '') {
    $where[] = 't.estado = :estado';
    $params[':estado'] = $estado;
}
if ($asig === 'sin_tecnico') {
    $where[] = 't.id_tecnico IS NULL';
}
if ($q !== '') {
    // Con prepares nativos cada marcador nombrado debe ser único
    $where[] = '(t.titulo LIKE :q1 OR e.nombre LIKE :q2 OR e.cedula LIKE :q3 OR t.id_ticket = :idq)';
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $params[':q1'] = $params[':q2'] = $params[':q3'] = $like;
    $params[':idq'] = ctype_digit($q) ? (int) $q : 0;
}
$whereSql = implode(' AND ', $where);

$from = 'FROM tickets t
         INNER JOIN usuarios e ON e.id_usuario = t.id_empleado
         LEFT  JOIN usuarios tc ON tc.id_usuario = t.id_tecnico';

$stmt = db()->prepare("SELECT COUNT(*) $from WHERE $whereSql");
$stmt->execute($params);
$total = (int) $stmt->fetchColumn();

$porPagina = 10;
[$offset, $pagina, $paginas] = paginar($total, $porPagina, $pagina);

$stmt = db()->prepare(
    "SELECT t.id_ticket, t.titulo, t.estado, t.fecha_creacion, t.fecha_actualizacion,
            e.nombre AS empleado, tc.nombre AS tecnico
       $from WHERE $whereSql
      ORDER BY t.fecha_creacion DESC, t.id_ticket DESC
      LIMIT $porPagina OFFSET $offset"
);
$stmt->execute($params);
$filas = $stmt->fetchAll();

function enlace_pagina_tk(int $p, string $estado, string $asig, string $q): string
{
    return url('admin/tickets.php') . '?' . http_build_query(['estado' => $estado, 'asignacion' => $asig, 'q' => $q, 'p' => $p]);
}

$pageTitle  = 'Tickets';
$menuActivo = 'admin/tickets.php';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Tickets</h1>
        <p class="lead"><?= $total ?> ticket(s) encontrado(s).</p>
    </div>
    <a class="btn btn--primary" href="<?= e(url('admin/ticket_form.php')) ?>">+ Crear ticket</a>
</div>

<form method="get" class="filters" action="<?= e(url('admin/tickets.php')) ?>">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Buscar por N.º, título o empleado" maxlength="100">
    <select name="estado" aria-label="Filtrar por estado">
        <option value="">Todos los estados</option>
        <?php foreach (ESTADOS_TICKET as $clave => $texto): ?>
            <option value="<?= e($clave) ?>" <?= $estado === $clave ? 'selected' : '' ?>><?= e($texto) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="asignacion" aria-label="Filtrar por asignación">
        <option value="">Con y sin técnico</option>
        <option value="sin_tecnico" <?= $asig === 'sin_tecnico' ? 'selected' : '' ?>>Sin técnico asignado</option>
    </select>
    <button type="submit" class="btn btn--outline">Filtrar</button>
</form>

<div class="table-wrap">
    <table class="table">
        <thead>
            <tr><th>N.º</th><th>Título</th><th>Empleado</th><th>Técnico</th><th>Estado</th><th>Creado</th><th class="col-actions">Detalle</th></tr>
        </thead>
        <tbody>
        <?php if (!$filas): ?>
            <tr><td colspan="7" class="empty">No hay tickets que coincidan con la búsqueda.</td></tr>
        <?php endif; ?>
        <?php foreach ($filas as $f): ?>
            <tr>
                <td>#<?= (int) $f['id_ticket'] ?></td>
                <td><?= e($f['titulo']) ?></td>
                <td><?= e($f['empleado']) ?></td>
                <td><?= $f['tecnico'] ? e($f['tecnico']) : '<span class="muted">Sin asignar</span>' ?></td>
                <td><?= badge_estado($f['estado']) ?></td>
                <td><?= e(fecha_hora($f['fecha_creacion'])) ?></td>
                <td class="col-actions">
                    <a class="btn btn--outline btn--sm" href="<?= e(url('admin/ticket_ver.php?id=' . (int) $f['id_ticket'])) ?>">Ver</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if ($paginas > 1): ?>
    <nav class="pagination" aria-label="Paginación">
        <?php if ($pagina > 1): ?><a href="<?= e(enlace_pagina_tk($pagina - 1, $estado, $asig, $q)) ?>">&laquo; Anterior</a><?php endif; ?>
        <span>Página <?= $pagina ?> de <?= $paginas ?></span>
        <?php if ($pagina < $paginas): ?><a href="<?= e(enlace_pagina_tk($pagina + 1, $estado, $asig, $q)) ?>">Siguiente &raquo;</a><?php endif; ?>
    </nav>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
