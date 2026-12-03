<?php
require_once __DIR__ . '/../phps/funciones.php';

iniciar_sesion_segura();

// Sin sesión iniciada no se puede ver esta página
if (empty($_SESSION['id_usuario'])) {
  header('Location: login.html');
  exit;
}

require_once __DIR__ . '/../phps/conexion.php';   // Crea $pdo (y envía cabeceras JSON)
require_once __DIR__ . '/../phps/prediccion_lib.php';   // especies recomendadas, ciclos y límite de cultivos
header('Content-Type: text/html; charset=UTF-8');   // Esta página sí es HTML
header('Cache-Control: no-store');

// Huertos del usuario (se pueden elegir para agregarles cultivos) y cuántos cultivos tiene ya
$huertos = [];
$cultivosActuales = 0;
try {
  $consulta = $pdo->prepare('SELECT id_huerto, nombre_huerto, localidad FROM huertos WHERE id_productor = :id ORDER BY nombre_huerto');
  $consulta->execute([':id' => $_SESSION['id_usuario']]);
  $huertos = $consulta->fetchAll();
  $cultivosActuales = contar_cultivos_usuario($pdo, (int) $_SESSION['id_usuario']);
} catch (PDOException $e) {
  error_log('AGRA registrar-huerto: ' . $e->getMessage());
}

// ?huerto=ID (desde el mapa) deja ese huerto preseleccionado, solo si es del usuario
$preseleccion = filter_input(INPUT_GET, 'huerto', FILTER_VALIDATE_INT);
if (!in_array($preseleccion, array_map('intval', array_column($huertos, 'id_huerto')), true)) {
  $preseleccion = null;
}

// Botón Regresar: vuelve a la pantalla de donde se llegó (?desde=home | cultivos)
$desde   = ($_GET['desde'] ?? '') === 'cultivos' ? 'cultivos' : 'home';
$destino = $desde === 'cultivos'
  ? ['url' => 'cultivos.php', 'texto' => 'Regresar a mis cultivos']
  : ['url' => 'home.php',     'texto' => 'Regresar al inicio'];
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AGRA | Registro de huerto y cultivos</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700&family=Noto+Sans:wght@400;700&family=Ubuntu:wght@400;500&display=swap" rel="stylesheet">

  <!-- Mapa para elegir la ubicaci?n: Leaflet -->
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
    integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">

  <link rel="stylesheet" href="../css/home.css?v=10"> <!-- variables, fuentes y fondo (.escenario) -->
  <link rel="stylesheet" href="../css/registro-huerto.css">

  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
    integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin="" defer></script>
  <script src="../js/registro-huerto.js" defer></script>
</head>

<body>

  <div class="escenario">

    <header class="encabezado">
      <a class="encabezado__logo" href="home.php" aria-label="AGRA, ir al inicio">
        <img src="../img/logo-agra-text.png" alt="">
      </a>
      <h1>Registro de huerto</h1>
      <a class="boton-volver" href="<?= e($destino['url']) ?>" aria-label="<?= e($destino['texto']) ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true">
          <path d="M15 5l-7 7 7 7" />
        </svg>
        <span>Regresar</span>
      </a>
    </header>

    <main class="registro">
      <section class="tarjeta" aria-labelledby="titulo-formulario">
        <form id="form-huerto" action="../phps/guardar_huerto.php" method="post" novalidate
          data-max-cultivos="<?= (int) MAX_CULTIVOS_POR_CUENTA ?>"
          data-cultivos-actuales="<?= (int) $cultivosActuales ?>"
          data-dias-otro="<?= (int) DIAS_A_COSECHA_DEFECTO ?>">

          <div class="campo destino">
            <label for="id_huerto" id="titulo-formulario">&iquest;Qu&eacute; deseas registrar?</label>
            <select id="id_huerto" name="id_huerto" aria-describedby="error-id_huerto">
              <option value="">Un huerto nuevo (con sus cultivos)</option>
              <?php if ($huertos): ?>
                <optgroup label="Agregar cultivos a un huerto ya registrado">
                  <?php foreach ($huertos as $h): ?>
                    <option value="<?= (int) $h['id_huerto'] ?>" <?= $preseleccion === (int) $h['id_huerto'] ? ' selected' : '' ?>>
                      <?= e($h['nombre_huerto']) ?> · <?= e($h['localidad']) ?>
                    </option>
                  <?php endforeach; ?>
                </optgroup>
              <?php endif; ?>
            </select>
            <p class="campo__error" id="error-id_huerto" role="alert" hidden></p>
          </div>

          <!-- Datos del huerto: solo para un huerto nuevo -->
          <fieldset class="seccion" id="seccion-huerto">
            <legend class="seccion__titulo">Datos del huerto</legend>
            <p class="tarjeta__nota">Todos los campos son obligatorios.</p>

            <div class="formulario">
              <div class="columna">
                <div class="campo">
                  <label for="direccion">Direcci&oacute;n:</label>
                  <input type="text" id="direccion" name="direccion" maxlength="200" autocomplete="street-address"
                    required aria-describedby="error-direccion">
                  <p class="campo__error" id="error-direccion" role="alert" hidden></p>
                </div>

                <div class="campo">
                  <label for="ciudad">Ciudad/Municipio:</label>
                  <input type="text" id="ciudad" name="ciudad" maxlength="150" autocomplete="address-level2"
                    placeholder="Mixquiahuala de Ju&aacute;rez" required aria-describedby="error-ciudad">
                  <p class="campo__error" id="error-ciudad" role="alert" hidden></p>
                </div>

                <div class="campo">
                  <label for="codigo_postal">C&oacute;digo postal:</label>
                  <input type="text" id="codigo_postal" name="codigo_postal" maxlength="5" inputmode="numeric"
                    pattern="[0-9]{5}" autocomplete="postal-code" required aria-describedby="error-codigo_postal">
                  <p class="campo__error" id="error-codigo_postal" role="alert" hidden></p>
                </div>

                <div class="campo">
                  <label for="ubicacion">Ubicaci&oacute;n:</label>
                  <button type="button" class="campo__ubicacion campo__ubicacion--vacio" id="ubicacion"
                    aria-haspopup="dialog" aria-describedby="error-ubicacion">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                      <path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z" />
                      <circle cx="12" cy="9.5" r="2.5" />
                    </svg>
                    <span id="ubicacion-texto">Elegir en el mapa</span>
                  </button>
                  <input type="hidden" id="latitud" name="latitud">
                  <input type="hidden" id="longitud" name="longitud">
                  <p class="campo__error" id="error-ubicacion" role="alert" hidden></p>
                </div>

                <div class="campo">
                  <label for="tipo_cultivo">Tipo de cultivo:</label>
                  <input type="text" id="tipo_cultivo" name="tipo_cultivo" maxlength="100" list="tipos-cultivo"
                    required aria-describedby="error-tipo_cultivo">
                  <datalist id="tipos-cultivo">
                    <option value="Hortalizas"></option>
                    <option value="Ma?z"></option>
                    <option value="Frijol"></option>
                    <option value="Alfalfa"></option>
                    <option value="Chile"></option>
                    <option value="Jitomate"></option>
                    <option value="Calabaza"></option>
                    <option value="Frutales"></option>
                    <option value="Flores"></option>
                  </datalist>
                  <p class="campo__error" id="error-tipo_cultivo" role="alert" hidden></p>
                </div>

                <div class="campo">
                  <label for="cultivo_fijo">?El cultivo es fijo o variable?:</label>
                  <select id="cultivo_fijo" name="cultivo_fijo" required aria-describedby="error-cultivo_fijo">
                    <option value="">Selecciona una opción</option>
                    <option value="Fijo">Fijo</option>
                    <option value="Variable">Variable</option>
                  </select>
                  <p class="campo__error" id="error-cultivo_fijo" role="alert" hidden></p>
                </div>
              </div>

              <div class="columna">
                <fieldset class="grupo">
                  <legend>¿Cuánto pueden vender?</legend>
                  <p class="grupo__nota">Cantidad en kilogramos (kg).</p>

                  <div class="campo">
                    <label for="venta_minima">M&iacute;nimo:</label>
                    <div class="campo__unidad">
                      <input type="number" id="venta_minima" name="venta_minima" min="0" step="0.01" inputmode="decimal"
                        required aria-describedby="error-venta_minima">
                      <span aria-hidden="true">kg</span>
                    </div>
                    <p class="campo__error" id="error-venta_minima" role="alert" hidden></p>
                  </div>

                  <div class="campo">
                    <label for="venta_maxima">M&aacute;ximo:</label>
                    <div class="campo__unidad">
                      <input type="number" id="venta_maxima" name="venta_maxima" min="0" step="0.01" inputmode="decimal"
                        required aria-describedby="error-venta_maxima">
                      <span aria-hidden="true">kg</span>
                    </div>
                    <p class="campo__error" id="error-venta_maxima" role="alert" hidden></p>
                  </div>
                </fieldset>
              </div>
            </div>
          </fieldset>

          <!-- Cultivos que se siembran en el huerto -->
          <section class="seccion seccion--cultivos" aria-labelledby="titulo-cultivos">
            <h2 class="seccion__titulo" id="titulo-cultivos">Cultivos del huerto</h2>
            <p class="tarjeta__nota" id="nota-cultivos"></p>

            <div id="lista-cultivos-form"></div>

            <button type="button" class="boton boton--claro boton--agregar" id="agregar-cultivo">
              <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M12 5v14M5 12h14" />
              </svg>
              Agregar cultivo
            </button>
          </section>

          <div class="acciones">
            <p class="mensaje" id="mensaje" role="alert" hidden></p>
            <button type="submit" class="boton boton--verde boton--enviar">Finalizar Registro</button>
          </div>
        </form>
      </section>
    </main>

  </div>

  <!-- Plantilla de un cultivo: el JS la clona y le asigna ids y nombres únicos -->
  <template id="plantilla-cultivo">
    <div class="cultivo-form" role="group">
      <div class="cultivo-form__cabecera">
        <h3 class="cultivo-form__titulo">Cultivo</h3>
        <button type="button" class="boton boton--claro boton--chico cultivo-form__quitar">Quitar</button>
      </div>

      <div class="cultivo-form__campos">
        <!-- Especie: se elige una opción; "Otro" habilita su cuadro de texto (ciclo estándar) -->
        <fieldset class="campo campo--ancho especie" data-grupo="especie">
          <legend>Especie:</legend>
          <div class="especie__opciones">
            <?php foreach (ESPECIES_RECOMENDADAS as $nombre => $clave): ?>
              <label class="opcion">
                <input type="radio" value="<?= e($nombre) ?>" data-dias="<?= (int) DIAS_A_COSECHA[$clave] ?>">
                <span><?= e($nombre) ?></span>
              </label>
            <?php endforeach; ?>
            <div class="opcion opcion--otro">
              <label class="opcion__etiqueta">
                <input type="radio" value="Otro">
                <span>Otro:</span>
              </label>
              <input type="text" class="opcion__texto" data-otro maxlength="100" autocomplete="off" disabled
                aria-label="Nombre de la otra especie" placeholder="Escribe la especie">
              <p class="campo__error" data-error="especie_otro" role="alert" hidden></p>
            </div>
          </div>
          <p class="campo__error" data-error="especie" role="alert" hidden></p>
        </fieldset>

        <div class="campo">
          <label>Variedad (opcional):</label>
          <input type="text" data-campo="variedad" maxlength="100">
          <p class="campo__error" role="alert" hidden></p>
        </div>
        <div class="campo">
          <label>Fecha de siembra:</label>
          <input type="date" data-campo="fecha_siembra" required>
          <p class="campo__ayuda">Elige primero la especie para ver las fechas permitidas.</p>
          <p class="campo__error" role="alert" hidden></p>
        </div>
        <div class="campo">
          <label>Tipo de semilla (opcional):</label>
          <select data-campo="tipo_semilla">
            <option value="">No especificado</option>
            <option value="Natural">Natural</option>
            <option value="Modificada">Modificada</option>
          </select>
          <p class="campo__error" role="alert" hidden></p>
        </div>
        <div class="campo campo--ancho">
          <label>Observaciones (opcional):</label>
          <textarea data-campo="observaciones" rows="2" maxlength="500"></textarea>
          <p class="campo__error" role="alert" hidden></p>
        </div>
      </div>
    </div>
  </template>

  <!-- Selector de ubicaci?n -->
  <dialog class="selector" id="selector-mapa" aria-labelledby="selector-titulo">
    <div class="selector__cabecera">
      <h2 id="selector-titulo">Ubicaci&oacute;n del huerto</h2>
      <p>Toca el mapa para colocar el punto. Puedes arrastrarlo para ajustarlo.</p>
    </div>
    <div class="selector__mapa" id="mapa-selector"></div>
    <p class="selector__aviso" id="selector-aviso" role="status" hidden></p>
    <div class="selector__acciones">
      <button type="button" class="boton boton--claro" id="btn-mi-ubicacion">Usar mi ubicaci&oacute;n</button>
      <button type="button" class="boton boton--claro" id="btn-cancelar">Cancelar</button>
      <button type="button" class="boton boton--verde" id="btn-confirmar" disabled>Confirmar ubicaci&oacute;n</button>
    </div>
  </dialog>

</body>

</html>