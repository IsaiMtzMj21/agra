<?php
require_once __DIR__ . '/conexion.php';   // Crea $pdo y envía las cabeceras JSON
require_once __DIR__ . '/funciones.php';

// Nombre del rol que recibe todo usuario nuevo (debe existir en la tabla roles; se crea con agra_roles.sql).
// Un administrador lo cambia a Jornalero al aceptar su solicitud en "Administrar roles".
const ROL_POR_DEFECTO = 'Invitado';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder('error', 'Método no permitido.', [], 405);
}

$nombre     = trim($_POST['nombre'] ?? '');
$correo     = trim($_POST['correo'] ?? '');
$tipoCuenta = trim($_POST['tipo_cuenta'] ?? 'Invitado');
$contrasena = $_POST['contrasena'] ?? '';
$confirmar  = $_POST['confirmar'] ?? '';
$terminos   = isset($_POST['terminos']);

// Validaciones del lado del servidor (las del navegador no bastan)
if ($nombre === '' || mb_strlen($nombre) > 150) {
    responder('error', 'El nombre completo es obligatorio (máximo 150 caracteres).', [], 422);
}
if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || mb_strlen($correo) > 100) {
    responder('error', 'Escribe un correo electrónico válido.', [], 422);
}
if (mb_strlen($contrasena) < 8 || strlen($contrasena) > 72) {
    responder('error', 'La contraseña debe tener entre 8 y 72 caracteres.', [], 422);
}
if ($contrasena !== $confirmar) {
    responder('error', 'Las contraseñas no coinciden.', [], 422);
}
if (!$terminos) {
    responder('error', 'Debes aceptar los Términos y Condiciones.', [], 422);
}

try {
    // Definir qué rol público asignar (Invitado o Jornalero)
    // El rol de Administrador nunca se puede auto-asignar por registro público
    $rolAAsignar = ($tipoCuenta === 'Trabajador') ? 'Jornalero' : 'Invitado';

    $buscarRol = $pdo->prepare('SELECT id_rol FROM roles WHERE nombre_rol = :nombre LIMIT 1');
    $buscarRol->execute([':nombre' => $rolAAsignar]);
    $idRol = $buscarRol->fetchColumn();
    if ($idRol === false) {
        // Respaldo de seguridad al rol por defecto si no lo encuentra
        $buscarRol->execute([':nombre' => ROL_POR_DEFECTO]);
        $idRol = $buscarRol->fetchColumn();
    }
    $idRol = (int) $idRol;

    // ¿Ya existe el correo?
    $existe = $pdo->prepare('SELECT 1 FROM usuarios WHERE correo = :correo LIMIT 1');
    $existe->execute([':correo' => $correo]);
    if ($existe->fetch()) {
        responder('error', 'Ese correo ya está registrado.', [], 409);
    }

    // La contraseña se guarda cifrada, nunca en texto plano
    $insertar = $pdo->prepare(
        'INSERT INTO usuarios (id_rol, nombre_completo, correo, password_hash)
         VALUES (:rol, :nombre, :correo, :hash)'
    );
    $insertar->execute([
        ':rol'    => $idRol,
        ':nombre' => $nombre,
        ':correo' => $correo,
        ':hash'   => password_hash($contrasena, PASSWORD_DEFAULT),
    ]);
    $id = (int) $pdo->lastInsertId();
} catch (PDOException $e) {
    if ((int) ($e->errorInfo[1] ?? 0) === 1062) {   // Correo duplicado detectado por la base de datos
        responder('error', 'Ese correo ya está registrado.', [], 409);
    }
    error_log('AGRA registro: ' . $e->getMessage());   // Causa real, visible en el log de Apache
    responder('error', 'No se pudo completar el registro. Intenta más tarde.', [], 500);
}

// Tras registrarse, el usuario entra directo a su home
iniciar_sesion_segura();
session_regenerate_id(true);
$_SESSION['id_usuario'] = $id;
$_SESSION['id_rol']     = $idRol;
$_SESSION['nombre']     = $nombre;

responder('ok', 'Cuenta creada correctamente.', ['redirect' => 'home.php']);