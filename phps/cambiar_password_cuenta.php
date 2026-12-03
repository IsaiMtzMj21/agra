<?php
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/funciones.php';

iniciar_sesion_segura();

if (empty($_SESSION['id_usuario'])) {
    responder('error', 'Sesión no válida.', [], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder('error', 'Método no permitido.', [], 405);
}

$idUsuario       = (int)$_SESSION['id_usuario'];
$passwordActual  = $_POST['password_actual'] ?? '';
$passwordNueva   = $_POST['password_nueva'] ?? '';
$passwordConfirm = $_POST['password_confirm'] ?? '';

if (empty($passwordActual) || empty($passwordNueva) || empty($passwordConfirm)) {
    responder('error', 'Por favor llena todos los campos de contraseña.', [], 400);
}

if (strlen($passwordNueva) < 8 || strlen($passwordNueva) > 72) {
    responder('error', 'La nueva contraseña debe tener entre 8 y 72 caracteres.', [], 400);
}

if ($passwordNueva !== $passwordConfirm) {
    responder('error', 'La nueva contraseña y su confirmación no coinciden.', [], 400);
}

try {
    // 1. Obtener hash actual de la base de datos
    $stmt = $pdo->prepare('SELECT password_hash FROM usuarios WHERE id_usuario = :id LIMIT 1');
    $stmt->execute([':id' => $idUsuario]);
    $hashActual = $stmt->fetchColumn();

    if (!$hashActual || !password_verify($passwordActual, $hashActual)) {
        responder('error', 'La contraseña actual que ingresaste es incorrecta.', [], 400);
    }

    if (password_verify($passwordNueva, $hashActual)) {
        responder('error', 'La nueva contraseña debe ser diferente a la actual.', [], 400);
    }

    // 2. Hashear y guardar nueva contraseña
    $nuevoHash = password_hash($passwordNueva, PASSWORD_BCRYPT);
    $stmtUpd = $pdo->prepare('UPDATE usuarios SET password_hash = :hash WHERE id_usuario = :id');
    $stmtUpd->execute([
        ':hash' => $nuevoHash,
        ':id'   => $idUsuario
    ]);

    responder('ok', 'Contraseña cambiada exitosamente.');

} catch (PDOException $e) {
    error_log('AGRA cambiar_password_cuenta: ' . $e->getMessage());
    responder('error', 'Error al procesar el cambio de contraseña.', [], 500);
}

