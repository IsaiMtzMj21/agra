<?php
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/funciones.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder('error', 'Método no permitido.', [], 405);
}

$token      = trim($_POST['token'] ?? '');
$codigo     = trim($_POST['codigo'] ?? '');
$contrasena = $_POST['contrasena'] ?? '';
$confirmar  = $_POST['confirmar'] ?? '';

if (empty($token) || empty($codigo)) {
    responder('error', 'Faltan parámetros de verificación.', [], 400);
}

if (strlen($contrasena) < 8 || strlen($contrasena) > 72) {
    responder('error', 'La contraseña debe tener entre 8 y 72 caracteres.', [], 400);
}

if ($contrasena !== $confirmar) {
    responder('error', 'Las contraseñas no coinciden.', [], 400);
}

try {
    $stmt = $pdo->prepare('
        SELECT r.id, r.id_usuario, r.codigo, r.expira, r.usado, u.nombre_completo, u.id_rol, u.estado_cuenta
        FROM recuperacion_contrasena r
        JOIN usuarios u ON r.id_usuario = u.id_usuario
        WHERE r.token = :token LIMIT 1
    ');
    $stmt->execute([':token' => $token]);
    $registro = $stmt->fetch();

    if (!$registro || (int)$registro['usado'] === 1 || strtotime($registro['expira']) < time() || $registro['codigo'] !== $codigo) {
        responder('error', 'La sesión de recuperación no es válida o expiró.', [], 400);
    }

    if (!(int)$registro['estado_cuenta']) {
        responder('error', 'Esta cuenta está desactivada.', [], 403);
    }

    // Actualizar contraseña del usuario
    $hash = password_hash($contrasena, PASSWORD_BCRYPT);
    $stmtUpdUser = $pdo->prepare('UPDATE usuarios SET password_hash = :hash WHERE id_usuario = :id');
    $stmtUpdUser->execute([
        ':hash' => $hash,
        ':id'   => $registro['id_usuario']
    ]);

    // Marcar token como usado
    $stmtUpdTok = $pdo->prepare('UPDATE recuperacion_contrasena SET usado = 1 WHERE id = :id');
    $stmtUpdTok->execute([':id' => $registro['id']]);

    // Iniciar sesión automáticamente
    iniciar_sesion_segura();
    session_regenerate_id(true);
    $_SESSION['id_usuario'] = (int)$registro['id_usuario'];
    $_SESSION['id_rol']     = (int)$registro['id_rol'];
    $_SESSION['nombre']     = $registro['nombre_completo'];

    responder('ok', 'Contraseña actualizada correctamente.', [
        'redirect' => 'home.php'
    ]);

} catch (PDOException $e) {
    error_log('AGRA cambiar_contrasena_recuperacion: ' . $e->getMessage());
    responder('error', 'Error interno al actualizar la contraseña.', [], 500);
}

