<?php
/**
 * Punto de entrada: redirige al panel del rol o muestra la página de inicio.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$usuario = usuario_actual();
if ($usuario) {
    redirigir(ruta_inicio($usuario['rol']));
}

require __DIR__ . '/inicio.php';