/* ==========================================================
   AGRA · Administrar cultivos: mapa de huertos y lista de cultivos
   ========================================================== */
(function () {
  "use strict";

  // Mixquiahuala de Juárez, Hidalgo
  var CENTRO_MUNICIPIO = [20.2333, -99.2167];
  var ZOOM_MUNICIPIO = 13;

  var ESTILO_HUERTO = { color: "#1a7f37", weight: 2, fillColor: "#86c98f", fillOpacity: 0.55 };
  var ESTILO_ACTIVO = { color: "#0b4f8a", weight: 4, fillColor: "#86c98f", fillOpacity: 0.8 };

  var ICONO_BROTE =
    '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21v-9"/>' +
    '<path d="M12 12C12 8 9 5.5 5 5.5 5 9.5 8 12 12 12z"/>' +
    '<path d="M12 14c0-3.2 2.4-5.5 6-5.5 0 3.5-2.6 5.5-6 5.5z"/></svg>';
  var ICONO_FLECHA = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 4l8 8-8 8"/></svg>';

  var elLista = document.getElementById("lista-cultivos");
  var elMensaje = document.getElementById("mensaje-lista");
  var elFiltroActual = document.getElementById("filtro-actual");
  var elAvisoMapa = document.getElementById("aviso-mapa");
  var botonesFiltro = Array.prototype.slice.call(document.querySelectorAll("[data-filtro]"));

  var mapa = null;
  var huertos = {};        // id_huerto -> { datos, poligono, grupo }
  var cultivos = [];
  var filtro = "todos";
  var idHuertoActivo = null;

  /* ---------- Utilidades ---------- */

  function crear(etiqueta, clase, texto) {
    var nodo = document.createElement(etiqueta);
    if (clase) nodo.className = clase;
    if (texto !== undefined) nodo.textContent = texto;
    return nodo;
  }

  // "2026-05-10" -> "10 may 2026" (sin pasar por zona horaria)
  function formatearFecha(texto) {
    var p = String(texto).split("-");
    if (p.length !== 3) return texto;
    var fecha = new Date(Number(p[0]), Number(p[1]) - 1, Number(p[2]));
    return fecha.toLocaleDateString("es-MX", { day: "numeric", month: "short", year: "numeric" })
      .replace(/\./g, "");
  }

  var temporizadorAviso = null;

  // Aviso sobre el mapa, en la parte baja; si es temporal se oculta solo
  function mostrarAviso(texto, temporal) {
    elAvisoMapa.textContent = texto;
    elAvisoMapa.classList.add("mapa__aviso--abajo");
    elAvisoMapa.hidden = false;
    clearTimeout(temporizadorAviso);
    if (temporal) {
      temporizadorAviso = setTimeout(function () { elAvisoMapa.hidden = true; }, 5000);
    }
  }

  function mostrarMensaje(texto, esError) {
    elMensaje.textContent = texto;
    elMensaje.classList.toggle("lista__mensaje--error", !!esError);
    elMensaje.hidden = false;
  }

  /* ---------- Mapa ---------- */

  function crearMapa() {
    var contenedor = document.getElementById("mapa");

    if (!window.L) {
      elAvisoMapa.textContent = "No se pudo cargar el mapa. Revisa tu conexión a internet.";
      elAvisoMapa.hidden = false;
      return null;
    }

    var m = L.map(contenedor, { center: CENTRO_MUNICIPIO, zoom: ZOOM_MUNICIPIO, minZoom: 10 });

    var calles = L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
      maxZoom: 19,
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    });
    var satelite = L.tileLayer(
      "https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}",
      { maxZoom: 19, attribution: "Imágenes &copy; Esri" }
    );

    calles.addTo(m);
    L.control.layers({ "Calles": calles, "Satélite": satelite }, null, { position: "topright" }).addTo(m);
    return m;
  }

  // Contenido del globo del huerto (se arma con DOM para no insertar texto como HTML)
  function crearPopup(huerto) {
    var caja = crear("div", "popup-huerto");
    caja.appendChild(crear("h3", "", huerto.nombre));
    var detalle = huerto.localidad;
    if (huerto.superficie) detalle += " · " + huerto.superficie + " m²";
    caja.appendChild(crear("p", "", detalle));
    if (huerto.tipo_cultivo) {
      var tipo = "Tipo de cultivo: " + huerto.tipo_cultivo;
      if (huerto.cultivo_fijo) tipo += " (" + huerto.cultivo_fijo.toLowerCase() + ")";
      caja.appendChild(crear("p", "", tipo));
    }

    var propios = cultivos.filter(function (c) { return c.id_huerto === huerto.id_huerto; });
    if (propios.length) {
      var ul = crear("ul");
      propios.forEach(function (c) { ul.appendChild(crear("li", "", c.especie)); });
      caja.appendChild(ul);
    } else {
      caja.appendChild(crear("p", "", "Sin cultivos registrados."));
    }

    var enlace = crear("a", "popup-huerto__enlace", "Agregar cultivos");
    enlace.href = "registrar-huerto.php?desde=cultivos&huerto=" + encodeURIComponent(huerto.id_huerto);
    caja.appendChild(enlace);
    return caja;
  }

  function dibujarHuertos(lista) {
    if (!mapa || !lista.length) return;

    var todos = L.featureGroup();
    lista.forEach(function (h) {
      var poligono = L.polygon(h.limite, ESTILO_HUERTO);
      // Punto central: así el huerto se ve aunque el mapa esté alejado
      var punto = L.circleMarker([h.lat, h.lng], {
        radius: 6, color: "#ffffff", weight: 2, fillColor: "#1a7f37", fillOpacity: 1
      });
      var grupo = L.featureGroup([poligono, punto]);
      grupo.bindPopup(crearPopup(h), { autoPan: false });
      grupo.addTo(mapa);
      todos.addLayer(grupo);
      huertos[h.id_huerto] = { datos: h, poligono: poligono, grupo: grupo };
    });

    mapa.fitBounds(todos.getBounds().pad(0.4), { maxZoom: 17 });
  }

  function resaltarHuerto(id) {
    Object.keys(huertos).forEach(function (clave) {
      huertos[clave].poligono.setStyle(String(clave) === String(id) ? ESTILO_ACTIVO : ESTILO_HUERTO);
    });
    idHuertoActivo = id;
  }

  function irAlHuerto(id) {
    var h = huertos[id];
    if (!mapa || !h) return;
    resaltarHuerto(id);
    mapa.fitBounds(h.poligono.getBounds().pad(1.5), { maxZoom: 18 });
    h.grupo.openPopup(L.latLng(h.datos.lat, h.datos.lng));
  }

  /* ---------- Lista ---------- */

  function crearTarjeta(c) {
    var li = crear("li", "cultivo");
    li.dataset.idCultivo = c.id_cultivo;
    li.dataset.idHuerto = c.id_huerto;
    if (idHuertoActivo === c.id_huerto) li.classList.add("cultivo--activo");

    // Zona izquierda: ver el huerto de este cultivo en el mapa
    var info = crear("button", "cultivo__info");
    info.type = "button";
    info.setAttribute("aria-label", "Ver " + c.especie + " en el mapa");

    var foto = crear("span", "cultivo__foto");
    foto.insertAdjacentHTML("afterbegin", ICONO_BROTE);

    var texto = crear("span", "cultivo__texto");
    texto.appendChild(crear("span", "cultivo__nombre", c.especie));
    texto.appendChild(crear("span", "cultivo__estado cultivo__estado--" + c.estado_clave, c.estado));
    texto.appendChild(crear("span", "cultivo__fecha", "Sembrado: " + formatearFecha(c.fecha_siembra)));

    info.appendChild(foto);
    info.appendChild(texto);
    info.addEventListener("click", function () { irAlHuerto(c.id_huerto); });

    // Flecha: abre el calendario y la confirmación de acciones de este cultivo
    var ir = crear("a", "cultivo__ir");
    ir.href = "prediccion.php?cultivo=" + encodeURIComponent(c.id_cultivo);
    ir.setAttribute("aria-label", "Abrir detalles de " + c.especie);
    ir.insertAdjacentHTML("afterbegin", ICONO_FLECHA);

    li.appendChild(info);
    li.appendChild(ir);
    return li;
  }

  function pintarLista() {
    var visibles = cultivos.filter(function (c) {
      return filtro === "todos" || c.estado_clave === filtro;
    });

    elLista.textContent = "";
    visibles.forEach(function (c) { elLista.appendChild(crearTarjeta(c)); });

    if (visibles.length) {
      elMensaje.hidden = true;
    } else if (!cultivos.length) {
      mostrarMensaje("Aún no tienes cultivos registrados. Con el botón + puedes registrar un huerto y sus cultivos.");
    } else {
      mostrarMensaje("No hay cultivos con este estado.");
    }
  }

  // Al venir de "Registro de huerto" (?huerto=ID&aviso=huerto|cultivos) el mapa se acerca a ese huerto
  function enfocarHuertoNuevo() {
    var parametros = new URLSearchParams(window.location.search);
    var id = parametros.get("huerto");
    if (id === null) return;
    var aviso = parametros.get("aviso");
    window.history.replaceState(null, "", window.location.pathname);
    if (huertos[id]) {
      irAlHuerto(Number(id));
      mostrarAviso(aviso === "cultivos"
        ? "Cultivos agregados correctamente."
        : "Huerto registrado correctamente.", true);
    }
  }

  function cambiarFiltro(nuevo, texto) {
    filtro = nuevo;
    botonesFiltro.forEach(function (b) {
      b.setAttribute("aria-pressed", String(b.dataset.filtro === nuevo));
    });
    elFiltroActual.textContent = texto;
    pintarLista();
  }

  botonesFiltro.forEach(function (boton) {
    boton.addEventListener("click", function () {
      cambiarFiltro(boton.dataset.filtro, boton.textContent);
    });
  });

  /* ---------- Carga de datos ---------- */

  function cargar() {
    mostrarMensaje("Cargando cultivos…");

    fetch(elMensaje.dataset.url, { credentials: "same-origin", cache: "no-store" })
      .then(function (respuesta) {
        if (respuesta.status === 401) {
          window.location.href = "login.html";
          return null;
        }
        return respuesta.json();
      })
      .then(function (datos) {
        if (!datos) return;
        if (datos.status !== "ok") {
          mostrarMensaje(datos.message || "No se pudieron cargar los cultivos.", true);
          return;
        }
        cultivos = datos.cultivos;
        dibujarHuertos(datos.huertos);   // después de cargar cultivos: el globo lista sus cultivos
        pintarLista();
        if (!datos.huertos.length && mapa) {
          mostrarAviso("Aún no tienes huertos registrados. Se muestra Mixquiahuala de Juárez.", false);
        }
        enfocarHuertoNuevo();
      })
      .catch(function () {
        mostrarMensaje("No se pudo conectar con el servidor.", true);
      });
  }

  mapa = crearMapa();
  cargar();
})();