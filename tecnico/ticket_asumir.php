<?php
/** RF011 - Asumir un ticket disponible. Solo POST con CSRF. */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/atencion.php';

$usuario = requerir_rol(ROL_TECNICO);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('tecnico/tickets.php');
}
if (!csrf_valido($_POST['csrf'] ?? null)) {
    flash('danger', 'La solicitud no es válida. Intente de nuevo.');
    redirigir('tecnico/tickets.php');
}

$id = (int) ($_POST['id'] ?? 0);

if ($id > 0 && asumir_ticket($id, (int) $usuario['id_usuario'])) {
    flash('success', "Asumió el ticket #{$id}. Ya puede registrar su seguimiento.");
    redirigir('tecnico/ticket_ver.php?id=' . $id);
}

// Otro técnico lo tomó primero, no estaba pendiente o no existe
flash('warning', 'El ticket ya no está disponible: otro técnico lo asumió o fue modificado.');
redirigir('tecnico/tickets.php');
