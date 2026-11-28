<?php
/** Detalle de un ticket (cualquiera) - Administrador. */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/tickets.php';

$usuario = requerir_rol(ROL_ADMIN);

$ticket = obtener_ticket((int) ($_GET['id'] ?? 0));
if ($ticket === null) {
    flash('danger', 'El ticket solicitado no existe.');
    redirigir('admin/tickets.php');
}
$seguimientos = seguimientos_de_ticket((int) $ticket['id_ticket']);

$pageTitle  = 'Ticket #' . $ticket['id_ticket'];
$menuActivo = 'admin/tickets.php';
$volverUrl = 'admin/tickets.php';
$mostrarEmpleado = true;
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/ticket_detalle.php';
require __DIR__ . '/../includes/footer.php';
