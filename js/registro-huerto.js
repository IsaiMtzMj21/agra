/* ==========================================================
   AGRA · Registro de huerto y cultivos: validación, selector de ubicación y envío
   ========================================================== */
(function () {
  "use strict";

  var form = document.getElementById("form-huerto");
  if (!form) return;

  // Mixquiahuala de Juárez, Hidalgo
  var CENTRO_MUNICIPIO = [20.2333, -99.2167];

  var elMensaje = document.getElementById("mensaje");
  var botonEnviar = form.querySelector('button[type="submit"]');
  var textoEnviar = botonEnviar.textContent;

  var selDestino = document.getElementById("id_huerto");
  var seccionHuerto = document.getElementById("seccion-huerto");
  var elNotaCultivos = document.getElementById("nota-cultivos");
  var listaCultivos = document.getElementById("lista-cultivos-form");
  var plantilla = document.getElementById("plantilla-cultivo");
  var botonAgregar = document.getElementById("agregar-cultivo");
  var contadorCultivos = 0;

  var inLatitud = document.getElementById("latitud");
  var inLongitud = document.getElementById("longitud");
  var botonUbicacion = document.getElementById("ubicacion");
  var textoUbicacion = document.getElementById("ubicacion-texto");

  var selector = document.getElementById("selector-mapa");
  var avisoSelector = document.getElementById("selector-aviso");
  var botonConfirmar = document.getElementById("btn-confirmar");
  var botonMiUbicacion = document.getElementById("btn-mi-ubicacion");
  var botonCancelar = document.getElementById("btn-cancelar");

  /* ---------- Errores por campo ---------- */

  function valor(id) {
    return document.getElementById(id).value.trim();
  }

  function numero(id) {
    var texto = valor(id).replace(",", ".");
    return /^\d{1,8}(\.\d{1,2})?$/.test(texto) ? parseFloat(texto) : null;
  }

  function limpiarError(id) {
    var error = document.getElementById("error-" + id);
    var control = document.getElementById(id);
    if (error) error.hidden = true;
    if (control) control.removeAttribute("aria-invalid");
  }

  function limpiarErrores() {
    Array.prototype.forEach.call(form.querySelectorAll(".campo__error"), function (p) { p.hidden = true; });
    Array.prototype.forEach.call(form.querySelectorAll("[aria-invalid]"), function (c) {
      c.removeAttribute("aria-invalid");
    });
    elMensaje.hidden = true;
    elMensaje.classList.remove("mensaje--ok");
  }

  // errores: { "id-del-campo": "texto" }; los ids de los cultivos son cultivo-N-campo
  function mostrarErrores(errores) {
    var primero = null;
    Object.keys(errores).forEach(function (id) {
      var control = document.getElementById(id);
      var error = document.getElementById("error-" + id);
      if (!control || !error) return;
      error.textContent = errores[id];
      error.hidden = false;
      if (control.tagName !== "FIELDSET") control.setAttribute("aria-invalid", "true");
      if (!primero) primero = control;
    });
    if (primero) primero.focus();
  }

  function mostrarMensaje(texto, correcto) {
    elMensaje.textContent = texto;
    elMensaje.classList.toggle("mensaje--ok", !!correcto);
    elMensaje.hidden = false;
  }

  // Al corregir un campo (del huerto o de un cultivo) se quita su error
  ["input", "change"].forEach(function (evento) {
    form.addEventListener(evento, function (e) { if (e.target.id) limpiarError(e.target.id); });
  });

  function fechaHoy() {
    var d = new Date();
    function dos(n) { return (n < 10 ? "0" : "") + n; }
    return d.getFullYear() + "-" + dos(d.getMonth() + 1) + "-" + dos(d.getDate());
  }

  function esHuertoExistente() {
    return selDestino.value !== "";
  }

  // Mismas reglas que phps/guardar_huerto.php (el servidor vuelve a validar)
  function validar() {
    var e = {};

    if (!esHuertoExistente()) {
      if (!valor("direccion")) e.direccion = "Escribe la dirección del huerto.";
      if (!valor("ciudad")) e.ciudad = "Escribe la ciudad o el municipio.";
      if (!/^\d{5}$/.test(valor("codigo_postal"))) e.codigo_postal = "El código postal debe tener 5 dígitos.";
      if (inLatitud.value === "" || inLongitud.value === "") e.ubicacion = "Elige la ubicación en el mapa.";
      if (!valor("tipo_cultivo")) e.tipo_cultivo = "Escribe el tipo de cultivo.";
      if (!valor("cultivo_fijo")) e.cultivo_fijo = "Elige si el cultivo es fijo o variable.";

      var minimo = numero("venta_minima");
      var maximo = numero("venta_maxima");
      if (minimo === null) e.venta_minima = "Escribe una cantidad en kg (0 o más).";
      if (maximo === null) {
        e.venta_maxima = "Escribe una cantidad en kg (0 o más).";
      } else if (minimo !== null && maximo < minimo) {
        e.venta_maxima = "El máximo no puede ser menor que el mínimo.";
      }
    }

    Array.prototype.forEach.call(listaCultivos.children, function (fila) {
      var base = "cultivo-" + fila.dataset.n + "-";

      var elegida = fila.querySelector('input[type="radio"]:checked');
      if (!elegida) {
        e[base + "especie"] = "Elige una especie de la lista u «Otro».";
      } else if (elegida.value === "Otro" && !valor(base + "especie_otro")) {
        e[base + "especie_otro"] = "Escribe el nombre de la especie.";
      }

      // La fecha debe ser coherente con el ciclo: ni futura ni de hace más días que el ciclo completo
      var fecha = valor(base + "fecha_siembra");
      var dias = diasDeCiclo(fila);
      if (!fecha) {
        e[base + "fecha_siembra"] = "Elige la fecha de siembra.";
      } else if (fecha > fechaHoy()) {
        e[base + "fecha_siembra"] = "La fecha de siembra no puede ser futura.";
      } else if (dias !== null && fecha < fechaHace(dias)) {
        e[base + "fecha_siembra"] = "Con un ciclo de unos " + dias + " días, la fecha de siembra no puede ser anterior al " +
          formatoFecha(fechaHace(dias)) + ": el cultivo ya habría terminado su ciclo.";
      }
    });
    return e;
  }

  /* ---------- Cultivos del huerto ---------- */

  var MAX_CULTIVOS = Number(form.dataset.maxCultivos);
  var CULTIVOS_ACTUALES = Number(form.dataset.cultivosActuales);
  var DIAS_OTRO = Number(form.dataset.diasOtro);

  // Cuántos cultivos más admite la cuenta (ya registrados + los de este formulario)
  function restantes() {
    return Math.max(0, MAX_CULTIVOS - CULTIVOS_ACTUALES - listaCultivos.children.length);
  }

  // AAAA-MM-DD de hace n días (se comparan como texto)
  function fechaHace(n) {
    var d = new Date();
    d.setDate(d.getDate() - n);
    function dos(x) { return (x < 10 ? "0" : "") + x; }
    return d.getFullYear() + "-" + dos(d.getMonth() + 1) + "-" + dos(d.getDate());
  }

  function formatoFecha(iso) {
    var p = iso.split("-");
    return p[2] + "/" + p[1] + "/" + p[0];
  }

  // Días del ciclo de la especie elegida en esa tarjeta (null si aún no elige)
  function diasDeCiclo(fila) {
    var elegida = fila.querySelector('input[type="radio"]:checked');
    if (!elegida) return null;
    return elegida.value === "Otro" ? DIAS_OTRO : Number(elegida.dataset.dias);
  }

  // Fechas permitidas según el ciclo de la especie
  function actualizarFecha(fila) {
    var campo = fila.querySelector('[data-campo="fecha_siembra"]');
    var ayuda = fila.querySelector(".campo__ayuda");
    var dias = diasDeCiclo(fila);

    campo.max = fechaHoy();
    if (dias === null) {
      campo.removeAttribute("min");
      ayuda.textContent = "Elige primero la especie para ver las fechas permitidas.";
      return;
    }
    campo.min = fechaHace(dias);
    var otra = fila.querySelector('input[value="Otro"]').checked ? " (ciclo estándar para otras especies)" : "";
    ayuda.textContent = "Ciclo aproximado: " + dias + " días" + otra + ". Siembra entre el " +
      formatoFecha(fechaHace(dias)) + " y hoy.";
  }

  function actualizarLimite() {
    var existente = esHuertoExistente();
    var libres = restantes();
    elNotaCultivos.textContent =
      (existente
        ? "Estos cultivos se agregarán al huerto elegido."
        : "Agrega los cultivos que se siembran en este huerto. Puedes hacerlo ahora o después.") +
      " Tu cuenta permite hasta " + MAX_CULTIVOS + " cultivos y tienes " + CULTIVOS_ACTUALES + " registrados. " +
      (libres > 0
        ? "Puedes agregar " + libres + " más."
        : "Ya no hay lugar: confirma la recolección de alguno para liberar espacio.");
    botonAgregar.disabled = libres === 0;
  }

  function renumerar() {
    Array.prototype.forEach.call(listaCultivos.children, function (fila, indice) {
      fila.querySelector(".cultivo-form__titulo").textContent = "Cultivo " + (indice + 1);
      fila.querySelector(".cultivo-form__quitar")
        .setAttribute("aria-label", "Quitar el cultivo " + (indice + 1));
    });
  }

  function agregarCultivo(enfocar) {
    if (restantes() <= 0) return;

    var n = ++contadorCultivos;
    var base = "cultivo-" + n + "-";
    var fila = plantilla.content.firstElementChild.cloneNode(true);
    fila.dataset.n = n;

    var titulo = fila.querySelector(".cultivo-form__titulo");
    titulo.id = base + "titulo";
    fila.setAttribute("aria-labelledby", titulo.id);

    // Especie: grupo de radios y, junto a "Otro", su cuadro de texto
    var grupo = fila.querySelector('[data-grupo="especie"]');
    grupo.id = base + "especie";
    grupo.setAttribute("tabindex", "-1");   // para poder llevar el foco si falta elegir
    var errorGrupo = grupo.querySelector('[data-error="especie"]');
    errorGrupo.id = "error-" + grupo.id;
    grupo.setAttribute("aria-describedby", errorGrupo.id);

    var radios = Array.prototype.slice.call(grupo.querySelectorAll('input[type="radio"]'));
    radios.forEach(function (radio) { radio.name = "cultivos[" + n + "][especie_opcion]"; });

    var textoOtro = grupo.querySelector("[data-otro]");
    textoOtro.id = base + "especie_otro";
    textoOtro.name = "cultivos[" + n + "][especie_otro]";
    var errorOtro = grupo.querySelector('[data-error="especie_otro"]');
    errorOtro.id = "error-" + textoOtro.id;
    textoOtro.setAttribute("aria-describedby", errorOtro.id);

    grupo.addEventListener("change", function (evento) {
      if (evento.target.type !== "radio") return;
      var esOtro = evento.target.value === "Otro";

      // "Otro" habilita su cuadro de texto; cualquier otra opción lo apaga y lo limpia
      textoOtro.disabled = !esOtro;
      if (esOtro) {
        textoOtro.focus();
      } else {
        textoOtro.value = "";
        limpiarError(textoOtro.id);
      }

      // La opción elegida queda resaltada y las demás se atenúan
      radios.forEach(function (radio) {
        radio.closest(".opcion").classList.toggle("opcion--apagada", radio !== evento.target);
      });
      limpiarError(grupo.id);
      actualizarFecha(fila);
    });

    // Resto de campos: id, name (cultivos[n][campo]) y su etiqueta, ayuda y error enlazados
    Array.prototype.forEach.call(fila.querySelectorAll("[data-campo]"), function (control) {
      var campo = control.dataset.campo;
      var id = base + campo;
      var contenedor = control.closest(".campo");
      var error = contenedor.querySelector(".campo__error");
      var ayuda = contenedor.querySelector(".campo__ayuda");

      control.id = id;
      control.name = "cultivos[" + n + "][" + campo + "]";
      contenedor.querySelector("label").htmlFor = id;
      error.id = "error-" + id;
      var describe = error.id;
      if (ayuda) {
        ayuda.id = "ayuda-" + id;
        describe = ayuda.id + " " + describe;
      }
      control.setAttribute("aria-describedby", describe);
    });

    fila.querySelector(".cultivo-form__quitar").addEventListener("click", function () {
      listaCultivos.removeChild(fila);
      renumerar();
      actualizarLimite();
      botonAgregar.focus();
    });

    listaCultivos.appendChild(fila);
    renumerar();
    actualizarFecha(fila);
    actualizarLimite();
    if (enfocar) grupo.querySelector('input[type="radio"]').focus();
  }

  botonAgregar.addEventListener("click", function () { agregarCultivo(true); });

  // Huerto nuevo: datos del huerto + cultivos opcionales. Huerto existente: solo cultivos.
  function aplicarModo() {
    var existente = esHuertoExistente();
    seccionHuerto.hidden = existente;
    seccionHuerto.disabled = existente;   // un fieldset deshabilitado no se valida ni se envía

    textoEnviar = existente ? "Guardar cultivos" : "Finalizar Registro";
    botonEnviar.textContent = textoEnviar;

    if (existente && !listaCultivos.children.length) agregarCultivo(false);
    actualizarLimite();
    limpiarErrores();
  }

  selDestino.addEventListener("change", aplicarModo);

  /* ---------- Selector de ubicación ---------- */

  var mapa = null;
  var marcador = null;
  var punto = null;   // L.LatLng elegido en el mapa (todavía sin confirmar)

  function avisar(texto) {
    avisoSelector.textContent = texto || "";
    avisoSelector.hidden = !texto;
  }

  function crearMapa() {
    if (mapa) return true;
    if (!window.L) {
      avisar("No se pudo cargar el mapa. Revisa tu conexión a internet.");
      return false;
    }

    mapa = L.map("mapa-selector", { center: CENTRO_MUNICIPIO, zoom: 14, minZoom: 6 });

    var calles = L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
      maxZoom: 19,
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    });
    var satelite = L.tileLayer(
      "https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}",
      { maxZoom: 19, attribution: "Imágenes &copy; Esri" }
    );
    calles.addTo(mapa);
    L.control.layers({ "Calles": calles, "Satélite": satelite }, null, { position: "topright" }).addTo(mapa);

    mapa.on("click", function (evento) { colocar(evento.latlng); });
    return true;
  }

  function colocar(latlng) {
    punto = latlng;
    if (!marcador) {
      marcador = L.marker(latlng, { draggable: true }).addTo(mapa);
      marcador.on("dragend", function () { punto = marcador.getLatLng(); });
    } else {
      marcador.setLatLng(latlng);
    }
    botonConfirmar.disabled = false;
    avisar("");
  }

  function abrirSelector() {
    selector.showModal();
    avisar("");
    if (!crearMapa()) return;

    // El mapa se creó con la ventana ya visible; se recalcula su tamaño
    setTimeout(function () {
      mapa.invalidateSize();
      if (inLatitud.value !== "") {
        var previo = L.latLng(parseFloat(inLatitud.value), parseFloat(inLongitud.value));
        colocar(previo);
        mapa.setView(previo, 17);
      }
    }, 0);
  }

  botonUbicacion.addEventListener("click", abrirSelector);
  botonCancelar.addEventListener("click", function () { selector.close(); });

  botonMiUbicacion.addEventListener("click", function () {
    if (!mapa) return;
    if (!navigator.geolocation) {
      avisar("Tu navegador no permite obtener la ubicación. Toca el mapa para elegirla.");
      return;
    }
    avisar("Buscando tu ubicación…");
    navigator.geolocation.getCurrentPosition(
      function (posicion) {
        var actual = L.latLng(posicion.coords.latitude, posicion.coords.longitude);
        colocar(actual);
        mapa.setView(actual, 17);
      },
      function () {
        avisar("No se pudo obtener tu ubicación. Toca el mapa para elegirla.");
      },
      { enableHighAccuracy: true, timeout: 10000 }
    );
  });

  botonConfirmar.addEventListener("click", function () {
    if (!punto) return;
    inLatitud.value = punto.lat.toFixed(6);
    inLongitud.value = punto.lng.toFixed(6);
    textoUbicacion.textContent = punto.lat.toFixed(5) + ", " + punto.lng.toFixed(5);
    botonUbicacion.classList.remove("campo__ubicacion--vacio");
    limpiarError("ubicacion");
    selector.close();
  });

  /* ---------- Envío ---------- */

  aplicarModo();   // el huerto puede venir preseleccionado desde el mapa

  form.addEventListener("submit", function (evento) {
    evento.preventDefault();
    limpiarErrores();

    if (esHuertoExistente() && !listaCultivos.children.length) {
      mostrarMensaje(restantes() === 0
        ? "Tu cuenta ya tiene el máximo de " + MAX_CULTIVOS + " cultivos."
        : "Agrega al menos un cultivo.");
      botonAgregar.focus();
      return;
    }

    var errores = validar();
    if (Object.keys(errores).length) {
      mostrarErrores(errores);
      return;
    }

    botonEnviar.disabled = true;
    botonEnviar.textContent = "Guardando…";

    fetch(form.action, { method: "POST", body: new FormData(form), credentials: "same-origin" })
      .then(function (respuesta) {
        return respuesta.json().then(
          function (datos) { return { codigo: respuesta.status, datos: datos }; },
          function () { throw { tipo: "formato", codigo: respuesta.status }; }
        );
      })
      .then(function (r) {
        if (r.codigo === 401) {
          window.location.href = "login.html";
          return;
        }
        if (r.datos.status === "ok") {
          mostrarMensaje(r.datos.aviso === "cultivos"
            ? "Cultivos agregados correctamente."
            : "Huerto registrado correctamente.", true);
          // Abre el mapa de cultivos mostrando el huerto recién guardado
          setTimeout(function () {
            window.location.href = "cultivos.php?huerto=" + encodeURIComponent(r.datos.id_huerto) +
              "&aviso=" + encodeURIComponent(r.datos.aviso);
          }, 1000);
          return;
        }
        if (r.datos.errores) mostrarErrores(r.datos.errores);
        mostrarMensaje(r.datos.message || "No se pudo guardar.");
        botonEnviar.disabled = false;
        botonEnviar.textContent = textoEnviar;
      })
      .catch(function (error) {
        console.error("AGRA:", error);
        mostrarMensaje(error && error.tipo === "formato"
          ? "El servidor respondió con un formato inesperado (código " + error.codigo + ")."
          : "No se pudo conectar con el servidor.");
        botonEnviar.disabled = false;
        botonEnviar.textContent = textoEnviar;
      });
  });
})();