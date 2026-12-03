<?php
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/funciones.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder('error', 'Método no permitido.', [], 405);
}

$token  = trim($_POST['token'] ?? '');
$codigo = trim($_POST['codigo'] ?? '');

if (empty($token) || empty($codigo)) {
    responder('error', 'Por favor ingresa el código de verificación.', [], 400);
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

    if (!$registro) {
        responder('error', 'Sesión de recuperación inválida o expirada. Solicita un nuevo código.', [], 404);
    }

    if ((int)$registro['usado'] === 1) {
        responder('error', 'Este código ya ha sido utilizado. Solicita uno nuevo.', [], 400);
    }

    if (strtotime($registro['expira']) < time()) {
        responder('error', 'El código ha expirado (límite de 15 minutos). Solicita uno nuevo.', [], 400);
    }

    if ($registro['codigo'] !== $codigo) {
        responder('error', 'El código de verificación es incorrecto.', [], 400);
    }

    // Código verificado exitosamente
    responder('ok', 'Código verificado correctamente.', [
        'token' => $token,
        'nombre' => $registro['nombre_completo']
    ]);

} catch (PDOException $e) {
    error_log('AGRA verificar_codigo: ' . $e->getMessage());
    responder('error', 'Error al verificar el código.', [], 500);
}

