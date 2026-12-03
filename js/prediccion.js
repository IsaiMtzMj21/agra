/* ==========================================================
   AGRA · Predicción de cosecha: calendario, confirmación de
   acciones y confirmación de recolección
   ========================================================== */
(function () {
  "use strict";

  var raiz = document.getElementById("prediccion");
  if (!raiz) return;

  var ID_CULTIVO = raiz.dataset.id;
  var URL_DATOS = raiz.dataset.urlDatos;
  var URL_ACCION = raiz.dataset.urlAccion;
  var URL_RECOLECCION = raiz.dataset.urlRecoleccion;
  var URL_MAPA = raiz.dataset.urlMapa;

  var ORDEN = ["Cuidado", "Fumigado", "Cosechado"];
  var NOMBRES = { Cuidado: "Mantenimiento y cuidado", Fumigado: "Fumigación", Cosechado: "Cosechado" };

  var ICONOS = {
    sembrado: '<path d="M12 21v-9"/><path d="M12 12C12 8 9 5.5 5 5.5 5 9.5 8 12 12 12z"/><path d="M12 14c0-3.2 2.4-5.5 6-5.5 0 3.5-2.6 5.5-6 5.5z"/>',
    cuidado: '<path d="M12 3s6 6.2 6 10.5A6 6 0 0 1 6 13.5C6 9.2 12 3 12 3z"/>',
    fumigado: '<path d="M6.5 15a3.5 3.5 0 0 1 .3-7 5 5 0 0 1 9.6 1.2A3 3 0 0 1 16.5 15z"/><path d="M9 18.5v1.5M12 18.5v1.5M15 18.5v1.5"/>',
    cosechado: '<path d="M4 10h16l-1.6 9a1.5 1.5 0 0 1-1.5 1.2H7.1A1.5 1.5 0 0 1 5.6 19L4 10z"/><path d="M8 10l3-6M16 10l-3-6"/>'
  };

  var elResumen = document.getElementById("resumen");
  var elContenido = document.getElementById("contenido");
  var elEtapas = document.getElementById("etapas");
  var elMensaje = document.getElementById("mensaje");
  var botonesAccion = Array.prototype.slice.call(document.querySelectorAll("[data-accion]"));

  var dlgAccion = document.getElementById("dialogo-accion");
  var elAccionTitulo = document.getElementById("accion-titulo");
  var elAccionPregunta = document.getElementById("accion-pregunta");
  var elAccionPendientes = document.getElementById("accion-pendientes");
  var btnAccionSi = document.getElementById("accion-si");
  var btnAccionNo = document.getElementById("accion-no");

  var dlgRecoleccion = document.getElementById("dialogo-recoleccion");
  var elRecoleccionPregunta = document.getElementById("recoleccion-pregunta");
  var elRecoleccionError = document.getElementById("recoleccion-error");
  var btnRecoleccionSi = document.getElementById("recoleccion-si");
  var btnRecoleccionNo = document.getElementById("recoleccion-no");

  var dlgListo = document.getElementById("dialogo-listo");
  var btnListo = document.getElementById("listo-aceptar");

  var datos = null;            // última respuesta del servidor
  var accionActiva = null;     // { accion, pendientes }
  var temporizadorMensaje = null;

  /* ---------- Utilidades ---------- */

  function crear(etiqueta, clase, texto) {
    var nodo = document.createElement(etiqueta);
    if (clase) nodo.className = clase;
    if (texto !== undefined) nodo.textContent = texto;
    return nodo;
  }

  function formatearFecha(texto) {
    var p = String(texto).slice(0, 10).split("-");
    if (p.length !== 3) return texto;
    return new Date(Number(p[0]), Number(p[1]) - 1, Number(p[2]))
      .toLocaleDateString("es-MX", { day: "numeric", month: "short", year: "numeric" })
      .replace(/\./g, "");
  }

  // Días entre hoy y la fecha (negativo = ya pasó)
  function diasHasta(texto) {
    var p = String(texto).slice(0, 10).split("-");
    var fecha = new Date(Number(p[0]), Number(p[1]) - 1, Number(p[2]));
    var ahora = new Date();
    var hoy = new Date(ahora.getFullYear(), ahora.getMonth(), ahora.getDate());
    return Math.round((fecha - hoy) / 86400000);
  }

  function textoRelativo(dias) {
    if (dias === 0) return "hoy";
    if (dias === 1) return "mañana";
    if (dias === -1) return "ayer";
    return dias > 0 ? "en " + dias + " días" : "hace " + Math.abs(dias) + " días";
  }

  function mostrarMensaje(texto, esOk, temporal) {
    clearTimeout(temporizadorMensaje);
    elMensaje.textContent = texto;
    elMensaje.classList.toggle("mensaje--ok", !!esOk);
    elMensaje.hidden = false;
    if (temporal) {
      temporizadorMensaje = setTimeout(function () { elMensaje.hidden = true; }, 5000);
    }
  }

  function ocultarMensaje() {
    clearTimeout(temporizadorMensaje);
    elMensaje.hidden = true;
  }

  function etapaPorClave(clave) {
    for (var i = 0; i < datos.etapas.length; i++) {
      if (datos.etapas[i].clave === clave) return datos.etapas[i];
    }
    return null;
  }

  function estaHecha(accion) {
    var etapa = etapaPorClave(accion.toLowerCase());
    return !!(etapa && etapa.realizada);
  }

  /* ---------- Pintar la pantalla ---------- */

  function pintarResumen() {
    var c = datos.cultivo;
    elResumen.textContent = "";

    var titulo = crear("h2", "resumen__nombre", c.especie);
    titulo.id = "resumen-nombre";
    elResumen.appendChild(titulo);
    elResumen.appendChild(crear("span", "pastilla pastilla--" + c.estado_clave, c.estado));
    elResumen.appendChild(crear("p", "resumen__datos",
      "Sembrado: " + formatearFecha(c.fecha_siembra) + " · Ubicado en: " + c.huerto.direccion));
  }

  function pintarBotones() {
    botonesAccion.forEach(function (boton) {
      var accion = boton.dataset.accion;
      var hecha = estaHecha(accion);
      boton.disabled = hecha;
      boton.classList.toggle("boton-accion--hecho", hecha);
      if (hecha) {
        boton.setAttribute("aria-label", accion + ", ya confirmado");
      } else {
        boton.removeAttribute("aria-label");
      }
    });
  }

  function crearFilaEtapa(etapa) {
    var esActual = etapa.clave === datos.etapa_actual;
    var clase = "etapa" + (etapa.realizada ? " etapa--hecha" : "") + (esActual ? " etapa--actual" : "");
    var li = crear("li", clase);

    var icono = crear("div", "etapa__icono");
    icono.insertAdjacentHTML("afterbegin",
      '<svg viewBox="0 0 24 24" aria-hidden="true">' + ICONOS[etapa.clave] + "</svg>");

    var cuerpo = crear("div", "etapa__cuerpo");
    var nombre = crear("h3", "etapa__nombre", etapa.nombre);
    if (esActual) nombre.appendChild(crear("span", "etapa__actual", "Estado actual"));
    cuerpo.appendChild(nombre);

    var fecha;
    if (etapa.realizada) {
      fecha = crear("p", "etapa__fecha", "Realizado el " + formatearFecha(etapa.fecha_realizada));
    } else {
      var dias = diasHasta(etapa.fecha_estimada);
      fecha = crear("p", "etapa__fecha" + (dias < 0 ? " etapa__fecha--atrasada" : ""),
        "Aprox. " + formatearFecha(etapa.fecha_estimada) + " · " + textoRelativo(dias));
    }
    cuerpo.appendChild(fecha);
    cuerpo.appendChild(crear("p", "etapa__desc", etapa.descripcion));

    li.appendChild(icono);
    li.appendChild(cuerpo);

    // El botón solo aparece cuando el estado actual es "Cosechado"
    if (etapa.clave === "cosechado" && esActual && datos.puede_confirmar_recoleccion) {
      var lado = crear("div", "etapa__lado");
      var boton = crear("button", "boton boton--verde", "Confirmar recolección");
      boton.type = "button";
      boton.addEventListener("click", abrirRecoleccion);
      lado.appendChild(boton);
      li.appendChild(lado);
    }
    return li;
  }

  function pintar() {
    pintarResumen();
    pintarBotones();
    elEtapas.textContent = "";
    datos.etapas.forEach(function (etapa) { elEtapas.appendChild(crearFilaEtapa(etapa)); });
    elContenido.hidden = false;
  }

  /* ---------- Comunicación con el servidor ---------- */

  function peticion(url, opciones) {
    return fetch(url, opciones).then(function (respuesta) {
      if (respuesta.status === 401) {
        window.location.href = "login.html";
        return null;
      }
      return respuesta.json().then(function (cuerpo) {
        return { ok: cuerpo.status === "ok", datos: cuerpo };
      });
    });
  }

  function enviar(url, campos) {
    var formulario = new FormData();
    Object.keys(campos).forEach(function (k) { formulario.append(k, campos[k]); });
    return peticion(url, { method: "POST", body: formulario, credentials: "same-origin" });
  }

  function cargar() {
    peticion(URL_DATOS + "?cultivo=" + encodeURIComponent(ID_CULTIVO), {
      credentials: "same-origin", cache: "no-store"
    })
      .then(function (r) {
        if (!r) return;
        if (!r.ok) {
          document.getElementById("resumen-nombre").textContent = "No se pudo abrir el cultivo";
          mostrarMensaje(r.datos.message || "No se pudo cargar el cultivo.");
          return;
        }
        datos = r.datos;
        pintar();
      })
      .catch(function () {
        document.getElementById("resumen-nombre").textContent = "No se pudo abrir el cultivo";
        mostrarMensaje("No se pudo conectar con el servidor.");
      });
  }

  /* ---------- Confirmar una acción ---------- */

  function abrirAccion(accion) {
    ocultarMensaje();
    var posicion = ORDEN.indexOf(accion);
    var pendientes = ORDEN.slice(0, posicion).filter(function (a) { return !estaHecha(a); });
    accionActiva = { accion: accion, pendientes: pendientes };

    elAccionTitulo.textContent = "Confirmar: " + NOMBRES[accion];
    elAccionPendientes.textContent = "";
    if (pendientes.length) {
      elAccionPregunta.textContent = "Para confirmar «" + NOMBRES[accion] +
        "» también deben haberse realizado las acciones anteriores. ¿Se realizaron?";
      pendientes.forEach(function (a) { elAccionPendientes.appendChild(crear("li", "", NOMBRES[a])); });
    } else {
      elAccionPregunta.textContent = "¿Confirmas que ya se realizó «" + NOMBRES[accion] + "»?";
    }
    btnAccionSi.disabled = false;
    dlgAccion.showModal();
  }

  botonesAccion.forEach(function (boton) {
    boton.addEventListener("click", function () { abrirAccion(boton.dataset.accion); });
  });

  btnAccionNo.addEventListener("click", function () { dlgAccion.close(); });

  btnAccionSi.addEventListener("click", function () {
    if (!accionActiva) return;
    var campos = { id_cultivo: ID_CULTIVO, accion: accionActiva.accion };
    if (accionActiva.pendientes.length) campos.anteriores = "1";

    btnAccionSi.disabled = true;
    enviar(URL_ACCION, campos)
      .then(function (r) {
        dlgAccion.close();
        if (!r) return;
        if (!r.ok) {
          mostrarMensaje(r.datos.message || "No se pudo guardar la acción.");
          return;
        }
        datos = r.datos.prediccion;
        pintar();
        mostrarMensaje("Estado actualizado: " + NOMBRES[accionActiva.accion] + " confirmado.", true, true);
      })
      .catch(function () {
        dlgAccion.close();
        mostrarMensaje("No se pudo conectar con el servidor.");
      });
  });

  /* ---------- Confirmar la recolección ---------- */

  function abrirRecoleccion() {
    ocultarMensaje();
    elRecoleccionError.hidden = true;
    elRecoleccionPregunta.textContent =
      "¿Quieres confirmar que con este cultivo (" + datos.cultivo.especie + ", ubicado en " +
      datos.cultivo.huerto.direccion + ") ya se realizaron las siguientes acciones?";
    btnRecoleccionSi.disabled = false;
    dlgRecoleccion.showModal();
  }

  btnRecoleccionNo.addEventListener("click", function () { dlgRecoleccion.close(); });

  btnRecoleccionSi.addEventListener("click", function () {
    btnRecoleccionSi.disabled = true;
    elRecoleccionError.hidden = true;

    enviar(URL_RECOLECCION, { id_cultivo: ID_CULTIVO })
      .then(function (r) {
        if (!r) return;
        if (!r.ok) {
          elRecoleccionError.textContent = r.datos.message || "No se pudo confirmar la recolección.";
          elRecoleccionError.hidden = false;
          btnRecoleccionSi.disabled = false;
          return;
        }
        dlgRecoleccion.close();
        dlgListo.showModal();
      })
      .catch(function () {
        elRecoleccionError.textContent = "No se pudo conectar con el servidor.";
        elRecoleccionError.hidden = false;
        btnRecoleccionSi.disabled = false;
      });
  });

  // El cultivo ya no existe: tanto "Aceptar" como cerrar la ventana vuelven al mapa
  function volverAlMapa() { window.location.href = URL_MAPA; }
  btnListo.addEventListener("click", volverAlMapa);
  dlgListo.addEventListener("close", volverAlMapa);

  cargar();
})();