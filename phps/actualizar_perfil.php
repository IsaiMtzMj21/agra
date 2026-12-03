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

$idUsuario = (int)$_SESSION['id_usuario'];
$nombre    = trim($_POST['nombre'] ?? '');

if (empty($nombre) || mb_strlen($nombre) < 3 || mb_strlen($nombre) > 150) {
    responder('error', 'El nombre debe tener entre 3 y 150 caracteres.', [], 400);
}

try {
    $stmt = $pdo->prepare('UPDATE usuarios SET nombre_completo = :nombre WHERE id_usuario = :id');
    $stmt->execute([
        ':nombre' => $nombre,
        ':id'     => $idUsuario
    ]);

    // Actualizar nombre en la sesión
    $_SESSION['nombre'] = $nombre;

    responder('ok', 'Nombre actualizado correctamente.', [
        'nombre' => $nombre
    ]);

} catch (PDOException $e) {
    error_log('AGRA actualizar_perfil: ' . $e->getMessage());
    responder('error', 'Error interno al actualizar datos.', [], 500);
}

