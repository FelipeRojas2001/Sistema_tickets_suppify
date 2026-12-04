<?php
/**
 * Lógica de tickets: validación y consultas (RF006 a RF009).
 */
declare(strict_types=1);

const ESTADOS_TICKET = [
    'pendiente'  => 'Pendiente',
    'en_proceso' => 'En proceso',
    'resuelto'   => 'Resuelto',
];

function etiqueta_estado(string $estado): string
{
    return ESTADOS_TICKET[$estado] ?? $estado;
}

/** Insignia HTML del estado (ya escapada). */
function badge_estado(string $estado): string
{
    $clase = match ($estado) {
        'pendiente'  => 'badge--pendiente',
        'en_proceso' => 'badge--proceso',
        'resuelto'   => 'badge--resuelto',
        default      => '',
    };
    return '<span class="badge ' . $clase . '">' . e(etiqueta_estado($estado)) . '</span>';
}

function fecha_hora(?string $f): string
{
    return $f ? date('d/m/Y H:i', strtotime($f)) : '—';
}

/**
 * Valida el formulario de nuevo ticket (RF007).
 * @return array [errores, datos limpios]
 */
function validar_ticket(array $in): array
{
    $errores = [];
    $titulo = trim(preg_replace('/\s+/', ' ', (string) ($in['titulo'] ?? '')) ?? '');
    $desc   = trim((string) ($in['descripcion'] ?? ''));

    $lt = mb_strlen($titulo);
    if ($lt < 5 || $lt > 150) {
        $errores['titulo'] = 'El título debe tener entre 5 y 150 caracteres.';
    }

    $ld = mb_strlen($desc);
    if ($ld < 10 || $ld > 2000) {
        $errores['descripcion'] = 'La descripción debe tener entre 10 y 2000 caracteres.';
    }

    return [$errores, ['titulo' => $titulo, 'descripcion' => $desc]];
}

/** Crea el ticket asociado al empleado autenticado; estado inicial "pendiente". */
function crear_ticket(int $idEmpleado, string $titulo, string $descripcion): int
{
    $stmt = db()->prepare(
        "INSERT INTO tickets (id_empleado, titulo, descripcion, estado)
         VALUES (:emp, :t, :d, 'pendiente')"
    );
    $stmt->execute([':emp' => $idEmpleado, ':t' => $titulo, ':d' => $descripcion]);
    return (int) db()->lastInsertId();
}

/** Obtiene un ticket con empleado y técnico. Si $idEmpleado se indica, solo si le pertenece. */
function obtener_ticket(int $idTicket, ?int $idEmpleado = null): ?array
{
    $sql = 'SELECT t.*, e.nombre AS empleado, e.cedula AS cedula_empleado, tc.nombre AS tecnico
              FROM tickets t
              INNER JOIN usuarios e ON e.id_usuario = t.id_empleado
              LEFT  JOIN usuarios tc ON tc.id_usuario = t.id_tecnico
             WHERE t.id_ticket = :id';
    $params = [':id' => $idTicket];
    if ($idEmpleado !== null) {
        $sql .= ' AND t.id_empleado = :emp';
        $params[':emp'] = $idEmpleado;
    }
    $stmt = db()->prepare($sql . ' LIMIT 1');
    $stmt->execute($params);
    $t = $stmt->fetch();
    return $t === false ? null : $t;
}

/** Historial de seguimiento de un ticket (RF009), del más antiguo al más reciente. */
function seguimientos_de_ticket(int $idTicket): array
{
    $stmt = db()->prepare(
        'SELECT s.comentario, s.estado, s.fecha, u.nombre AS tecnico
           FROM seguimientos s INNER JOIN usuarios u ON u.id_usuario = s.id_tecnico
          WHERE s.id_ticket = :id ORDER BY s.fecha ASC, s.id_seguimiento ASC'
    );
    $stmt->execute([':id' => $idTicket]);
    return $stmt->fetchAll();
}

/** Modifica título y descripción de un ticket que aún no está resuelto (RF006). */
function actualizar_ticket(int $idTicket, string $titulo, string $descripcion): bool
{
    $stmt = db()->prepare(
        "UPDATE tickets SET titulo = :t, descripcion = :d
          WHERE id_ticket = :id AND estado <> 'resuelto'"
    );
    $stmt->execute([':t' => $titulo, ':d' => $descripcion, ':id' => $idTicket]);
    // rowCount() es 0 si no hubo cambios; se confirma que el ticket sigue sin resolver
    return (int) valor_simple("SELECT COUNT(*) FROM tickets WHERE id_ticket = {$idTicket} AND estado <> 'resuelto'") === 1;
}

function valor_simple(string $sql)
{
    return db()->query($sql)->fetchColumn();
}
