<?php
/**
 * Registrar (RF002, RF003) y modificar (RF004) empleados y técnicos.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/usuarios.php';

$admin = requerir_rol(ROL_ADMIN);

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$esNuevo = $id === 0;
$existente = null;

if ($esNuevo) {
    $rol = (string) ($_GET['rol'] ?? $_POST['rol'] ?? ROL_EMPLEADO);
    if (!in_array($rol, ROLES_GESTIONABLES, true)) {
        $rol = ROL_EMPLEADO;
    }
} else {
    $existente = obtener_usuario($id);
    // Solo se gestionan empleados y técnicos (las cuentas de administrador no se editan aquí)
    if ($existente === null || !in_array($existente['rol'], ROLES_GESTIONABLES, true)) {
        flash('danger', 'El usuario solicitado no existe o no puede ser modificado.');
        redirigir('admin/usuarios.php');
    }
    $rol = $existente['rol'];
}

$singular = $rol === ROL_EMPLEADO ? 'empleado' : 'técnico';
$errores = [];
$valores = [
    'cedula' => $existente['cedula'] ?? '',
    'nombre' => $existente['nombre'] ?? '',
    'correo' => $existente['correo'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valido($_POST['csrf'] ?? null)) {
        $errores['general'] = 'La solicitud no es válida. Recargue la página e intente de nuevo.';
    } else {
        [$errores, $datos] = validar_datos_usuario($_POST, $esNuevo, $esNuevo ? null : $id);
        $valores = ['cedula' => $datos['cedula'], 'nombre' => $datos['nombre'], 'correo' => $datos['correo']];

        if (!$errores) {
            try {
                if ($esNuevo) {
                    crear_usuario($datos, $rol);
                    flash('success', ucfirst($singular) . ' registrado correctamente.');
                } else {
                    actualizar_usuario($id, $datos);
                    flash('success', 'Los datos del ' . $singular . ' se actualizaron correctamente.');
                }
                redirigir('admin/usuarios.php?rol=' . $rol);
            } catch (PDOException $ex) {
                // 23000 = violación de restricción única (carrera entre dos registros simultáneos)
                if ($ex->getCode() === '23000') {
                    $errores['general'] = 'La cédula o el correo ya están registrados.';
                } else {
                    error_log('[Suppify] ' . $ex->getMessage());
                    $errores['general'] = 'No fue posible guardar los datos. Intente nuevamente.';
                }
            }
        }
    }
}

$pageTitle  = ($esNuevo ? 'Registrar ' : 'Modificar ') . $singular;
$menuActivo = 'admin/usuarios.php?rol=' . $rol;
$usuario = $admin;
require __DIR__ . '/../includes/header.php';
?>
<h1><?= e($pageTitle) ?></h1>
<p class="lead"><?= $esNuevo ? 'Complete los datos del nuevo ' . e($singular) . '.' : 'Actualice la información del ' . e($singular) . '.' ?></p>

<section class="card card--form">
    <?php if (isset($errores['general'])): ?>
        <div class="alert alert--danger" role="alert"><?= e($errores['general']) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('admin/usuario_form.php')) ?>" autocomplete="off" novalidate>
        <?= csrf_campo() ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <input type="hidden" name="rol" value="<?= e($rol) ?>">

        <div class="field <?= isset($errores['cedula']) ? 'has-error' : '' ?>">
            <label for="cedula">Número de cédula</label>
            <input type="number" id="cedula" name="cedula" value="<?= e($valores['cedula']) ?>" maxlength="25" required>
            <script>
                const input = document.getElementById("cedula");
                input.addEventListener("input", () => {
                    input.value = input.value.replace(/\D/g, "");
                });
            </script>
            <?php if (isset($errores['cedula'])): ?><small class="error"><?= e($errores['cedula']) ?></small><?php endif; ?>
        </div>

        <div class="field <?= isset($errores['nombre']) ? 'has-error' : '' ?>">
            <label for="nombre">Nombre completo</label>
            <input type="text" id="nombre" name="nombre" value="<?= e($valores['nombre']) ?>" maxlength="100" required>
            <?php if (isset($errores['nombre'])): ?><small class="error"><?= e($errores['nombre']) ?></small><?php endif; ?>
        </div>

        <div class="field <?= isset($errores['correo']) ? 'has-error' : '' ?>">
            <label for="correo">Correo electrónico</label>
            <input type="email" id="correo" name="correo" value="<?= e($valores['correo']) ?>" maxlength="100" required>
            <?php if (isset($errores['correo'])): ?><small class="error"><?= e($errores['correo']) ?></small><?php endif; ?>
        </div>

        <div class="field <?= isset($errores['password']) ? 'has-error' : '' ?>">
            <label for="password"><?= $esNuevo ? 'Contraseña' : 'Nueva contraseña (opcional)' ?></label>
            <input type="password" id="password" name="password" maxlength="72" autocomplete="new-password" <?= $esNuevo ? 'required' : '' ?>>
            <small class="hint">
                <?= $esNuevo ? 'Mínimo 8 caracteres, con al menos una letra y un número.'
                             : 'Déjela vacía para conservar la contraseña actual. Si la cambia: mínimo 8 caracteres, con letra y número.' ?>
            </small>
            <?php if (isset($errores['password'])): ?><small class="error"><?= e($errores['password']) ?></small><?php endif; ?>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn--primary"><?= $esNuevo ? 'Registrar' : 'Guardar cambios' ?></button>
            <a class="btn btn--outline" href="<?= e(url('admin/usuarios.php?rol=' . $rol)) ?>">Cancelar</a>
        </div>
    </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
