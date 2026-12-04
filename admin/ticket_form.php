<?php
/**
 * RF006 - El administrador puede crear tickets en nombre de un empleado y modificar
 * el título y la descripción de tickets que aún no están resueltos.
 *   Nuevo:  ticket_form.php        Editar: ticket_form.php?id=N
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/tickets.php';

$usuario = requerir_rol(ROL_ADMIN);

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$esNuevo = $id === 0;
$ticket = null;

if (!$esNuevo) {
    $ticket = obtener_ticket($id);
    if ($ticket === null) {
        flash('danger', 'El ticket solicitado no existe.');
        redirigir('admin/tickets.php');
    }
    if ($ticket['estado'] === 'resuelto') {
        flash('warning', 'Un ticket resuelto o cancelado no puede modificarse.');
        redirigir('admin/ticket_ver.php?id=' . $id);
    }
}

$empleados = db()->query(
    "SELECT u.id_usuario, u.nombre, u.cedula FROM usuarios u JOIN roles r ON r.id_rol = u.id_rol
      WHERE r.nombre = 'empleado' AND u.activo = 1 ORDER BY u.nombre"
)->fetchAll();

$errores = [];
$valores = [
    'titulo' => $ticket['titulo'] ?? '',
    'descripcion' => $ticket['descripcion'] ?? '',
    'id_empleado' => (int) ($ticket['id_empleado'] ?? 0),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valido($_POST['csrf'] ?? null)) {
        $errores['general'] = 'La solicitud no es válida. Recargue la página e intente de nuevo.';
    } else {
        [$errores, $datos] = validar_ticket($_POST);
        $valores['titulo'] = $datos['titulo'];
        $valores['descripcion'] = $datos['descripcion'];

        $idEmp = (int) ($_POST['id_empleado'] ?? 0);
        if ($esNuevo) {
            $valores['id_empleado'] = $idEmp;
            if (!in_array($idEmp, array_map(fn($e) => (int) $e['id_usuario'], $empleados), true)) {
                $errores['id_empleado'] = 'Seleccione un empleado activo.';
            }
        }

        if (!$errores) {
            try {
                if ($esNuevo) {
                    $nuevo = crear_ticket($idEmp, $datos['titulo'], $datos['descripcion']);
                    flash('success', "Ticket #{$nuevo} creado con estado pendiente.");
                    redirigir('admin/ticket_ver.php?id=' . $nuevo);
                }
                if (actualizar_ticket($id, $datos['titulo'], $datos['descripcion'])) {
                    flash('success', "El ticket #{$id} fue actualizado.");
                } else {
                    flash('warning', 'El ticket ya fue resuelto y no pudo modificarse.');
                }
                redirigir('admin/ticket_ver.php?id=' . $id);
            } catch (PDOException $ex) {
                error_log('[Suppify] ' . $ex->getMessage());
                $errores['general'] = 'No fue posible guardar el ticket. Intente nuevamente.';
            }
        }
    }
}

$pageTitle  = $esNuevo ? 'Crear ticket' : 'Modificar ticket #' . $id;
$menuActivo = 'admin/tickets.php';
require __DIR__ . '/../includes/header.php';
?>
<h1><?= e($pageTitle) ?></h1>
<p class="lead"><?= $esNuevo ? 'Registre una solicitud en nombre de un empleado.' : 'Solo se pueden editar el título y la descripción.' ?></p>

<section class="card card--form">
    <?php if (isset($errores['general'])): ?>
        <div class="alert alert--danger" role="alert"><?= e($errores['general']) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('admin/ticket_form.php')) ?>" novalidate>
        <?= csrf_campo() ?>
        <input type="hidden" name="id" value="<?= $id ?>">

        <?php if ($esNuevo): ?>
        <div class="field <?= isset($errores['id_empleado']) ? 'has-error' : '' ?>">
            <label for="id_empleado">Empleado</label>
            <select id="id_empleado" name="id_empleado" required>
                <option value="">Seleccione…</option>
                <?php foreach ($empleados as $emp): ?>
                    <option value="<?= (int) $emp['id_usuario'] ?>" <?= $valores['id_empleado'] === (int) $emp['id_usuario'] ? 'selected' : '' ?>>
                        <?= e($emp['nombre']) ?> (<?= e($emp['cedula']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errores['id_empleado'])): ?><small class="error"><?= e($errores['id_empleado']) ?></small><?php endif; ?>
        </div>
        <?php else: ?>
        <p><strong>Empleado:</strong> <?= e($ticket['empleado']) ?> &middot; <strong>Estado:</strong> <?= badge_estado($ticket['estado']) ?></p>
        <?php endif; ?>

        <div class="field <?= isset($errores['titulo']) ? 'has-error' : '' ?>">
            <label for="titulo">Título</label>
            <input type="text" id="titulo" name="titulo" value="<?= e($valores['titulo']) ?>" maxlength="150" required>
            <?php if (isset($errores['titulo'])): ?><small class="error"><?= e($errores['titulo']) ?></small><?php endif; ?>
        </div>

        <div class="field <?= isset($errores['descripcion']) ? 'has-error' : '' ?>">
            <label for="descripcion">Descripción del problema</label>
            <textarea id="descripcion" name="descripcion" rows="7" maxlength="2000" required><?= e($valores['descripcion']) ?></textarea>
            <?php if (isset($errores['descripcion'])): ?><small class="error"><?= e($errores['descripcion']) ?></small><?php endif; ?>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn--primary"><?= $esNuevo ? 'Crear ticket' : 'Guardar cambios' ?></button>
            <a class="btn btn--outline" href="<?= e(url($esNuevo ? 'admin/tickets.php' : 'admin/ticket_ver.php?id=' . $id)) ?>">Cancelar</a>
        </div>
    </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
