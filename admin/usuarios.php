<?php
/**
 * Consultar usuarios (empleados o técnicos) - Administrador.
 * Parámetros GET: rol (empleado|tecnico), q (búsqueda), estado (todos|activos|inactivos), p (página).
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/usuarios.php';
require_once __DIR__ . '/../includes/tickets.php';

$usuario = requerir_rol(ROL_ADMIN);

$rol = (string) ($_GET['rol'] ?? ROL_EMPLEADO);
if (!in_array($rol, ROLES_GESTIONABLES, true)) {
    $rol = ROL_EMPLEADO;
}
$q      = trim((string) ($_GET['q'] ?? ''));
$estado = in_array($_GET['estado'] ?? '', ['activos', 'inactivos'], true) ? $_GET['estado'] : 'todos';
$pagina = (int) ($_GET['p'] ?? 1);

$where  = ['r.nombre = :rol'];
$params = [':rol' => $rol];
if ($q !== '') {
    // Con prepares nativos cada marcador nombrado debe ser único
    $where[] = '(u.cedula LIKE :q1 OR u.nombre LIKE :q2 OR u.correo LIKE :q3)';
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $params[':q1'] = $params[':q2'] = $params[':q3'] = $like;
}
if ($estado === 'activos') {
    $where[] = 'u.activo = 1';
} elseif ($estado === 'inactivos') {
    $where[] = 'u.activo = 0';
}
$whereSql = implode(' AND ', $where);

$stmt = db()->prepare("SELECT COUNT(*) FROM usuarios u INNER JOIN roles r ON r.id_rol = u.id_rol WHERE $whereSql");
$stmt->execute($params);
$total = (int) $stmt->fetchColumn();

$porPagina = 10;
[$offset, $pagina, $paginas] = paginar($total, $porPagina, $pagina);

$stmt = db()->prepare(
    "SELECT u.id_usuario, u.cedula, u.nombre, u.correo, u.activo, u.fecha_creacion
       FROM usuarios u INNER JOIN roles r ON r.id_rol = u.id_rol
      WHERE $whereSql
      ORDER BY u.nombre ASC
      LIMIT $porPagina OFFSET $offset"
);
$stmt->execute($params);
$filas = $stmt->fetchAll();

$singular = $rol === ROL_EMPLEADO ? 'empleado' : 'técnico';
$plural   = $rol === ROL_EMPLEADO ? 'Empleados' : 'Técnicos';

function enlace_pagina(int $p, string $rol, string $q, string $estado): string
{
    return url('admin/usuarios.php') . '?' . http_build_query(['rol' => $rol, 'q' => $q, 'estado' => $estado, 'p' => $p]);
}

$pageTitle  = $plural;
$menuActivo = 'admin/usuarios.php?rol=' . $rol;
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1><?= e($plural) ?></h1>
        <p class="lead"><?= $total ?> resultado(s).</p>
    </div>
    <a class="btn btn--primary" href="<?= e(url('admin/usuario_form.php?rol=' . $rol)) ?>">+ Registrar <?= e($singular) ?></a>
</div>

<form method="get" class="filters" action="<?= e(url('admin/usuarios.php')) ?>">
    <input type="hidden" name="rol" value="<?= e($rol) ?>">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Buscar por cédula, nombre o correo" maxlength="100">
    <select name="estado" aria-label="Filtrar por estado de cuenta">
        <option value="todos"     <?= $estado === 'todos' ? 'selected' : '' ?>>Todos</option>
        <option value="activos"   <?= $estado === 'activos' ? 'selected' : '' ?>>Activos</option>
        <option value="inactivos" <?= $estado === 'inactivos' ? 'selected' : '' ?>>Inactivos</option>
    </select>
    <button type="submit" class="btn btn--outline">Filtrar</button>
</form>

<div class="table-wrap">
    <table class="table">
        <thead>
            <tr><th>Cédula</th><th>Nombre</th><th>Correo</th><th>Estado</th><th>Registro</th><th class="col-actions">Acciones</th></tr>
        </thead>
        <tbody>
        <?php if (!$filas): ?>
            <tr><td colspan="6" class="empty">No se encontraron usuarios.</td></tr>
        <?php endif; ?>
        <?php foreach ($filas as $f): ?>
            <tr>
                <td><?= e($f['cedula']) ?></td>
                <td><?= e($f['nombre']) ?></td>
                <td><?= e($f['correo']) ?></td>
                <td>
                    <?php if ((int) $f['activo'] === 1): ?>
                        <span class="badge badge--resuelto">Activo</span>
                    <?php else: ?>
                        <span class="badge badge--inactivo">Inactivo</span>
                    <?php endif; ?>
                </td>
                <td><?= e(fecha_hora($f['fecha_creacion'])) ?></td>
                <td class="col-actions">
                    <a class="btn btn--outline btn--sm" href="<?= e(url('admin/usuario_form.php?id=' . (int) $f['id_usuario'])) ?>">Editar</a>
                    <form method="post" action="<?= e(url('admin/usuario_estado.php')) ?>" class="inline-form"
                          onsubmit="return confirm('¿Confirma que desea <?= (int) $f['activo'] === 1 ? 'desactivar' : 'activar' ?> esta cuenta?');">
                        <?= csrf_campo() ?>
                        <input type="hidden" name="id" value="<?= (int) $f['id_usuario'] ?>">
                        <input type="hidden" name="accion" value="<?= (int) $f['activo'] === 1 ? 'desactivar' : 'activar' ?>">
                        <input type="hidden" name="volver" value="<?= e($_SERVER['REQUEST_URI'] ?? '') ?>">
                        <button type="submit" class="btn btn--sm <?= (int) $f['activo'] === 1 ? 'btn--danger' : 'btn--outline' ?>">
                            <?= (int) $f['activo'] === 1 ? 'Desactivar' : 'Activar' ?>
                        </button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if ($paginas > 1): ?>
    <nav class="pagination" aria-label="Paginación">
        <?php if ($pagina > 1): ?><a href="<?= e(enlace_pagina($pagina - 1, $rol, $q, $estado)) ?>">&laquo; Anterior</a><?php endif; ?>
        <span>Página <?= $pagina ?> de <?= $paginas ?></span>
        <?php if ($pagina < $paginas): ?><a href="<?= e(enlace_pagina($pagina + 1, $rol, $q, $estado)) ?>">Siguiente &raquo;</a><?php endif; ?>
    </nav>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
