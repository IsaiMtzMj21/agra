<?php
require_once __DIR__ . '/../phps/funciones.php';

iniciar_sesion_segura();

if (empty($_SESSION['id_usuario'])) {
    header('Location: login.html');
    exit;
}

require_once __DIR__ . '/../phps/conexion.php';
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');

$idUsuario = (int)$_SESSION['id_usuario'];

try {
    $stmt = $pdo->prepare('
        SELECT u.id_usuario, u.nombre_completo, u.correo, u.estado_cuenta, r.nombre_rol
        FROM usuarios u
        JOIN roles r ON u.id_rol = r.id_rol
        WHERE u.id_usuario = :id LIMIT 1
    ');
    $stmt->execute([':id' => $idUsuario]);
    $usuario = $stmt->fetch();

    if (!$usuario) {
        header('Location: login.html');
        exit;
    }
} catch (PDOException $e) {
    error_log('AGRA administrar-cuenta: ' . $e->getMessage());
    die('Error al cargar datos de la cuenta.');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AGRA | Administrar Cuenta</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700&family=Noto+Sans:wght@700&family=Ubuntu:wght@400;500&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="../css/home.css?v=10">
  <link rel="stylesheet" href="../css/administrar-cuenta.css">
  <script src="../js/menus.js?v=10" defer></script>
  <script src="../js/administrar-cuenta.js" defer></script>
</head>
<body class="pagina-cuenta">

  <?php require __DIR__ . '/../phps/barra.php'; ?>

  <main class="cuenta-contenedor">
    <div class="cuenta-cabecera">
      <h1>Administrar Cuenta</h1>
      <p>Gestiona tus datos personales, información de acceso y seguridad de tu cuenta.</p>
    </div>

    <div class="cuenta-grid">
      <!-- Columna izquierda: Foto y resumen -->
      <aside class="tarjeta-cuenta foto-seccion">
        <div class="foto-avatar-wrapper">
          <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 22c0-4.6 3.6-7.5 8-7.5s8 2.9 8 7.5z"/></svg>
        </div>

        <button type="button" class="foto-btn-cambiar" id="btn-cambiar-foto" title="Función en desarrollo">
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
          <span>Cambiar foto</span>
        </button>
        <span class="foto-aviso-proximamente">Próximamente disponible</span>

        <div class="resumen-usuario">
          <p><span>Rol actual:</span> <strong><?= e($usuario['nombre_rol']) ?></strong></p>
          <p><span>Estado:</span> <span class="badge-verificado">● Cuenta Activa</span></p>
          <p><span>ID de usuario:</span> <strong>#<?= (int)$usuario['id_usuario'] ?></strong></p>
        </div>
      </aside>

      <!-- Columna derecha: Edición de nombre y Cambio de contraseña -->
      <div class="cuenta-columna-derecha">
        
        <!-- Formulario 1: Datos Personales (Editar Nombre) -->
        <section class="tarjeta-cuenta" aria-labelledby="titulo-datos">
          <h2 class="tarjeta-cuenta__titulo" id="titulo-datos">Datos Personales</h2>
          
          <div id="alerta-nombre" class="alerta-cuenta" hidden></div>

          <form id="form-nombre">
            <div class="form-fila">
              <label for="campo-nombre">Nombre completo</label>
              <input type="text" id="campo-nombre" name="nombre" value="<?= e($usuario['nombre_completo']) ?>" minlength="3" maxlength="150" required>
            </div>

            <div class="form-fila">
              <label for="campo-correo">Correo electrónico</label>
              <input type="email" id="campo-correo" value="<?= e($usuario['correo']) ?>" disabled>
              <span class="form-nota">El correo es tu identificador único de cuenta y no se puede modificar directamente.</span>
            </div>

            <button type="submit" class="btn-guardar" id="btn-guardar-nombre">Guardar cambios</button>
          </form>
        </section>

        <!-- Formulario 2: Seguridad y Cambio de Contraseña -->
        <section class="tarjeta-cuenta" aria-labelledby="titulo-seguridad">
          <h2 class="tarjeta-cuenta__titulo" id="titulo-seguridad">Cambiar Contraseña</h2>

          <div id="alerta-pass" class="alerta-cuenta" hidden></div>

          <form id="form-password">
            <div class="form-fila">
              <label for="password-actual">Contraseña actual</label>
              <input type="password" id="password-actual" name="password_actual" placeholder="Ingresa tu contraseña actual" autocomplete="current-password" required>
              <span class="form-nota">Por motivos de seguridad, requerimos confirmar tu contraseña actual.</span>
            </div>

            <div class="form-fila">
              <label for="password-nueva">Nueva contraseña</label>
              <input type="password" id="password-nueva" name="password_nueva" minlength="8" maxlength="72" placeholder="Mínimo 8 caracteres" autocomplete="new-password" required>
            </div>

            <div class="form-fila">
              <label for="password-confirm">Confirmar nueva contraseña</label>
              <input type="password" id="password-confirm" name="password_confirm" placeholder="Repite la nueva contraseña" autocomplete="new-password" required>
            </div>

            <button type="submit" class="btn-guardar" id="btn-guardar-pass">Actualizar contraseña</button>
          </form>
        </section>

      </div>
    </div>
  </main>

</body>
</html>

