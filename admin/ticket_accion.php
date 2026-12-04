<?php
/** Acciones del administrador sobre un ticket: liberar (desasignar técnico) o cancelar. Solo POST con CSRF. */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/atencion.php';

$admin = requerir_rol(ROL_ADMIN);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('admin/tickets.php');
}

$id = (int) ($_POST['id'] ?? 0);
$volver = 'admin/ticket_ver.php?id=' . $id;

if (!csrf_valido($_POST['csrf'] ?? null)) {
    flash('danger', 'La solicitud no es válida. Intente de nuevo.');
    redirigir($volver);
}

$accion = (string) ($_POST['accion'] ?? '');
$motivo = (string) ($_POST['motivo'] ?? '');

if (!in_array($accion, ['liberar', 'cancelar'], true)) {
    flash('danger', 'Acción no válida.');
    redirigir($volver);
}
if (($err = validar_motivo($motivo)) !== null) {
    flash('danger', $err);
    redirigir($volver);
}

$error = $accion === 'liberar'
    ? liberar_ticket($id, (int) $admin['id_usuario'], true, $motivo)
    : cancelar_ticket($id, (int) $admin['id_usuario'], $motivo);

if ($error !== null) {
    flash('danger', $error);
} elseif ($accion === 'liberar') {
    flash('success', "Se quitó el técnico del ticket #{$id}; volvió a disponibles.");
} else {
    flash('success', "El ticket #{$id} fue cancelado (queda registrado como resuelto con el motivo en el historial).");
}
redirigir($volver);
