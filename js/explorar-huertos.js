/* =========================================================
   AGRA · Explorar Huertos (rol Invitado)
   ========================================================= */

'use strict';

let mapa;
let marcadores = [];
let huertosData = [];
let miUbicacion = null;
let marcadorUsuario = null;
let huertosSeleccionado = null;

// --- Inicializar mapa con modo Satélite y Calles ---
function initMapa() {
  mapa = L.map('mapa', { zoomControl: true }).setView([20.228, -99.215], 13);

  const capaCalles = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© <a href="https://openstreetmap.org">OpenStreetMap</a>',
    maxZoom: 19
  });

  const capaSatelite = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
    attribution: 'Imágenes satelitales © Esri, Maxar, Earthstar Geographics',
    maxZoom: 19
  });

  // Calles por defecto
  capaCalles.addTo(mapa);

  // Control para alternar entre Mapa Normal y Modo Satélite
  const capasBase = {
    '🗺️ Mapa Calles': capaCalles,
    '🛰️ Modo Satélite': capaSatelite
  };

  L.control.layers(capasBase, null, { position: 'topright' }).addTo(mapa);
}

// --- Iconos Leaflet ---
function iconoHuerto(tieneDisponible) {
  return L.divIcon({
    className: '',
    html: `<div class="marcador-huerto ${tieneDisponible ? 'marcador-huerto--disponible' : ''}">
             <svg viewBox="0 0 24 24"><path d="M12 2C8.1 2 5 5.1 5 9c0 5.3 7 13 7 13s7-7.7 7-13c0-3.9-3.1-7-7-7zm0 9.5c-1.4 0-2.5-1.1-2.5-2.5S10.6 6.5 12 6.5s2.5 1.1 2.5 2.5S13.4 11.5 12 11.5z"/></svg>
           </div>`,
    iconSize: [36, 36],
    iconAnchor: [18, 36],
    popupAnchor: [0, -36]
  });
}

// --- Cargar huertos ---
async function cargarHuertos() {
  const urlEl = document.getElementById('lista-huertos');
  const apiUrl = urlEl.dataset.url;
  const msgEl = document.getElementById('mensaje-lista');

  try {
    const res = await fetch(apiUrl);
    const json = await res.json();
    if (json.status !== 'success') throw new Error(json.message);
    huertosData = json.data;
    poblarSelectorCultivos(huertosData);
    renderLista(huertosData);
    renderMarcadores(huertosData);
    msgEl.hidden = true;
  } catch (e) {
    msgEl.textContent = 'Error al cargar huertos: ' + e.message;
    msgEl.classList.add('lista__mensaje--error');
  }
}

// --- Extraer y poblar lista de cultivos únicos disponibles ---
function poblarSelectorCultivos(huertos) {
  const select = document.getElementById('select-filtro-cultivo');
  if (!select) return;

  const cultivosSet = new Set();
  huertos.forEach(h => {
    if (h.tipo_cultivo) {
      cultivosSet.add(h.tipo_cultivo.trim());
    }
    if (Array.isArray(h.cultivos)) {
      h.cultivos.forEach(c => {
        if (c.especie) cultivosSet.add(c.especie.trim());
      });
    }
  });

  const cultivosOrdenados = Array.from(cultivosSet).sort((a, b) => a.localeCompare(b, 'es'));
  
  // Limpiar preservando la opción por defecto
  select.innerHTML = '<option value="">🌱 Todos los cultivos / verduras</option>';
  cultivosOrdenados.forEach(c => {
    const opt = document.createElement('option');
    opt.value = c;
    opt.textContent = '🌾 ' + c;
    select.appendChild(opt);
  });

  select.addEventListener('change', aplicarFiltros);
}

// --- Renderizar lista ---
function renderLista(huertos) {
  const lista = document.getElementById('lista-huertos');
  const msgEl = document.getElementById('mensaje-lista');
  lista.innerHTML = '';

  if (!huertos.length) {
    msgEl.textContent = 'No se encontraron huertos con los filtros actuales.';
    msgEl.hidden = false;
    return;
  }
  msgEl.hidden = true;

  huertos.forEach(h => {
    const disponibles = h.cultivos.filter(c => c.cosechas && c.cosechas.some(co => co.estado_disponibilidad));
    const nombresCultivos = h.cultivos.map(c => c.especie).filter(Boolean);

    // Badges visuales de verduras / cosechas que tiene el huerto
    const badgesHtml = nombresCultivos.length
      ? `<div class="cultivo__badges-cultivos">
          ${nombresCultivos.slice(0, 3).map(nom => `<span class="badge-mini-cultivo">🌾 ${nom}</span>`).join('')}
          ${nombresCultivos.length > 3 ? `<span class="badge-mini-cultivo">+${nombresCultivos.length - 3} más</span>` : ''}
         </div>`
      : '';

    const li = document.createElement('li');
    li.className = 'cultivo';
    li.dataset.id = h.id_huerto;
    li.innerHTML = `
      <button class="cultivo__info" type="button" data-id="${h.id_huerto}" aria-label="Ver detalles de ${h.nombre_huerto}">
        <div class="cultivo__foto">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2C8.1 2 5 5.1 5 9c0 5.3 7 13 7 13s7-7.7 7-13c0-3.9-3.1-7-7-7z"/><circle cx="12" cy="9" r="2.5"/></svg>
        </div>
        <div class="cultivo__texto">
          <span class="cultivo__nombre">${h.nombre_huerto}</span>
          <span class="cultivo__estado ${disponibles.length ? 'cultivo__estado--crecimiento' : ''}">${h.localidad}</span>
          <span class="cultivo__fecha">${disponibles.length ? '🟢 ' + disponibles.length + ' cosecha(s) disponible(s)' : '⚪ Sin cosecha inmediata'}</span>
          ${badgesHtml}
        </div>
      </button>
      <button class="cultivo__ir" type="button" data-id="${h.id_huerto}" aria-label="Ver en mapa">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>
      </button>
    `;
    lista.appendChild(li);

    li.querySelector('.cultivo__info').addEventListener('click', () => abrirDetalle(h));
    li.querySelector('.cultivo__ir').addEventListener('click', () => irAlMapa(h));
  });
}

// --- Renderizar marcadores ---
function renderMarcadores(huertos) {
  marcadores.forEach(m => mapa.removeLayer(m));
  marcadores = [];

  huertos.forEach(h => {
    if (!h.lat || !h.lng) return;
    const disponibles = h.cultivos.filter(c => c.cosechas && c.cosechas.some(co => co.estado_disponibilidad));
    const marker = L.marker([h.lat, h.lng], { icon: iconoHuerto(disponibles.length > 0) })
      .addTo(mapa)
      .bindPopup(popupHuerto(h));
    marker.on('click', () => {
      marker.openPopup();
      resaltarEnLista(h.id_huerto);
    });
    marcadores.push(marker);
  });

  if (huertos.length && huertos[0].lat) {
    const coords = huertos.filter(h => h.lat && h.lng).map(h => [h.lat, h.lng]);
    if (coords.length) mapa.fitBounds(coords, { padding: [30, 30], maxZoom: 15 });
  }
}

function popupHuerto(h) {
  const disponibles = h.cultivos.filter(c => c.cosechas && c.cosechas.some(co => co.estado_disponibilidad));
  const cultivos = disponibles.map(c => `<li>${c.especie}${c.variedad ? ' (' + c.variedad + ')' : ''}</li>`).join('');
  return `<div class="popup-huerto">
    <h3>${h.nombre_huerto}</h3>
    <p>${h.localidad}</p>
    ${disponibles.length ? `<ul>${cultivos}</ul>` : '<p><em>Sin disponibilidad actual</em></p>'}
    <button class="popup-huerto__enlace" onclick="window._abrirDetalleId(${h.id_huerto})">Ver detalle →</button>
  </div>`;
}

function resaltarEnLista(id) {
  document.querySelectorAll('.cultivo').forEach(el => el.classList.remove('cultivo--activo'));
  const el = document.querySelector(`.cultivo[data-id="${id}"]`);
  if (el) { el.classList.add('cultivo--activo'); el.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }
}

function irAlMapa(h) {
  if (!h.lat || !h.lng) return;
  mapa.setView([h.lat, h.lng], 16, { animate: true });
  resaltarEnLista(h.id_huerto);
  const marker = marcadores.find((_, i) => {
    const hl = huertosData.filter(x => x.lat && x.lng)[i];
    return hl && hl.id_huerto === h.id_huerto;
  });
  if (marker) marker.openPopup();
}

// --- Modal detalle ---
function abrirDetalle(h) {
  huertosSeleccionado = h;
  const dialog = document.getElementById('dialogo-detalle');
  const contenido = document.getElementById('detalle-contenido');

  const disponibles = h.cultivos.filter(c => c.cosechas && c.cosechas.some(co => co.estado_disponibilidad));
  const comparativa = generarComparativa(h);

  let htmlCultivos = '';
  if (disponibles.length === 0) {
    htmlCultivos = '<p class="detalle__vacio">No hay cultivos con disponibilidad en este momento.</p>';
  } else {
    htmlCultivos = disponibles.map(c => {
      const cosechas = c.cosechas.filter(co => co.estado_disponibilidad);
      return `<div class="detalle__cultivo">
        <div class="detalle__cultivo-cab">
          <strong class="detalle__cultivo-nombre">${c.especie}${c.variedad ? ' <span class="detalle__variedad">(' + c.variedad + ')</span>' : ''}</strong>
          <span class="cultivo__estado ${estadoClass(c.nombre_estado)}">${c.nombre_estado}</span>
        </div>
        ${c.tipo_semilla ? `<p class="detalle__meta">Semilla: ${c.tipo_semilla}</p>` : ''}
        ${cosechas.map(co => `
          <div class="detalle__cosecha">
            <div class="detalle__cosecha-info">
              <svg viewBox="0 0 24 24" aria-hidden="true" class="detalle__cosecha-icon"><path d="M20 7H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2z"/><path d="M16 7V5a2 2 0 0 0-4 0v2"/></svg>
              <span><strong>${parseFloat(co.cantidad).toLocaleString('es-MX')} ${co.nombre_unidad}</strong> disponibles</span>
              <span class="detalle__fecha-cosecha">Fecha estimada: ${formatFecha(co.fecha_proyectada)}</span>
            </div>
            <button type="button" class="btn-apartar-cultivo" onclick="window._abrirApartado(${co.id_cosecha}, '${c.especie.replace(/'/g, "\\'")}', '${h.nombre_huerto.replace(/'/g, "\\'")}', ${parseFloat(co.cantidad)}, '${co.nombre_unidad}')">
              🛒 Apartar cosecha
            </button>
          </div>
        `).join('')}
      </div>`;
    }).join('');
  }

  let htmlPrecios = '';
  if (h.venta_minima || h.venta_maxima) {
    htmlPrecios = `<div class="detalle__precios">
      <h3 class="detalle__seccion-titulo">Precio de venta</h3>
      <div class="detalle__precio-rango">
        ${h.venta_minima ? `<span class="detalle__precio-min">Desde <strong>$${parseFloat(h.venta_minima).toLocaleString('es-MX')}</strong></span>` : ''}
        ${h.venta_maxima ? `<span class="detalle__precio-max">Hasta <strong>$${parseFloat(h.venta_maxima).toLocaleString('es-MX')}</strong></span>` : ''}
      </div>
    </div>`;
  }

  contenido.innerHTML = `
    <div class="detalle__header">
      <h2 class="detalle__titulo" id="detalle-titulo">${h.nombre_huerto}</h2>
      <p class="detalle__localidad">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2C8.1 2 5 5.1 5 9c0 5.3 7 13 7 13s7-7.7 7-13c0-3.9-3.1-7-7-7z"/><circle cx="12" cy="9" r="2.5"/></svg>
        ${h.localidad}${h.direccion ? ' · ' + h.direccion : ''}
      </p>
      <div class="detalle__tags">
        ${h.tipo_huerto ? `<span class="tag">${h.tipo_huerto}</span>` : ''}
        ${h.tipo_cultivo ? `<span class="tag tag--verde">${h.tipo_cultivo}</span>` : ''}
        ${h.cultivo_fijo ? `<span class="tag">${h.cultivo_fijo}</span>` : ''}
        ${h.superficie_aprox ? `<span class="tag">${parseFloat(h.superficie_aprox).toLocaleString('es-MX')} m²</span>` : ''}
        ${h.metodo_riego ? `<span class="tag">Riego: ${h.metodo_riego}</span>` : ''}
      </div>
    </div>

    ${htmlPrecios}

    <div class="detalle__seccion">
      <h3 class="detalle__seccion-titulo">Cultivos disponibles</h3>
      ${htmlCultivos}
    </div>

    ${comparativa}

    <div class="detalle__acciones">
      ${h.lat && h.lng ? `<button class="boton-llegar" type="button" id="btn-llegar" data-lat="${h.lat}" data-lng="${h.lng}">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12h18M3 12l6-6M3 12l6 6"/></svg>
        ¿Cómo llegar?
      </button>` : ''}
    </div>
  `;

  dialog.showModal();

  // Evento "Cómo llegar"
  const btnLlegar = document.getElementById('btn-llegar');
  if (btnLlegar) {
    btnLlegar.addEventListener('click', () => comoLlegar(h));
  }
}

function estadoClass(estado) {
  if (!estado) return '';
  const e = estado.toLowerCase();
  if (e.includes('crecimiento')) return 'cultivo__estado--crecimiento';
  if (e.includes('cosecha') || e.includes('recolect')) return 'cultivo__estado--recolectar';
  return '';
}

function formatFecha(fecha) {
  if (!fecha) return '-';
  const [y, m, d] = fecha.split('-');
  return `${d}/${m}/${y}`;
}

// --- Comparativa de precios ---
function generarComparativa(huerto) {
  if (!huerto.tipo_cultivo && !huerto.cultivos.length) return '';

  // Buscar huertos que tengan cultivos similares
  const especiesActual = huerto.cultivos.map(c => c.especie.toLowerCase());
  const similares = huertosData.filter(h => {
    if (h.id_huerto === huerto.id_huerto) return false;
    const coincide = h.cultivos.some(c => especiesActual.includes(c.especie.toLowerCase()));
    const tieneDisp = h.cultivos.some(c => c.cosechas && c.cosechas.some(co => co.estado_disponibilidad));
    return coincide && (h.venta_minima || h.venta_maxima || tieneDisp);
  });

  if (!similares.length && !huerto.venta_minima) return '';

  const filas = [huerto, ...similares].map(h => {
    const esCurrent = h.id_huerto === huerto.id_huerto;
    return `<tr class="${esCurrent ? 'comparativa__fila--actual' : ''}">
      <td>${h.nombre_huerto}${esCurrent ? ' <span class="comparativa__actual-badge">Este</span>' : ''}</td>
      <td>${h.tipo_cultivo || h.cultivos.map(c => c.especie).slice(0, 2).join(', ') || '-'}</td>
      <td>${h.venta_minima ? '$' + parseFloat(h.venta_minima).toLocaleString('es-MX') : '-'}</td>
      <td>${h.venta_maxima ? '$' + parseFloat(h.venta_maxima).toLocaleString('es-MX') : '-'}</td>
    </tr>`;
  }).join('');

  return `<div class="detalle__seccion">
    <h3 class="detalle__seccion-titulo">Comparativa de precios</h3>
    <div class="comparativa__scroll">
      <table class="comparativa__tabla">
        <thead><tr><th>Huerto</th><th>Cultivo</th><th>Precio mín.</th><th>Precio máx.</th></tr></thead>
        <tbody>${filas}</tbody>
      </table>
    </div>
    <p class="comparativa__nota">* Precios referenciados por el productor. Pueden variar al momento de la compra.</p>
  </div>`;
}

// --- ¿Cómo llegar? ---
function comoLlegar(h) {
  const btn = document.getElementById('btn-llegar');
  if (!btn) return;
  btn.disabled = true;
  btn.textContent = 'Obteniendo ubicación…';

  if (!navigator.geolocation) {
    // Sin geolocalización: abrir Google Maps solo con destino
    abrirRuta(null, null, h.lat, h.lng, h.nombre_huerto);
    btn.disabled = false;
    return;
  }

  navigator.geolocation.getCurrentPosition(
    pos => {
      miUbicacion = pos.coords;

      // Mostrar marcador del usuario en el mapa
      if (marcadorUsuario) mapa.removeLayer(marcadorUsuario);
      marcadorUsuario = L.marker([pos.coords.latitude, pos.coords.longitude], {
        icon: L.divIcon({
          className: '',
          html: '<div class="marcador-usuario"><div class="marcador-usuario__punto"></div></div>',
          iconSize: [24, 24],
          iconAnchor: [12, 12]
        })
      }).addTo(mapa).bindPopup('Tu ubicación');

      abrirRuta(pos.coords.latitude, pos.coords.longitude, h.lat, h.lng, h.nombre_huerto);
      btn.disabled = false;
      btn.innerHTML = `<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12h18M3 12l6-6M3 12l6 6"/></svg> Abrir ruta en Maps`;
      btn.addEventListener('click', () => abrirRuta(miUbicacion.latitude, miUbicacion.longitude, h.lat, h.lng, h.nombre_huerto), { once: true });
    },
    _err => {
      btn.disabled = false;
      btn.textContent = '¿Cómo llegar?';
      // Si se deniega o error: abrir sin origen
      abrirRuta(null, null, h.lat, h.lng, h.nombre_huerto);
    },
    { timeout: 8000 }
  );
}

function abrirRuta(origenLat, origenLng, destLat, destLng, nombre) {
  let url;
  if (origenLat && origenLng) {
    url = `https://www.google.com/maps/dir/${origenLat},${origenLng}/${destLat},${destLng}`;
  } else {
    url = `https://www.google.com/maps/search/?api=1&query=${destLat},${destLng}`;
  }
  window.open(url, '_blank', 'noopener');
}

// --- Búsqueda y filtros ---
function initFiltros() {
  document.getElementById('buscar-huerto').addEventListener('input', aplicarFiltros);
  document.querySelectorAll('[data-filtro]').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('[data-filtro]').forEach(b => b.setAttribute('aria-pressed', 'false'));
      btn.setAttribute('aria-pressed', 'true');
      aplicarFiltros();
    });
  });
}

function aplicarFiltros() {
  const busqueda = document.getElementById('buscar-huerto').value.toLowerCase().trim();
  const filtro = document.querySelector('[data-filtro][aria-pressed="true"]')?.dataset.filtro || 'todos';
  const cultivoSeleccionado = document.getElementById('select-filtro-cultivo')?.value.toLowerCase().trim() || '';

  const resultado = huertosData.filter(h => {
    // 1. Filtro por cultivo o verdura específica seleccionada
    if (cultivoSeleccionado) {
      const coincideTipo = h.tipo_cultivo && h.tipo_cultivo.toLowerCase().includes(cultivoSeleccionado);
      const coincideEspecie = Array.isArray(h.cultivos) && h.cultivos.some(c => 
        (c.especie && c.especie.toLowerCase().includes(cultivoSeleccionado)) ||
        (c.variedad && c.variedad.toLowerCase().includes(cultivoSeleccionado))
      );
      if (!coincideTipo && !coincideEspecie) return false;
    }

    // 2. Búsqueda de texto libre
    if (busqueda) {
      const textoHuerto = (h.nombre_huerto + ' ' + h.localidad + ' ' + (h.tipo_cultivo || '') + ' ' +
        h.cultivos.map(c => c.especie + ' ' + (c.variedad || '')).join(' ')).toLowerCase();
      if (!textoHuerto.includes(busqueda)) return false;
    }

    // 3. Filtros rápidos de cabecera
    if (filtro === 'disponible') {
      return h.cultivos.some(c => c.cosechas && c.cosechas.some(co => co.estado_disponibilidad));
    }
    if (filtro === 'comercial') {
      return h.tipo_huerto && h.tipo_huerto.toLowerCase().includes('comercial');
    }

    return true;
  });

  renderLista(resultado);
  renderMarcadores(resultado);
}

// --- Cerrar modal ---
function initModal() {
  const dialog = document.getElementById('dialogo-detalle');
  document.getElementById('btn-cerrar-detalle').addEventListener('click', () => dialog.close());
  dialog.addEventListener('click', e => { if (e.target === dialog) dialog.close(); });
}

// Función global para popups de Leaflet
window._abrirDetalleId = function(id) {
  const h = huertosData.find(x => x.id_huerto === id);
  if (h) abrirDetalle(h);
};

// --- Módulo de Apartado / Reserva ---
window._abrirApartado = function(idCosecha, especie, huerto, maxCantidad, unidad) {
  const dlgApartar = document.getElementById('dialogo-apartar');
  const inputId = document.getElementById('apartar-id-cosecha');
  const inputCant = document.getElementById('apartar-cantidad');
  const unidadLabel = document.getElementById('apartar-unidad-label');
  const maxLabel = document.getElementById('apartar-max-label');
  const resumen = document.getElementById('apartar-resumen-cultivo');
  const alerta = document.getElementById('alerta-apartado');

  alerta.hidden = true;
  inputId.value = idCosecha;
  inputCant.value = '';
  inputCant.max = maxCantidad;
  unidadLabel.textContent = unidad;
  maxLabel.textContent = `${maxCantidad} ${unidad}`;

  resumen.innerHTML = `
    <strong>🌾 ${especie}</strong>
    <span>Huerto: <em>${huerto}</em></span>
    <span>Disponible: <strong>${maxCantidad} ${unidad}</strong></span>
  `;

  dlgApartar.showModal();
};

function initModalApartar() {
  const dlgApartar = document.getElementById('dialogo-apartar');
  const btnCerrar = document.getElementById('btn-cerrar-apartar');
  const btnCancelar = document.getElementById('btn-cancelar-apartar');
  const form = document.getElementById('form-apartar');
  const alerta = document.getElementById('alerta-apartado');
  const btnConfirmar = document.getElementById('btn-confirmar-apartar');

  const cerrar = () => dlgApartar.close();
  btnCerrar.addEventListener('click', cerrar);
  btnCancelar.addEventListener('click', cerrar);
  dlgApartar.addEventListener('click', e => { if (e.target === dlgApartar) cerrar(); });

  form.addEventListener('submit', function(e) {
    e.preventDefault();
    alerta.hidden = true;
    btnConfirmar.disabled = true;
    btnConfirmar.textContent = 'Procesando apartado…';

    const fd = new FormData(form);

    fetch('../phps/post_apartar_cosecha.php', { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(res => res.json())
      .then(res => {
        btnConfirmar.disabled = false;
        btnConfirmar.textContent = 'Confirmar Apartado';

        if (res.status === 'ok') {
          alerta.className = 'alerta-apartado alerta-apartado--exito';
          alerta.textContent = res.message;
          alerta.hidden = false;
          form.reset();

          // Recargar datos actualizados en segundo plano
          setTimeout(() => {
            dlgApartar.close();
            const dlgDetalle = document.getElementById('dialogo-detalle');
            if (dlgDetalle && dlgDetalle.open) dlgDetalle.close();
            cargarHuertos();
          }, 2500);
        } else {
          alerta.className = 'alerta-apartado alerta-apartado--error';
          alerta.textContent = res.message || 'No se pudo completar el apartado.';
          alerta.hidden = false;
        }
      })
      .catch(() => {
        btnConfirmar.disabled = false;
        btnConfirmar.textContent = 'Confirmar Apartado';
        alerta.className = 'alerta-apartado alerta-apartado--error';
        alerta.textContent = 'Error de conexión con el servidor.';
        alerta.hidden = false;
      });
  });
}

// --- Init ---
document.addEventListener('DOMContentLoaded', () => {
  initMapa();
  initFiltros();
  initModal();
  initModalApartar();
  cargarHuertos();

  // Botón "Mi ubicación"
  document.getElementById('btn-mi-ubicacion').addEventListener('click', () => {
    if (!navigator.geolocation) {
      alert('Tu navegador no soporta geolocalización.');
      return;
    }
    navigator.geolocation.getCurrentPosition(
      pos => {
        miUbicacion = pos.coords;
        mapa.setView([pos.coords.latitude, pos.coords.longitude], 15, { animate: true });
        if (marcadorUsuario) mapa.removeLayer(marcadorUsuario);
        marcadorUsuario = L.marker([pos.coords.latitude, pos.coords.longitude], {
          icon: L.divIcon({
            className: '',
            html: '<div class="marcador-usuario"><div class="marcador-usuario__punto"></div></div>',
            iconSize: [24, 24],
            iconAnchor: [12, 12]
          })
        }).addTo(mapa).bindPopup('Tu ubicación').openPopup();
      },
      () => alert('No se pudo obtener tu ubicación.')
    );
  });
});
