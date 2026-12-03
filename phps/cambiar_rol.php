<?php
require_once __DIR__ . '/conexion.php';   // Crea $pdo y envía las cabeceras JSON
require_once __DIR__ . '/funciones.php';

// ATENCIÓN: ahora mismo cualquier usuario con sesión puede elegir cualquier rol,
// incluido Administrador. Conviene restringirlo antes de publicar el sitio.

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder('error', 'Método no permitido.', [], 405);
}

iniciar_sesion_segura();
if (empty($_SESSION['id_usuario'])) {
    responder('error', 'Tu sesión expiró. Inicia sesión de nuevo.', [], 401);
}

$idRol = filter_var($_POST['id_rol'] ?? '', FILTER_VALIDATE_INT);
if ($idRol === false) {
    responder('error', 'Rol no válido.', [], 422);
}

try {
    // El rol elegido debe existir en la tabla roles
    $buscar = $pdo->prepare('SELECT nombre_rol FROM roles WHERE id_rol = :id LIMIT 1');
    $buscar->execute([':id' => $idRol]);
    $nombreRol = $buscar->fetchColumn();
    if ($nombreRol === false) {
        responder('error', 'Rol no válido.', [], 422);
    }

    // Rol actual del usuario (para la bitácora)
    $actual = $pdo->prepare('SELECT id_rol FROM usuarios WHERE id_usuario = :id');
    $actual->execute([':id' => $_SESSION['id_usuario']]);
    $rolAnterior = $actual->fetchColumn();
    if ($rolAnterior === false) {
        responder('error', 'Tu sesión expiró. Inicia sesión de nuevo.', [], 401);
    }
    $rolAnterior = (int) $rolAnterior;

    // REGLA DE SEGURIDAD:
    // Nadie puede auto-asignarse el rol de Administrador (id_rol = 6)
    // a menos que ya sea Administrador previamente.
    if ($idRol === 6 && $rolAnterior !== 6) {
        responder('error', 'No tienes permisos para asignarte el rol de Administrador.', [], 403);
    }

    // El cambio y su registro en auditoria se guardan juntos o no se guarda ninguno
    $pdo->beginTransaction();

    $pdo->prepare('UPDATE usuarios SET id_rol = :rol WHERE id_usuario = :id')
        ->execute([':rol' => $idRol, ':id' => $_SESSION['id_usuario']]);

    $pdo->prepare(
        'INSERT INTO auditoria (id_usuario, accion, tabla_afectada, resultado, detalles)
         VALUES (:id, :accion, :tabla, :resultado, :detalles)'
    )->execute([
        ':id'        => $_SESSION['id_usuario'],
        ':accion'    => 'CAMBIO_ROL',
        ':tabla'     => 'usuarios',
        ':resultado' => 'Exitoso',
        ':detalles'  => json_encode(['rol_anterior' => (int) $rolAnterior, 'rol_nuevo' => $idRol]),
    ]);

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('AGRA cambiar_rol: ' . $e->getMessage());   // Causa real, visible en el log de Apache
    responder('error', 'No se pudo cambiar el rol. Intenta más tarde.', [], 500);
}

$_SESSION['id_rol'] = $idRol;
responder('ok', 'Rol actualizado.', ['rol' => $nombreRol]);