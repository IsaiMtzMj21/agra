<?php
require_once __DIR__ . '/../phps/funciones.php';

iniciar_sesion_segura();

// Sin sesión iniciada no se puede ver esta página
if (empty($_SESSION['id_usuario'])) {
    header('Location: login.html');
    exit;
}

// Cultivo que se abrió desde la flecha de "Mis cultivos" (?cultivo=ID)
$idCultivo = filter_input(INPUT_GET, 'cultivo', FILTER_VALIDATE_INT);
if (!$idCultivo || $idCultivo < 1) {
    header('Location: cultivos.php');
    exit;
}

header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AGRA | Predicción de cosecha</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700&family=Noto+Sans:wght@400;700&family=Ubuntu:wght@400;500&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="../css/home.css">             <!-- variables, fuentes y fondo (.escenario) -->
  <link rel="stylesheet" href="../css/registro-huerto.css">  <!-- encabezado, tarjeta y botones compartidos -->
  <link rel="stylesheet" href="../css/prediccion.css">

  <script src="../js/prediccion.js" defer></script>
</head>
<body>

  <div class="escenario">

    <header class="encabezado">
      <a class="encabezado__logo" href="home.php" aria-label="AGRA, ir al inicio">
        <img src="../img/logo-agra-text.png" alt="">
      </a>
      <h1>Predicción de cosecha e inventario</h1>
      <a class="boton-volver" href="cultivos.php" aria-label="Regresar a mis cultivos">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>
        <span>Regresar</span>
      </a>
    </header>

    <main class="registro">
      <section class="tarjeta tablero" id="prediccion"
               data-id="<?= (int) $idCultivo ?>"
               data-url-datos="../phps/get_prediccion.php"
               data-url-accion="../phps/post_accion_cultivo.php"
               data-url-recoleccion="../phps/post_confirmar_recoleccion.php"
               data-url-mapa="cultivos.php"
               aria-labelledby="resumen-nombre">

        <div class="resumen" id="resumen">
          <h2 class="resumen__nombre" id="resumen-nombre">Cargando cultivo…</h2>
        </div>

        <div id="contenido" hidden>
          <p class="tablero__subtitulo" id="subtitulo-botones">Confirma las acciones que ya se realizaron</p>
          <div class="botones-accion" role="group" aria-labelledby="subtitulo-botones">
            <button type="button" class="boton-accion" data-accion="Cuidado">Cuidado</button>
            <button type="button" class="boton-accion" data-accion="Fumigado">Fumigado</button>
            <button type="button" class="boton-accion" data-accion="Cosechado">Cosechado</button>
          </div>

          <ol class="etapas" id="etapas" aria-label="Calendario aproximado del cultivo"></ol>
          <p class="tablero__nota">Las fechas son aproximadas y se calculan a partir de la fecha de siembra.</p>
        </div>

        <p class="mensaje" id="mensaje" role="alert" hidden></p>
      </section>
    </main>

    <!-- Confirmar una acción (Cuidado, Fumigado, Cosechado) -->
    <dialog class="dialogo" id="dialogo-accion" aria-labelledby="accion-titulo">
      <h2 class="dialogo__titulo" id="accion-titulo"></h2>
      <p class="dialogo__texto" id="accion-pregunta"></p>
      <ul class="dialogo__lista" id="accion-pendientes"></ul>
      <div class="dialogo__botones">
        <button type="button" class="boton boton--claro" id="accion-no">No</button>
        <button type="button" class="boton boton--verde" id="accion-si">Sí</button>
      </div>
    </dialog>

    <!-- Confirmar la recolección (elimina el cultivo) -->
    <dialog class="dialogo" id="dialogo-recoleccion" aria-labelledby="recoleccion-titulo">
      <h2 class="dialogo__titulo" id="recoleccion-titulo">Confirmar recolección</h2>
      <p class="dialogo__texto" id="recoleccion-pregunta"></p>
      <ul class="dialogo__lista">
        <li>Sembrado</li>
        <li>Mantenimiento y cuidado</li>
        <li>Fumigación</li>
        <li>Cosechado</li>
        <li>Limpieza del terreno</li>
      </ul>
      <p class="mensaje" id="recoleccion-error" role="alert" hidden></p>
      <div class="dialogo__botones">
        <button type="button" class="boton boton--claro" id="recoleccion-no">No</button>
        <button type="button" class="boton boton--verde" id="recoleccion-si">Sí</button>
      </div>
    </dialog>

    <!-- Aviso final: al aceptar se vuelve al mapa -->
    <dialog class="dialogo" id="dialogo-listo" aria-labelledby="listo-titulo">
      <h2 class="dialogo__titulo" id="listo-titulo">Se ha confirmado la recolección</h2>
      <p class="dialogo__texto">El cultivo se eliminó de tus registros y del mapa.</p>
      <div class="dialogo__botones">
        <button type="button" class="boton boton--verde" id="listo-aceptar">Aceptar</button>
      </div>
    </dialog>

  </div>

</body>
</html>