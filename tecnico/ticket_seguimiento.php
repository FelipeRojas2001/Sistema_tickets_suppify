<?php
/** RF012, RF013, RF015 - Registrar seguimiento y actualizar estado. Solo POST con CSRF. */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/atencion.php';

$usuario = requerir_rol(ROL_TECNICO);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('tecnico/mis_tickets.php');
}

$id = (int) ($_POST['id'] ?? 0);
$volver = 'tecnico/ticket_ver.php?id=' . $id;

if (!csrf_valido($_POST['csrf'] ?? null)) {
    flash('danger', 'La solicitud no es válida. Intente de nuevo.');
    redirigir($volver);
}

[$errores, $datos] = validar_seguimiento($_POST);
if ($errores) {
    // Se guardan en sesión para mostrarlos y conservar lo escrito
    $_SESSION['seg_errores'] = $errores;
    $_SESSION['seg_datos'] = $datos;
    redirigir($volver);
}

$error = registrar_seguimiento($id, (int) $usuario['id_usuario'], $datos['comentario'], $datos['estado']);

if ($error !== null) {
    flash('danger', $error);
} elseif ($datos['estado'] === 'resuelto') {
    flash('success', "El ticket #{$id} fue marcado como resuelto.");
} else {
    flash('success', 'El seguimiento fue registrado correctamente.');
}
redirigir($volver);
