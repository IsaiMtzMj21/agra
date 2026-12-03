<?php
// paginas/mis_cultivos.php
// Pantalla 2: lista "Mis Cultivos" con filtros, flechas de detalle y botón +.
// Recibe ?id=<cultivo> para resaltar el cultivo elegido en la tabla anterior.
require_once __DIR__ . '/../phps/funciones.php';

iniciar_sesion_segura();

// Sin sesión iniciada no se puede ver esta página
if (empty($_SESSION['id_usuario'])) {
    header('Location: login.html');
    exit;
}

require_once __DIR__ . '/../phps/conexion.php';   // Crea $pdo (y envía cabeceras JSON)
header('Content-Type: text/html; charset=UTF-8');   // Esta página sí es HTML
header('Cache-Control: no-store');
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AGRA | Mis cultivos</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700&family=Noto+Sans:wght@400;700&family=Ubuntu:wght@400;500&display=swap" rel="stylesheet">

  <!-- Mapa: Leaflet + OpenStreetMap / Esri (sin clave de API) -->
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">

  <link rel="stylesheet" href="../css/home.css">      <!-- barra superior y variables -->
  <link rel="stylesheet" href="../css/cultivos.css">

  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
          integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin="" defer></script>
  <script src="../js/menus.js" defer></script>
  <script src="../js/cultivos.js" defer></script>
</head>
<body>

  <?php require __DIR__ . '/../phps/barra.php'; ?>

  <main class="cultivos">

    <section class="cultivos__mapa" aria-label="Mapa de huertos y cultivos">
      <div id="mapa"></div>
      <p class="mapa__aviso" id="aviso-mapa" role="status" hidden></p>
    </section>

    <aside class="cultivos__panel" aria-labelledby="titulo-cultivos">
      <header class="lista-cab">
        <div class="lista-cab__titulo">
          <h1 id="titulo-cultivos">Mis Cultivos</h1>
          <span class="lista-cab__filtro" id="filtro-actual">Todos</span>
        </div>
        <div class="filtros" role="group" aria-label="Filtrar cultivos por estado">
          <button type="button" data-filtro="todos" aria-pressed="true">Todos</button>
          <button type="button" data-filtro="crecimiento" aria-pressed="false">En crecimiento</button>
          <button type="button" data-filtro="recolectar" aria-pressed="false">Por recolectar</button>
        </div>
      </header>

      <ul class="lista" id="lista-cultivos"></ul>
      <p class="lista__mensaje" id="mensaje-lista" role="status" data-url="../phps/get_mis_cultivos.php">Cargando cultivos…</p>

      <div class="lista-pie">
        <a class="boton-mas" href="registrar-huerto.php?desde=cultivos" aria-label="Registrar un huerto">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
        </a>
      </div>
    </aside>

  </main>

</body>
</html>