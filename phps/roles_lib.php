<?php
// AGRA · Lógica compartida de "Administrar roles".
// La usan administrar-roles.php y los scripts get_trabajadores.php,
// post_responder_solicitud.php y post_rol_trabajador.php.
// Requiere haber cargado antes funciones.php (y conexion.php para $pdo).

const ROL_ADMINISTRADOR = 'Administrador';
const ROL_INVITADO      = 'Invitado';
const ROL_AL_ACEPTAR    = 'Jornalero';   // rol que recibe un Invitado cuando se acepta su solicitud

// Roles que el administrador puede asignar a sus trabajadores (en este orden se muestran)
const ROLES_ASIGNABLES = ['Jornalero', 'Jefe de Campo', 'Ingeniero Agrónomo'];

function id_rol_por_nombre(PDO $pdo, string $nombre): ?int {
    $consulta = $pdo->prepare('SELECT id_rol FROM roles WHERE nombre_rol = :nombre LIMIT 1');
    $consulta->execute([':nombre' => $nombre]);
    $id = $consulta->fetchColumn();
    return $id === false ? null : (int) $id;
}

// Se consulta en la base de datos (no en la sesión) para que un cambio de rol surta efecto de inmediato
function es_administrador(PDO $pdo, int $idUsuario): bool {
    $consulta = $pdo->prepare(
        'SELECT 1 FROM usuarios u JOIN roles r ON r.id_rol = u.id_rol
         WHERE u.id_usuario = :usuario AND r.nombre_rol = :rol'
    );
    $consulta->execute([':usuario' => $idUsuario, ':rol' => ROL_ADMINISTRADOR]);
    return (bool) $consulta->fetchColumn();
}

// [['id_rol' => 3, 'nombre_rol' => 'Jornalero'], ...] solo con los roles asignables que existen
function roles_asignables(PDO $pdo): array {
    $marcas   = implode(',', array_fill(0, count(ROLES_ASIGNABLES), '?'));
    $consulta = $pdo->prepare('SELECT id_rol, nombre_rol FROM roles WHERE nombre_rol IN (' . $marcas . ')');
    $consulta->execute(ROLES_ASIGNABLES);

    $porNombre = [];
    foreach ($consulta->fetchAll() as $fila) {
        $porNombre[$fila['nombre_rol']] = ['id_rol' => (int) $fila['id_rol'], 'nombre_rol' => $fila['nombre_rol']];
    }
    $lista = [];
    foreach (ROLES_ASIGNABLES as $nombre) {
        if (isset($porNombre[$nombre])) {
            $lista[] = $porNombre[$nombre];
        }
    }
    return $lista;
}

// Para los scripts JSON: inicia la sesión y solo deja pasar a un Administrador. Devuelve su id_usuario.
function exigir_administrador(PDO $pdo): int {
    iniciar_sesion_segura();
    if (empty($_SESSION['id_usuario'])) {
        responder('error', 'Tu sesión expiró. Inicia sesión de nuevo.', [], 401);
    }
    $idUsuario = (int) $_SESSION['id_usuario'];

    try {
        $esAdmin = es_administrador($pdo, $idUsuario);
    } catch (PDOException $e) {
        error_log('AGRA roles: ' . $e->getMessage());
        responder('error', 'No se pudo verificar tu rol. Intenta más tarde.', [], 500);
    }
    if (!$esAdmin) {
        responder('error', 'Esta sección es solo para administradores.', [], 403);
    }
    return $idUsuario;
}

// Bitácora (tabla auditoria)
function auditar_roles(PDO $pdo, int $idUsuario, string $accion, string $tabla, array $detalles): void {
    $pdo->prepare(
        'INSERT INTO auditoria (id_usuario, accion, tabla_afectada, resultado, detalles)
         VALUES (:usuario, :accion, :tabla, :resultado, :detalles)'
    )->execute([
        ':usuario'   => $idUsuario,
        ':accion'    => $accion,
        ':tabla'     => $tabla,
        ':resultado' => 'Exitoso',
        ':detalles'  => json_encode($detalles, JSON_UNESCAPED_UNICODE),
    ]);
}

// Mensaje para cuando falta ejecutar agra_roles.sql (tabla inexistente)
function falta_migracion_roles(PDOException $e): bool {
    return $e->getCode() === '42S02';
}
