<?php
/**
 * Detalle de un ticket propio con técnico y seguimiento (RF008, RF009).
 * La consulta filtra por el empleado autenticado: no se pueden ver tickets ajenos.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/tickets.php';

$usuario = requerir_rol(ROL_EMPLEADO);

$ticket = obtener_ticket((int) ($_GET['id'] ?? 0), (int) $usuario['id_usuario']);
if ($ticket === null) {
    // Mismo mensaje si no existe o si pertenece a otro empleado
    flash('danger', 'El ticket solicitado no existe.');
    redirigir('empleado/tickets.php');
}
$seguimientos = seguimientos_de_ticket((int) $ticket['id_ticket']);

$pageTitle  = 'Ticket #' . $ticket['id_ticket'];
$menuActivo = 'empleado/tickets.php';
$volverUrl = 'empleado/tickets.php';
$mostrarEmpleado = false;
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/ticket_detalle.php';
require __DIR__ . '/../includes/footer.php';
