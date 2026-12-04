<?php
/**
 * Lógica de atención de tickets por parte del técnico (RF010 a RF015, RNF004).
 * Las operaciones críticas se ejecutan dentro de transacciones para mantener
 * la consistencia aunque dos técnicos actúen al mismo tiempo.
 */
declare(strict_types=1);

/**
 * RF011 - Asumir un ticket pendiente sin técnico.
 * El UPDATE condicionado garantiza que solo un técnico lo obtenga (RNF004).
 * @return bool true si el técnico logró asumirlo; false si ya no estaba disponible.
 */
function asumir_ticket(int $idTicket, int $idTecnico): bool
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $upd = $pdo->prepare(
            "UPDATE tickets SET id_tecnico = :tec, estado = 'en_proceso'
              WHERE id_ticket = :id AND id_tecnico IS NULL AND estado = 'pendiente'"
        );
        $upd->execute([':tec' => $idTecnico, ':id' => $idTicket]);

        if ($upd->rowCount() !== 1) {
            $pdo->rollBack();
            return false;
        }

        // Deja constancia en el historial de seguimiento
        $ins = $pdo->prepare(
            "INSERT INTO seguimientos (id_ticket, id_tecnico, comentario, estado)
             VALUES (:tk, :tec, 'El técnico asumió la atención del ticket.', 'en_proceso')"
        );
        $ins->execute([':tk' => $idTicket, ':tec' => $idTecnico]);

        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Valida el formulario de seguimiento.
 * @return array [errores, datos limpios]
 */
function validar_seguimiento(array $in): array
{
    $errores = [];
    $comentario = trim((string) ($in['comentario'] ?? ''));
    $estado = (string) ($in['estado'] ?? '');

    $len = mb_strlen($comentario);
    if ($len < 5 || $len > 1000) {
        $errores['comentario'] = 'El comentario debe tener entre 5 y 1000 caracteres.';
    }
    if (!in_array($estado, ['en_proceso', 'resuelto'], true)) {
        $errores['estado'] = 'Seleccione un estado válido (en proceso o resuelto).';
    }
    return [$errores, ['comentario' => $comentario, 'estado' => $estado]];
}

/**
 * RF012, RF013, RF015 - Registra un comentario y actualiza el estado del ticket.
 * Solo el técnico responsable puede hacerlo y un ticket resuelto ya no se modifica.
 * @return string|null mensaje de error, o null si todo salió bien.
 */
function registrar_seguimiento(int $idTicket, int $idTecnico, string $comentario, string $estado): ?string
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        // Bloquea la fila para evitar cambios simultáneos
        $sel = $pdo->prepare('SELECT id_tecnico, estado FROM tickets WHERE id_ticket = :id FOR UPDATE');
        $sel->execute([':id' => $idTicket]);
        $t = $sel->fetch();

        if ($t === false) {
            $pdo->rollBack();
            return 'El ticket no existe.';
        }
        if ((int) $t['id_tecnico'] !== $idTecnico) {
            $pdo->rollBack();
            return 'Solo el técnico responsable puede actualizar este ticket.';
        }
        if ($t['estado'] === 'resuelto') {
            $pdo->rollBack();
            return 'El ticket ya fue resuelto y no admite más cambios.';
        }

        $ins = $pdo->prepare(
            'INSERT INTO seguimientos (id_ticket, id_tecnico, comentario, estado)
             VALUES (:tk, :tec, :c, :e)'
        );
        $ins->execute([':tk' => $idTicket, ':tec' => $idTecnico, ':c' => $comentario, ':e' => $estado]);

        $upd = $pdo->prepare(
            'UPDATE tickets
                SET estado = :e,
                    fecha_actualizacion = NOW(),
                    fecha_resolucion = CASE WHEN :e2 = \'resuelto\' THEN NOW() ELSE fecha_resolucion END
              WHERE id_ticket = :id'
        );
        $upd->execute([':e' => $estado, ':e2' => $estado, ':id' => $idTicket]);

        $pdo->commit();
        return null;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/** Valida el motivo escrito al liberar o cancelar un ticket. */
function validar_motivo(string $motivo): ?string
{
    $len = mb_strlen(trim($motivo));
    return ($len < 5 || $len > 1000) ? 'Indique el motivo (entre 5 y 1000 caracteres).' : null;
}

/**
 * Libera (desasigna) un ticket: queda pendiente y sin técnico para que otro lo asuma.
 * Puede hacerlo el técnico responsable o el administrador. El motivo queda en el historial.
 * @return string|null mensaje de error, o null si todo salió bien.
 */
function liberar_ticket(int $idTicket, int $idActor, bool $esAdmin, string $motivo): ?string
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $sel = $pdo->prepare('SELECT id_tecnico, estado FROM tickets WHERE id_ticket = :id FOR UPDATE');
        $sel->execute([':id' => $idTicket]);
        $t = $sel->fetch();

        if ($t === false) {
            $pdo->rollBack();
            return 'El ticket no existe.';
        }
        if ($t['estado'] === 'resuelto') {
            $pdo->rollBack();
            return 'El ticket ya fue resuelto y no admite cambios.';
        }
        if ($t['id_tecnico'] === null) {
            $pdo->rollBack();
            return 'El ticket no tiene un técnico asignado.';
        }
        if (!$esAdmin && (int) $t['id_tecnico'] !== $idActor) {
            $pdo->rollBack();
            return 'Solo el técnico responsable puede liberar este ticket.';
        }

        $pdo->prepare("UPDATE tickets SET id_tecnico = NULL, estado = 'pendiente' WHERE id_ticket = :id")
            ->execute([':id' => $idTicket]);

        $quien = $esAdmin ? 'el administrador' : 'el técnico responsable';
        $pdo->prepare(
            "INSERT INTO seguimientos (id_ticket, id_tecnico, comentario, estado)
             VALUES (:tk, :act, :c, 'pendiente')"
        )->execute([
            ':tk'  => $idTicket,
            ':act' => $idActor,
            ':c'   => 'Ticket liberado por ' . $quien . ' y devuelto a disponibles. Motivo: ' . trim($motivo),
        ]);

        $pdo->commit();
        return null;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Cancela un ticket (solo administrador). Se registra como "resuelto" con el motivo de la
 * cancelación en el historial, de modo que el registro se conserva sin cambiar el catálogo de estados.
 * @return string|null mensaje de error, o null si todo salió bien.
 */
function cancelar_ticket(int $idTicket, int $idAdmin, string $motivo): ?string
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $sel = $pdo->prepare('SELECT estado FROM tickets WHERE id_ticket = :id FOR UPDATE');
        $sel->execute([':id' => $idTicket]);
        $t = $sel->fetch();

        if ($t === false) {
            $pdo->rollBack();
            return 'El ticket no existe.';
        }
        if ($t['estado'] === 'resuelto') {
            $pdo->rollBack();
            return 'El ticket ya fue resuelto o cancelado y no admite cambios.';
        }

        $pdo->prepare("UPDATE tickets SET estado = 'resuelto', fecha_resolucion = NOW(), fecha_actualizacion = NOW() WHERE id_ticket = :id")
            ->execute([':id' => $idTicket]);

        $pdo->prepare(
            "INSERT INTO seguimientos (id_ticket, id_tecnico, comentario, estado)
             VALUES (:tk, :adm, :c, 'resuelto')"
        )->execute([
            ':tk'  => $idTicket,
            ':adm' => $idAdmin,
            ':c'   => 'TICKET CANCELADO por el administrador. Motivo: ' . trim($motivo),
        ]);

        $pdo->commit();
        return null;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
