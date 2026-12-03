<?php
require_once __DIR__ . '/../phps/funciones.php';

iniciar_sesion_segura();

// Sin sesión iniciada no se puede ver esta página
if (empty($_SESSION['id_usuario'])) {
    header('Location: login.html');
    exit;
}

require_once __DIR__ . '/../phps/conexion.php';   // Crea $pdo (y envía cabeceras JSON)
require_once __DIR__ . '/../phps/roles_lib.php';
header('Content-Type: text/html; charset=UTF-8');   // Esta página sí es HTML
header('Cache-Control: no-store');

// Solo el rol Administrador puede administrar roles
$esAdministrador = false;
try {
    $esAdministrador = es_administrador($pdo, (int) $_SESSION['id_usuario']);
} catch (PDOException $e) {
    error_log('AGRA administrar-roles: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AGRA | Administrar roles</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700&family=Noto+Sans:wght@400;700&family=Ubuntu:wght@400;500&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="../css/home.css?v=10">             <!-- variables, fuentes y fondo (.escenario) -->
  <link rel="stylesheet" href="../css/registro-huerto.css">  <!-- encabezado, tarjeta y botones compartidos -->
  <link rel="stylesheet" href="../css/administrar-roles.css">

  <?php if ($esAdministrador): ?>
  <script src="../js/administrar-roles.js" defer></script>
  <?php endif; ?>
</head>
<body>

  <div class="escenario">

    <header class="encabezado">
      <a class="encabezado__logo" href="home.php" aria-label="AGRA, ir al inicio">
        <img src="../img/logo-agra-text.png" alt="">
      </a>
      <h1>Administrar roles</h1>
      <a class="boton-volver" href="home.php" aria-label="Regresar al inicio">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>
        <span>Regresar</span>
      </a>
    </header>

    <main class="registro">
<?php if (!$esAdministrador): ?>
      <section class="tarjeta roles-tablero" aria-labelledby="titulo-restringido">
        <h2 class="bloque__titulo" id="titulo-restringido">Sección solo para administradores</h2>
        <p class="bloque__nota">Tu rol actual no permite administrar roles. Aquí el Administrador acepta a quienes quieren unirse a sus huertos y define el rol de sus trabajadores.</p>
        <a class="boton boton--verde boton--enlace" href="home.php">Volver al inicio</a>
      </section>
<?php else: ?>
      <section class="tarjeta roles-tablero" id="roles"
               aria-label="Administración de roles de tus trabajadores"
               data-url-datos="../phps/get_trabajadores.php"
               data-url-solicitud="../phps/post_responder_solicitud.php"
               data-url-rol="../phps/post_rol_trabajador.php">

        <p class="mensaje" id="mensaje" role="alert" hidden></p>

        <!-- Quién quiere registrarse en mis huertos -->
        <section class="bloque" aria-labelledby="titulo-solicitudes">
          <h2 class="bloque__titulo" id="titulo-solicitudes">
            Solicitudes de registro <span class="contador" id="contador-solicitudes" hidden></span>
          </h2>
          <p class="bloque__nota">Personas que quieren registrarse en tus huertos. Al aceptarlas, quien sea Invitado pasa a Jornalero.</p>
          <ul class="personas" id="lista-solicitudes"></ul>
          <p class="vacio" id="vacio-solicitudes" hidden>No hay solicitudes pendientes.</p>
        </section>

        <!-- Empleados ya registrados y su rol -->
        <section class="bloque" aria-labelledby="titulo-empleados">
          <h2 class="bloque__titulo" id="titulo-empleados">
            Empleados registrados <span class="contador" id="contador-empleados" hidden></span>
          </h2>
          <p class="bloque__nota">Cambia el rol de tus trabajadores con la lista desplegable.</p>
          <ul class="personas" id="lista-empleados"></ul>
          <p class="vacio" id="vacio-empleados" hidden>Aún no tienes empleados registrados.</p>
        </section>

        <p class="cargando" id="cargando" role="status">Cargando…</p>
      </section>
<?php endif; ?>
    </main>

<?php if ($esAdministrador): ?>
    <!-- Confirmación genérica (rechazar solicitud, cambiar rol) -->
    <dialog class="dialogo" id="dialogo-confirmar" aria-labelledby="confirmar-titulo">
      <h2 class="dialogo__titulo" id="confirmar-titulo"></h2>
      <p class="dialogo__texto" id="confirmar-texto"></p>
      <div class="dialogo__botones">
        <button type="button" class="boton boton--claro" id="confirmar-no">No</button>
        <button type="button" class="boton boton--verde" id="confirmar-si">Sí</button>
      </div>
    </dialog>
<?php endif; ?>

  </div>

</body>
</html>

