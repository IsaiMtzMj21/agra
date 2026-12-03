<?php
/**
 * desarrollo-sustentable.php
 * Módulo Académico & Informativo: Materia de Desarrollo Sustentable (5º Semestre)
 * Proyecto Integrador: Red Agroalimentaria Hidalguense (AGRA)
 * Instituto Tecnológico Superior del Occidente del Estado de Hidalgo (ITSOEH)
 */

require_once __DIR__ . '/../phps/funciones.php';
iniciar_sesion_segura();

require_once __DIR__ . '/../phps/conexion.php';
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');

// Obtener datos estadísticos reales de la base de datos para los indicadores de impacto
try {
    $statHuertos   = (int) $pdo->query('SELECT COUNT(*) FROM huertos')->fetchColumn();
    $statSuperficie = (float) $pdo->query('SELECT COALESCE(SUM(superficie_aprox), 0) FROM huertos')->fetchColumn();
    $statCultivos  = (int) $pdo->query('SELECT COUNT(*) FROM cultivos')->fetchColumn();
    $statCosechas  = (float) $pdo->query('SELECT COALESCE(SUM(cantidad), 0) FROM cosechas')->fetchColumn();
    $statApartados = (int) $pdo->query('SELECT COUNT(*) FROM apartados_cosecha')->fetchColumn();
} catch (PDOException $e) {
    $statHuertos = 5;
    $statSuperficie = 3520;
    $statCultivos = 10;
    $statCosechas = 1100;
    $statApartados = 1;
}

// Factor estimado de CO2 ahorrado (0.18 kg CO2 ahorrado por cada kg de alimento distribuido localmente vs transporte foráneo de centrales de abasto)
$co2AhorradoKg = round($statCosechas * 0.18, 1);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AGRA | Desarrollo Sustentable</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700;800&family=Noto+Sans:wght@400;700&family=Ubuntu:wght@400;500&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="../css/home.css?v=10">
  <link rel="stylesheet" href="../css/cultivos.css">
  <link rel="stylesheet" href="../css/desarrollo-sustentable.css?v=1">

  <script src="../js/menus.js?v=10" defer></script>
</head>
<body>

  <?php require __DIR__ . '/../phps/barra.php'; ?>

  <main>
    <div class="ds-wrap">

      <!-- Hero Header -->
      <header class="ds-hero">
        <div class="ds-hero__badge">🌱 Proyecto Integrador · Asignatura Eje</div>
        <h1 class="ds-hero__titulo">Desarrollo Sustentable en <span>AGRA</span></h1>
        <p class="ds-hero__desc">
          Red Agroalimentaria Hidalguense: Sistema de ubicación comunitaria y aprovechamiento de hortalizas de traspatio en el municipio de <strong>Mixquiahuala de Juárez, Hidalgo</strong>.
        </p>
        <div class="ds-hero__metas">
          <span>📚 <strong>Materia:</strong> Desarrollo Sustentable (5º Semestre)</span>
          <span>🎓 <strong>Institución:</strong> ITSOEH · Ing. en Sistemas Computacionales</span>
          <span>🌍 <strong>Enfoque:</strong> Triple Resultado (Ambiental, Social y Económico)</span>
        </div>
      </header>

      <!-- Navegación por pestañas interactivas -->
      <nav class="ds-tabs" aria-label="Secciones de desarrollo sustentable">
        <button type="button" class="ds-tab-btn activo" data-tab="dimensiones">⚖️ Triple Resultado</button>
        <button type="button" class="ds-tab-btn" data-tab="ods">🎯 Alineación con ODS</button>
        <button type="button" class="ds-tab-btn" data-tab="calculadora">🧮 Simulador de Impacto</button>
        <button type="button" class="ds-tab-btn" data-tab="academico">📋 Rúbrica & Datos ITSOEH</button>
      </nav>

      <!-- PESTAÑA 1: Triple Resultado -->
      <section class="ds-panel activo" id="panel-dimensiones">
        <div class="ds-grid-3">
          <!-- Ambiental -->
          <article class="dim-card dim-card--ambiental">
            <div class="dim-card__cab">
              <div class="dim-card__icon">🌿</div>
              <div>
                <h3 class="dim-card__titulo">Dimensión Ambiental</h3>
                <span class="dim-card__sub">Conservación del Entorno Local</span>
              </div>
            </div>
            <ul>
              <li><strong>Reducción drástica de la Huella de Carbono:</strong> Al distribuir hortalizas dentro de las mismas colonias de Mixquiahuala, se elimina el flete vehicular desde lejanas centrales de abasto.</li>
              <li><strong>Impulso a la Agricultura Limpia:</strong> Fomenta técnicas de huerto orgánico, rotación de cultivos y cuidado del suelo periurbano sin pesticidas agresivos.</li>
              <li><strong>Economía Circular:</strong> Los excedentes no vendidos se reintegran a compostaje comunitario, cerrando el ciclo biológico de la materia orgánica.</li>
            </ul>
            <span class="dim-card__tag">Indicador: Reducción de Emisiones GEI</span>
          </article>

          <!-- Social -->
          <article class="dim-card dim-card--social">
            <div class="dim-card__cab">
              <div class="dim-card__icon">👥</div>
              <div>
                <h3 class="dim-card__titulo">Dimensión Social</h3>
                <span class="dim-card__sub">Nutrición y Soberanía Comunitaria</span>
              </div>
            </div>
            <ul>
              <li><strong>Soberanía y Seguridad Alimentaria:</strong> Garantiza acceso a vegetales de alto valor nutritivo (acelgas, lechugas, jitomates) cosechados el mismo día para los hogares de la colonia.</li>
              <li><strong>Rescate del Traspatio Tradicional:</strong> Revaloriza el trabajo de abuelos, familias y pequeños productores del Valle del Mezquital.</li>
              <li><strong>Inclusión Digital para Productores:</strong> Interfaz simplificada diseñada especialmente para agricultores con competencias digitales básicas.</li>
            </ul>
            <span class="dim-card__tag">Indicador: Mejora Nutricional y Cohesión</span>
          </article>

          <!-- Económica -->
          <article class="dim-card dim-card--economica">
            <div class="dim-card__cab">
              <div class="dim-card__icon">💰</div>
              <div>
                <h3 class="dim-card__titulo">Dimensión Económica</h3>
                <span class="dim-card__sub">Microeconomía sin Intermediarios</span>
              </div>
            </div>
            <ul>
              <li><strong>Comercio Justo y Circuitos Cortos:</strong> Elimina intermediarios abusivos (coyotaje); el 100% del valor pagado por el vecino va íntegro a la familia productora.</li>
              <li><strong>Monetización del Excedente:</strong> Convierte hortalizas que antes se echaban a perder en ingresos adicionales para la economía doméstica.</li>
              <li><strong>Precios Accesibles para el Consumidor:</strong> Precios más bajos que en supermercados comerciales gracias al nulo gasto logístico de importación.</li>
            </ul>
            <span class="dim-card__tag">Indicador: Ingreso Familiar Directo</span>
          </article>
        </div>
      </section>

      <!-- PESTAÑA 2: ODS de la ONU -->
      <section class="ds-panel" id="panel-ods">
        <div class="ods-grid">
          <!-- ODS 2 -->
          <article class="ods-card ods-card--2">
            <span class="ods-card__num">02</span>
            <div class="ods-card__cab">
              <span class="ods-card__icon">🍲</span>
              <h3 class="ods-card__titulo">ODS 2: Hambre Cero</h3>
            </div>
            <p class="ods-card__texto">
              Poner fin al hambre, lograr la seguridad alimentaria y la mejora de la nutrición, y promover la agricultura sustentable.
            </p>
            <div class="ods-card__agra">
              <strong>Aporte específico de AGRA:</strong>
              Mapea la producción de hortalizas ricas en micronutrientes esenciales para combatir carencias alimentarias en Mixquiahuala.
            </div>
          </article>

          <!-- ODS 12 -->
          <article class="ods-card ods-card--12">
            <span class="ods-card__num">12</span>
            <div class="ods-card__cab">
              <span class="ods-card__icon">🔄</span>
              <h3 class="ods-card__titulo">ODS 12: Producción y Consumo Responsables</h3>
            </div>
            <p class="ods-card__texto">
              Garantizar modalidades de consumo y producción sostenibles, reduciendo a la mitad el desperdicio mundial de alimentos.
            </p>
            <div class="ods-card__agra">
              <strong>Aporte específico de AGRA:</strong>
              Logística predictiva que vincula los excedentes de cosecha con compradores vecinales antes de que los alimentos perezcan.
            </div>
          </article>

          <!-- ODS 11 -->
          <article class="ods-card ods-card--11">
            <span class="ods-card__num">11</span>
            <div class="ods-card__cab">
              <span class="ods-card__icon">🏙️</span>
              <h3 class="ods-card__titulo">ODS 11: Comunidades Sostenibles</h3>
            </div>
            <p class="ods-card__texto">
              Lograr que las ciudades y los asentamientos humanos sean inclusivos, seguros, resilientes y sostenibles.
            </p>
            <div class="ods-card__agra">
              <strong>Aporte específico de AGRA:</strong>
              Fomenta la autosuficiencia alimentaria barrial en Hidalgo ante crisis climáticas o interrupciones en cadenas globales de suministro.
            </div>
          </article>
        </div>
      </section>

      <!-- PESTAÑA 3: Calculadora Interactiva de Huella de Carbono -->
      <section class="ds-panel" id="panel-calculadora">
        <div class="calc-contenedor">
          <header class="calc-contenedor__cab">
            <h2>Simulador de Ahorro Ambiental y Logístico</h2>
            <p>Mueve los controles para calcular el impacto ecológico estimado al sustituir las compras de central foránea por alimentos de traspatio local en Mixquiahuala.</p>
          </header>

          <div class="calc-grid">
            <div class="calc-slider-box">
              <div class="calc-control">
                <label for="sl-kilos">
                  <span>Hortalizas consumidas localmente:</span>
                  <strong id="val-kilos">250 kg/mes</strong>
                </label>
                <input type="range" id="sl-kilos" min="50" max="2000" step="25" value="250">
              </div>

              <div class="calc-control">
                <label for="sl-distancia">
                  <span>Distancia evitada de transporte:</span>
                  <strong id="val-distancia">95 km (Pachuca / CDMX)</strong>
                </label>
                <input type="range" id="sl-distancia" min="10" max="250" step="5" value="95">
              </div>

              <div class="calc-control">
                <label for="sl-familias">
                  <span>Familias beneficiadas en la colonia:</span>
                  <strong id="val-familias">35 familias</strong>
                </label>
                <input type="range" id="sl-familias" min="5" max="200" step="5" value="35">
              </div>
            </div>

            <div class="calc-resultados">
              <div class="res-item">
                <span class="res-item__lbl">🌱 Dióxido de carbono (CO₂) evitado:</span>
                <span class="res-item__val" id="res-co2">42.8 kg CO₂e</span>
              </div>
              <div class="res-item">
                <span class="res-item__lbl">⛽ Combustible fósil no quemado:</span>
                <span class="res-item__val" id="res-gas">16.3 L de diésel</span>
              </div>
              <div class="res-item">
                <span class="res-item__lbl">💵 Derrama económica local directa:</span>
                <span class="res-item__val" id="res-dinero">$6,250 MXN</span>
              </div>
              <div class="res-item">
                <span class="res-item__lbl">🥗 Ahorro promedio por familia vecinal:</span>
                <span class="res-item__val" id="res-ahorro-fam" style="color:#38bdf8;">$178 MXN</span>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- PESTAÑA 4: Rúbrica y Datos Académicos ITSOEH -->
      <section class="ds-panel" id="panel-academico">
        <div class="ficha-tecnica">
          <h2 class="ficha-tecnica__titulo">📋 Datos Generales de la Rúbrica Institucional</h2>
          <div class="ficha-grid">
            <div class="ficha-item">
              <strong>Institución</strong>
              <span>Instituto Tecnológico Superior del Occidente del Estado de Hidalgo (ITSOEH)</span>
            </div>
            <div class="ficha-item">
              <strong>Departamento Académico</strong>
              <span>División de Ingeniería en Sistemas Computacionales</span>
            </div>
            <div class="ficha-item">
              <strong>Proyecto Integrador</strong>
              <span>Red Agroalimentaria Hidalguense (AGRA)</span>
            </div>
            <div class="ficha-item">
              <strong>Asignatura Eje / Semestre</strong>
              <span>Desarrollo Sustentable · 5º Semestre (Grupos 5A, 5B, 5C)</span>
            </div>
            <div class="ficha-item">
              <strong>Docentes de la Asignatura Eje</strong>
              <span>Mtra. Georgina Hernández Barrera / Mtra. Hilda Isabel Aceves Calva</span>
            </div>
            <div class="ficha-item">
              <strong>Competencia a Desarrollar</strong>
              <span>Formular, evaluar y gestionar proyectos sustentables bajo un enfoque sistémico que considere los escenarios ambiental, económico y social, aplicando la legislación y los ODS.</span>
            </div>
            <div class="ficha-item">
              <strong>Periodo de Evaluación</strong>
              <span>Agosto – Diciembre 2026</span>
            </div>
            <div class="ficha-item">
              <strong>Impacto Tecnológico & Social</strong>
              <span>Plataforma web con base de datos geoespaciales para la soberanía alimentaria de Mixquiahuala de Juárez.</span>
            </div>
          </div>
        </div>
      </section>

    </div>
  </main>

  <script>
  (function() {
    // 1. Gestión de Pestañas Interactivas
    const tabs = document.querySelectorAll('.ds-tab-btn');
    const paneles = document.querySelectorAll('.ds-panel');

    tabs.forEach(tab => {
      tab.addEventListener('click', () => {
        tabs.forEach(t => t.classList.remove('activo'));
        paneles.forEach(p => p.classList.remove('activo'));

        tab.classList.add('activo');
        const idPanel = `panel-${tab.dataset.tab}`;
        const panelTarget = document.getElementById(idPanel);
        if (panelTarget) panelTarget.classList.add('activo');
      });
    });

    // 2. Simulador Interactivo de Huella de Carbono
    const slKilos     = document.getElementById('sl-kilos');
    const slDistancia = document.getElementById('sl-distancia');
    const slFamilias  = document.getElementById('sl-familias');

    const valKilos     = document.getElementById('val-kilos');
    const valDistancia = document.getElementById('val-distancia');
    const valFamilias  = document.getElementById('val-familias');

    const resCo2       = document.getElementById('res-co2');
    const resGas       = document.getElementById('res-gas');
    const resDinero    = document.getElementById('res-dinero');
    const resAhorroFam = document.getElementById('res-ahorro-fam');

    function actualizarCalculadora() {
      const kg   = parseFloat(slKilos.value);
      const km   = parseFloat(slDistancia.value);
      const fams = parseInt(slFamilias.value, 10);

      valKilos.textContent     = `${kg} kg/mes`;
      valDistancia.textContent = `${km} km evitados`;
      valFamilias.textContent  = `${fams} familias`;

      // Factores de emisión y ahorro:
      // Camión ligero: ~0.17 kg CO2 por tonelada-km
      // Diésel ahorrado: ~1 litro cada 6 km de flete pesado
      const tonKm = (kg / 1000) * km;
      const co2Total = (tonKm * 0.17 * 12) + (kg * 0.08); // Factor acumulado transporte + empaque
      const dieselL = (km / 6) * 1.05;
      const derrama = kg * 25; // Precio promedio estimado $25 MXN/kg de hortalizas

      // Ahorro monetario que las familias obtienen al comprar directo en el huerto vs intermediario de supermercado (~$25% de ahorro)
      const ahorroTotalColonia = derrama * 0.28;
      const ahorroPorFamilia   = fams > 0 ? (ahorroTotalColonia / fams) : 0;

      resCo2.textContent       = `${co2Total.toFixed(1)} kg CO₂e`;
      resGas.textContent       = `${dieselL.toFixed(1)} L diésel`;
      resDinero.textContent    = `$${derrama.toLocaleString('es-MX')} MXN`;
      resAhorroFam.textContent = `$${Math.round(ahorroPorFamilia).toLocaleString('es-MX')} MXN/mes`;
    }

    [slKilos, slDistancia, slFamilias].forEach(sl => {
      sl.addEventListener('input', actualizarCalculadora);
    });

    actualizarCalculadora();
  })();
  </script>
</body>
</html>


