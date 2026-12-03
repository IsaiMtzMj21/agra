<?php
require_once __DIR__ . '/../phps/funciones.php';
iniciar_sesion_segura();
if (empty($_SESSION['id_usuario'])) { header('Location: login.html'); exit; }
require_once __DIR__ . '/../phps/conexion.php';
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AGRA | Explorar Huertos</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700&family=Noto+Sans:wght@400;700&family=Ubuntu:wght@400;500&display=swap" rel="stylesheet">

  <!-- Leaflet CSS -->
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">

  <link rel="stylesheet" href="../css/home.css?v=10">
  <link rel="stylesheet" href="../css/cultivos.css">
  <link rel="stylesheet" href="../css/explorar-huertos.css?v=3">

  <!-- Leaflet JS -->
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
          integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin="" defer></script>
  <script src="../js/menus.js?v=10" defer></script>
  <script src="../js/explorar-huertos.js?v=3" defer></script>
</head>
<body>

  <?php require __DIR__ . '/../phps/barra.php'; ?>

  <main class="cultivos" id="app-explorar">

    <!-- Panel mapa -->
    <section class="cultivos__mapa" aria-label="Mapa de huertos en la región">
      <div id="mapa"></div>
      <!-- Controles sobre el mapa -->
      <div class="mapa__controles">
        <button type="button" class="mapa__btn-ubicacion" id="btn-mi-ubicacion" title="Usar mi ubicación">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/><circle cx="12" cy="12" r="8" stroke-dasharray="2 2"/></svg>
          <span>Mi ubicación</span>
        </button>
      </div>
      <p class="mapa__aviso" id="aviso-mapa" role="status" hidden></p>
    </section>

    <!-- Panel lista de huertos -->
    <aside class="cultivos__panel" aria-labelledby="titulo-huertos">
      <header class="lista-cab">
        <div class="lista-cab__titulo">
          <h1 id="titulo-huertos">Huertos en la región</h1>
        </div>
        <!-- Búsqueda -->
        <div class="explorar__busqueda">
          <input type="search" id="buscar-huerto" placeholder="Buscar cultivo o huerto…" autocomplete="off" aria-label="Buscar huerto o cultivo">
        </div>
        <!-- Filtros por tipo de huerto -->
        <div class="filtros" role="group" aria-label="Filtrar por tipo">
          <button type="button" data-filtro="todos" aria-pressed="true">Todos</button>
          <button type="button" data-filtro="disponible" aria-pressed="false">Con cosecha</button>
          <button type="button" data-filtro="comercial" aria-pressed="false">Comercial</button>
        </div>

        <!-- Filtro rápido por cultivo / hortaliza específica -->
        <div class="explorar__filtro-cultivos" id="contenedor-filtro-cultivos">
          <label for="select-filtro-cultivo" class="filtro-cultivo-label">Filtrar por cultivo:</label>
          <select id="select-filtro-cultivo" aria-label="Filtrar por cultivo o verdura">
            <option value="">🌱 Todos los cultivos / verduras</option>
          </select>
        </div>
      </header>

      <ul class="lista" id="lista-huertos" data-url="../phps/get_huertos_region.php"></ul>
      <p class="lista__mensaje" id="mensaje-lista" role="status">Cargando huertos…</p>
    </aside>

  </main>

  <!-- Modal detalle del huerto/cultivo -->
  <dialog class="dialogo-detalle" id="dialogo-detalle" aria-labelledby="detalle-titulo">
    <div class="dialogo-detalle__contenido">
      <button class="dialogo-detalle__cerrar" id="btn-cerrar-detalle" aria-label="Cerrar">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"/></svg>
      </button>
      <div id="detalle-contenido"><!-- Se llena con JS --></div>
    </div>
  </dialog>

  <!-- Modal para apartar / reservar cosecha -->
  <dialog class="dialogo-modal-apartar" id="dialogo-apartar" aria-labelledby="apartar-titulo">
    <div class="dialogo-modal-apartar__caja">
      <header class="dialogo-modal-apartar__cab">
        <h2 id="apartar-titulo">Apartar Cosecha</h2>
        <button type="button" class="dialogo-modal-apartar__cerrar" id="btn-cerrar-apartar" aria-label="Cerrar">
          <svg viewBox="0 0 24 24" width="18" height="18" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round"><path d="M18 6L6 18M6 6l12 12"/></svg>
        </button>
      </header>

      <form id="form-apartar" class="form-apartar">
        <input type="hidden" id="apartar-id-cosecha" name="id_cosecha">

        <div class="apartar-resumen" id="apartar-resumen-cultivo">
          <!-- Detalles de la cosecha que está apartando -->
        </div>

        <div id="alerta-apartado" class="alerta-apartado" hidden></div>

        <div class="campo-apartar">
          <label for="apartar-cantidad">Cantidad a apartar (<span id="apartar-unidad-label"></span>):</label>
          <input type="number" id="apartar-cantidad" name="cantidad" min="1" step="any" placeholder="Ej. 5" required>
          <span class="nota-disponible">Disponibilidad máxima: <strong id="apartar-max-label"></strong></span>
        </div>

        <div class="campo-apartar">
          <label for="apartar-nombre">Tu nombre completo:</label>
          <input type="text" id="apartar-nombre" name="nombre_contacto" value="<?= e($_SESSION['nombre'] ?? '') ?>" required>
        </div>

        <div class="campo-apartar">
          <label for="apartar-telefono">Teléfono / WhatsApp de contacto:</label>
          <input type="tel" id="apartar-telefono" name="telefono_contacto" placeholder="Ej. 7721234567" required>
          <span class="nota-disponible">El productor del huerto te contactará por este medio para coordinar entrega o recogida.</span>
        </div>

        <div class="campo-apartar">
          <label for="apartar-notas">Notas o indicaciones adicionales (opcional):</label>
          <textarea id="apartar-notas" name="notas_entrega" rows="2" placeholder="Ej. Paso a recoger el sábado por la mañana"></textarea>
        </div>

        <div class="apartar-botones">
          <button type="button" class="btn-cancelar-apartar" id="btn-cancelar-apartar">Cancelar</button>
          <button type="submit" class="btn-confirmar-apartar" id="btn-confirmar-apartar">Confirmar Apartado</button>
        </div>
      </form>
    </div>
  </dialog>

</body>
</html>



