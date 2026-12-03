<?php
require_once __DIR__ . '/conexion.php';   // Crea $pdo y envía las cabeceras JSON
require_once __DIR__ . '/funciones.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder('error', 'Método no permitido.', [], 405);
}

$correo     = trim($_POST['correo'] ?? '');
$contrasena = $_POST['contrasena'] ?? '';

if ($correo === '' || $contrasena === '') {
    responder('error', 'Escribe tu correo y tu contraseña.', [], 400);
}

try {
    $stmt = $pdo->prepare(
        'SELECT id_usuario, id_rol, nombre_completo, password_hash, estado_cuenta
         FROM usuarios WHERE correo = :correo LIMIT 1'
    );
    $stmt->execute([':correo' => $correo]);
    $fila = $stmt->fetch();
} catch (PDOException $e) {
    error_log('AGRA login: ' . $e->getMessage());   // Causa real, visible en el log de Apache
    responder('error', 'No se pudo completar la solicitud. Intenta más tarde.', [], 500);
}

// Mismo mensaje si falla el correo o la contraseña, para no revelar cuál existe
if (!$fila || !password_verify($contrasena, $fila['password_hash'])) {
    responder('error', 'Correo o contraseña incorrectos.', [], 401);
}

// estado_cuenta: 1 = activa, 0 = desactivada
if (!(int) $fila['estado_cuenta']) {
    responder('error', 'Tu cuenta está desactivada. Contacta al administrador.', [], 403);
}

iniciar_sesion_segura();
session_regenerate_id(true);
$_SESSION['id_usuario'] = (int) $fila['id_usuario'];
$_SESSION['id_rol']     = (int) $fila['id_rol'];
$_SESSION['nombre']     = $fila['nombre_completo'];

responder('ok', 'Bienvenido.', ['redirect' => 'home.php']);
