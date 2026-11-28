<?php
/**
 * Activar o desactivar cuentas de empleados y técnicos (RF005).
 * Solo POST con token CSRF. La información y los tickets asociados se conservan.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/usuarios.php';

$admin = requerir_rol(ROL_ADMIN);

// Solo se permite volver a listados del propio módulo (evita redirecciones abiertas)
function destino_seguro(string $volver): string
{
    $prefijo = BASE_URL . '/admin/usuarios.php';
    if (strpos($volver, $prefijo) === 0) {
        return substr($volver, strlen(BASE_URL) + 1);
    }
    return 'admin/usuarios.php';
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('admin/usuarios.php');
}

$destino = destino_seguro((string) ($_POST['volver'] ?? ''));

if (!csrf_valido($_POST['csrf'] ?? null)) {
    flash('danger', 'La solicitud no es válida. Intente de nuevo.');
    redirigir($destino);
}

$id     = (int) ($_POST['id'] ?? 0);
$accion = (string) ($_POST['accion'] ?? '');
$objetivo = $id > 0 ? obtener_usuario($id) : null;

if ($objetivo === null || !in_array($objetivo['rol'], ROLES_GESTIONABLES, true)) {
    flash('danger', 'El usuario indicado no existe o no puede ser modificado.');
} elseif (!in_array($accion, ['activar', 'desactivar'], true)) {
    flash('danger', 'Acción no válida.');
} elseif ((int) $objetivo['id_usuario'] === (int) $admin['id_usuario']) {
    flash('danger', 'No puede modificar el estado de su propia cuenta.');
} else {
    cambiar_estado_usuario($id, $accion === 'activar');
    flash('success', $accion === 'activar'
        ? 'La cuenta de ' . $objetivo['nombre'] . ' fue activada.'
        : 'La cuenta de ' . $objetivo['nombre'] . ' fue desactivada. Su información y tickets se conservan.');
}

redirigir($destino);
