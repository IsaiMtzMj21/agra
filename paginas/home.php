<?php
require_once __DIR__ . '/../phps/funciones.php';

iniciar_sesion_segura();

// Sin sesión iniciada no se puede ver esta página
if (empty($_SESSION['id_usuario'])) {
  header('Location: login.html');
  exit;
}

require_once __DIR__ . '/../phps/conexion.php';   // Crea $pdo (y envía cabeceras JSON)
header('Content-Type: text/html; charset=UTF-8');   // Esta página sí es HTML
header('Cache-Control: no-store');   // Evita que "atrás" muestre la página tras cerrar sesión

$nombre = e($_SESSION['nombre']);

// Detectar rol del usuario para mostrar opciones adecuadas
try {
  $stmtRol = $pdo->prepare('SELECT id_rol FROM usuarios WHERE id_usuario = :id');
  $stmtRol->execute([':id' => $_SESSION['id_usuario']]);
  $idRolUsuario = (int) $stmtRol->fetchColumn();
} catch (PDOException $e) {
  $idRolUsuario = 0;
}
$esInvitado = ($idRolUsuario === 7);

?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AGRA | Inicio</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700&family=Noto+Sans:wght@700&family=Ubuntu:wght@500&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="../css/home.css?v=10">
  <script src="../js/menus.js?v=10" defer></script>
</head>

<body>

  <?php require __DIR__ . '/../phps/barra.php'; ?>

  <div class="escenario">
    <main>
      <section class="hero">
        <h1>Bienvenido a AGRA,<br><span class="hero__usuario"><?= $nombre ?></span></h1>
        <p>¿Qué desea realizar?</p>
      </section>

      <nav class="opciones" aria-label="Acciones principales">
        <ul>
          <?php if ($idRolUsuario === 6): ?>
            <li>
              <a href="administrar-roles.php">
                <img src="../img/iconos/icono-roles.png" alt="">
                <span>Administrar roles</span>
              </a>
            </li>
          <?php endif; ?>

          <?php if (!$esInvitado): ?>
            <li>
              <a href="registrar-huerto.php?desde=home">
                <img src="../img/iconos/icono-huerto.png" alt="">
                <span>Registrar un nuevo huerto</span>
              </a>
            </li>
            <li>
              <a href="cultivos.php">
                <img src="../img/iconos/icono-cultivo.png" alt="">
                <span>Administrar cultivos</span>
              </a>
            </li>
            <li>
              <a href="pedidos.php">
                <img src="../img/iconos/icono-pedidos.svg" alt="Gestionar pedidos">
                <span>Gestionar pedidos</span>
              </a>
            </li>
          <?php endif; ?>
          <li>
            <a href="explorar-huertos.php">
              <img src="../img/iconos/icono-explorar.svg" alt="">
              <span>Explorar Huertos</span>
            </a>
          </li>
        </ul>
      </nav>

      <!-- Recuadro informativo sobre sustentabilidad -->
      <section class="banner-sustentable" aria-label="Desarrollo sustentable en Mixquiahuala">
        <div class="banner-sustentable__contenedor">
          <div class="banner-sustentable__texto">
            <span class="banner-sustentable__tag">🌱 </span>
            <h2 class="banner-sustentable__titulo">Del huerto a tu mesa</h2>
            <p class="banner-sustentable__parrafo">
              Con <strong>AGRA</strong>, ningún excedente agrícola de Mixquiahuala se pierde. Nuestra plataforma geolocaliza los huertos familiares del municipio y optimiza la logística de recolección para distribuir verduras y hortalizas frescas y ricas en nutrientes de manera directa, y sin intermediarios.
            </p>
          </div>
          <div class="banner-sustentable__media">
            <img src="../img/mixq.jpg" alt="Huerto sustentable en Mixquiahuala">
            <span class="banner-sustentable__pie-foto">100% Fresco y Local</span>
          </div>
        </div>
      </section>
    </main>

    <footer class="pie">
      <a href="informacion-legal.html">Información legal</a>
    </footer>
  </div>

</body>

</html>

