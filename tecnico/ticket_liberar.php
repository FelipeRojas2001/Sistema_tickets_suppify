<?php
/** Liberar (desasignar) un ticket propio para que otro técnico lo asuma. Solo POST con CSRF. */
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

$motivo = (string) ($_POST['motivo'] ?? '');
if (($err = validar_motivo($motivo)) !== null) {
    flash('danger', $err);
    redirigir($volver);
}

$error = liberar_ticket($id, (int) $usuario['id_usuario'], false, $motivo);
if ($error !== null) {
    flash('danger', $error);
    redirigir($volver);
}

flash('success', "El ticket #{$id} fue liberado y volvió a la lista de disponibles.");
redirigir('tecnico/mis_tickets.php');
