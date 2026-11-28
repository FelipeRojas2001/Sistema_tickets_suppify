<?php
/**
 * Lógica de usuarios: consultas y validaciones (RF002 a RF005).
 * Capa de negocio separada de las interfaces (RNF007).
 */
declare(strict_types=1);

/** Roles que el administrador puede gestionar desde el módulo de usuarios. */
const ROLES_GESTIONABLES = [ROL_EMPLEADO, ROL_TECNICO];

/** Paginación sencilla: devuelve [offset, paginaActual]. */
function paginar(int $total, int $porPagina, int $pagina): array
{
    $paginas = max(1, (int) ceil($total / $porPagina));
    $pagina  = min(max(1, $pagina), $paginas);
    return [($pagina - 1) * $porPagina, $pagina, $paginas];
}

/** Obtiene un usuario gestionable (empleado/técnico) por ID, o null. */
function obtener_usuario(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT u.id_usuario, u.cedula, u.nombre, u.correo, u.activo, u.fecha_creacion, r.nombre AS rol
           FROM usuarios u INNER JOIN roles r ON r.id_rol = u.id_rol
          WHERE u.id_usuario = :id LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $u = $stmt->fetch();
    return $u === false ? null : $u;
}

function id_de_rol(string $nombreRol): ?int
{
    $stmt = db()->prepare('SELECT id_rol FROM roles WHERE nombre = :n LIMIT 1');
    $stmt->execute([':n' => $nombreRol]);
    $id = $stmt->fetchColumn();
    return $id === false ? null : (int) $id;
}

/** ¿Existe otro usuario con esa cédula o correo? ($excluirId = usuario que se edita). */
function usuario_duplicado(string $campo, string $valor, ?int $excluirId = null): bool
{
    if (!in_array($campo, ['cedula', 'correo'], true)) {
        throw new InvalidArgumentException('Campo no permitido');
    }
    $sql = "SELECT COUNT(*) FROM usuarios WHERE {$campo} = :v" . ($excluirId ? ' AND id_usuario <> :id' : '');
    $stmt = db()->prepare($sql);
    $params = [':v' => $valor];
    if ($excluirId) {
        $params[':id'] = $excluirId;
    }
    $stmt->execute($params);
    return (int) $stmt->fetchColumn() > 0;
}

/**
 * Valida los datos del formulario de usuario.
 * @return array [errores (campo => mensaje), datos limpios]
 */
function validar_datos_usuario(array $in, bool $esNuevo, ?int $idEditando = null): array
{
    $errores = [];
    $datos = [
        'cedula'   => normalizar_cedula((string) ($in['cedula'] ?? '')),
        'nombre'   => trim(preg_replace('/\s+/', ' ', (string) ($in['nombre'] ?? '')) ?? ''),
        'correo'   => mb_strtolower(trim((string) ($in['correo'] ?? ''))),
        'password' => (string) ($in['password'] ?? ''),
    ];

    // Cédula (RF002/RF003: no se permiten dos usuarios con la misma cédula)
    if ($datos['cedula'] === '' || !cedula_valida($datos['cedula'])) {
        $errores['cedula'] = 'Ingrese una cédula válida (5 a 20 caracteres, solo letras y números).';
    } elseif (usuario_duplicado('cedula', $datos['cedula'], $idEditando)) {
        $errores['cedula'] = 'Ya existe un usuario registrado con esa cédula.';
    }

    // Nombre
    $len = mb_strlen($datos['nombre']);
    if ($len < 3 || $len > 100) {
        $errores['nombre'] = 'El nombre debe tener entre 3 y 100 caracteres.';
    } elseif (!preg_match('/^[\p{L}\p{M}\s\.\'\-]+$/u', $datos['nombre'])) {
        $errores['nombre'] = 'El nombre solo puede contener letras, espacios, puntos, apóstrofes y guiones.';
    }

    // Correo
    if (mb_strlen($datos['correo']) > 100 || !filter_var($datos['correo'], FILTER_VALIDATE_EMAIL)) {
        $errores['correo'] = 'Ingrese un correo electrónico válido.';
    } elseif (usuario_duplicado('correo', $datos['correo'], $idEditando)) {
        $errores['correo'] = 'Ya existe un usuario registrado con ese correo.';
    }

    // Contraseña: obligatoria al crear; opcional al editar (si se deja vacía no cambia)
    if ($esNuevo || $datos['password'] !== '') {
        $p = $datos['password'];
        if (strlen($p) < 8 || strlen($p) > 72) {
            $errores['password'] = 'La contraseña debe tener entre 8 y 72 caracteres.';
        } elseif (!preg_match('/[A-Za-z]/', $p) || !preg_match('/\d/', $p)) {
            $errores['password'] = 'La contraseña debe incluir al menos una letra y un número.';
        }
    }

    return [$errores, $datos];
}

/** Inserta un usuario nuevo con la contraseña protegida con hash (RNF002). */
function crear_usuario(array $d, string $rol): int
{
    $idRol = id_de_rol($rol);
    if ($idRol === null) {
        throw new RuntimeException('Rol inexistente');
    }
    $stmt = db()->prepare(
        'INSERT INTO usuarios (cedula, nombre, correo, password_hash, id_rol, activo)
         VALUES (:cedula, :nombre, :correo, :hash, :rol, 1)'
    );
    $stmt->execute([
        ':cedula' => $d['cedula'],
        ':nombre' => $d['nombre'],
        ':correo' => $d['correo'],
        ':hash'   => password_hash($d['password'], PASSWORD_DEFAULT),
        ':rol'    => $idRol,
    ]);
    return (int) db()->lastInsertId();
}

/** Actualiza datos personales; la contraseña solo cambia si se envió una nueva (RF004). */
function actualizar_usuario(int $id, array $d): void
{
    $sql = 'UPDATE usuarios SET cedula = :cedula, nombre = :nombre, correo = :correo';
    $params = [':cedula' => $d['cedula'], ':nombre' => $d['nombre'], ':correo' => $d['correo'], ':id' => $id];
    if ($d['password'] !== '') {
        $sql .= ', password_hash = :hash';
        $params[':hash'] = password_hash($d['password'], PASSWORD_DEFAULT);
    }
    $stmt = db()->prepare($sql . ' WHERE id_usuario = :id');
    $stmt->execute($params);
}

/** Activa o desactiva una cuenta sin eliminar su información (RF005). */
function cambiar_estado_usuario(int $id, bool $activo): void
{
    $stmt = db()->prepare('UPDATE usuarios SET activo = :a WHERE id_usuario = :id');
    $stmt->execute([':a' => $activo ? 1 : 0, ':id' => $id]);
}
