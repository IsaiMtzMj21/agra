/* ==========================================================
   AGRA · Administrar roles: solicitudes de registro y
   roles de los empleados
   ========================================================== */
(function () {
  "use strict";

  var raiz = document.getElementById("roles");
  if (!raiz) return;

  var URL_DATOS = raiz.dataset.urlDatos;
  var URL_SOLICITUD = raiz.dataset.urlSolicitud;
  var URL_ROL = raiz.dataset.urlRol;

  var ICONO_PERSONA =
    '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/></svg>';

  var elSolicitudes = document.getElementById("lista-solicitudes");
  var elVacioSolicitudes = document.getElementById("vacio-solicitudes");
  var elContadorSolicitudes = document.getElementById("contador-solicitudes");
  var elEmpleados = document.getElementById("lista-empleados");
  var elVacioEmpleados = document.getElementById("vacio-empleados");
  var elContadorEmpleados = document.getElementById("contador-empleados");
  var elMensaje = document.getElementById("mensaje");
  var elCargando = document.getElementById("cargando");

  var dlgConfirmar = document.getElementById("dialogo-confirmar");
  var elConfirmarTitulo = document.getElementById("confirmar-titulo");
  var elConfirmarTexto = document.getElementById("confirmar-texto");
  var btnConfirmarSi = document.getElementById("confirmar-si");
  var btnConfirmarNo = document.getElementById("confirmar-no");

  var datos = null;                 // última respuesta del servidor
  var confirmacion = null;          // { si: fn, no: fn } de la ventana abierta
  var temporizadorMensaje = null;

  /* ---------- Utilidades ---------- */

  function crear(etiqueta, clase, texto) {
    var nodo = document.createElement(etiqueta);
    if (clase) nodo.className = clase;
    if (texto !== undefined) nodo.textContent = texto;
    return nodo;
  }

  // "2026-11-03 10:15:00" -> "3 nov 2026" (sin pasar por zona horaria)
  function formatearFecha(texto) {
    var p = String(texto).slice(0, 10).split("-");
    if (p.length !== 3) return texto;
    return new Date(Number(p[0]), Number(p[1]) - 1, Number(p[2]))
      .toLocaleDateString("es-MX", { day: "numeric", month: "short", year: "numeric" })
      .replace(/\./g, "");
  }

  function mostrarMensaje(texto, esOk, temporal) {
    clearTimeout(temporizadorMensaje);
    elMensaje.textContent = texto;
    elMensaje.classList.toggle("mensaje--ok", !!esOk);
    elMensaje.hidden = false;
    if (temporal) {
      temporizadorMensaje = setTimeout(function () { elMensaje.hidden = true; }, 6000);
    }
  }

  function ocultarMensaje() {
    clearTimeout(temporizadorMensaje);
    elMensaje.hidden = true;
  }

  function nombreDeRol(idRol) {
    for (var i = 0; i < datos.roles.length; i++) {
      if (datos.roles[i].id_rol === idRol) return datos.roles[i].nombre_rol;
    }
    return "";
  }

  /* ---------- Comunicación con el servidor ---------- */

  function peticion(url, opciones) {
    return fetch(url, opciones).then(function (respuesta) {
      if (respuesta.status === 401) {
        window.location.href = "login.html";
        return null;
      }
      return respuesta.json().then(function (cuerpo) {
        return { ok: cuerpo.status === "ok", estado: respuesta.status, datos: cuerpo };
      });
    });
  }

  function enviar(url, campos) {
    var formulario = new FormData();
    Object.keys(campos).forEach(function (k) { formulario.append(k, campos[k]); });
    return peticion(url, { method: "POST", body: formulario, credentials: "same-origin" });
  }

  /* ---------- Ventana de confirmación ---------- */

  function confirmar(titulo, texto, alAceptar, alCancelar) {
    elConfirmarTitulo.textContent = titulo;
    elConfirmarTexto.textContent = texto;
    confirmacion = { si: alAceptar, no: alCancelar || function () {}, aceptada: false };
    dlgConfirmar.showModal();
  }

  btnConfirmarSi.addEventListener("click", function () {
    if (confirmacion) confirmacion.aceptada = true;
    dlgConfirmar.close();
  });
  btnConfirmarNo.addEventListener("click", function () { dlgConfirmar.close(); });

  // Se ejecuta al cerrar por cualquier vía (Sí, No o Esc)
  dlgConfirmar.addEventListener("close", function () {
    var actual = confirmacion;
    confirmacion = null;
    if (!actual) return;
    if (actual.aceptada) { actual.si(); } else { actual.no(); }
  });

  /* ---------- Solicitudes ---------- */

  function responderSolicitud(solicitud, decision, botones) {
    ocultarMensaje();
    botones.forEach(function (b) { b.disabled = true; });

    enviar(URL_SOLICITUD, { id_trabajador: solicitud.id_trabajador, decision: decision })
      .then(function (r) {
        if (!r) return;
        if (!r.ok) {
          mostrarMensaje(r.datos.message || "No se pudo guardar la respuesta.");
          botones.forEach(function (b) { b.disabled = false; });
          return;
        }
        mostrarMensaje(r.datos.message, true, true);
        cargar(false);
      })
      .catch(function () {
        mostrarMensaje("No se pudo conectar con el servidor.");
        botones.forEach(function (b) { b.disabled = false; });
      });
  }

  function crearSolicitud(s) {
    var li = crear("li", "persona persona--solicitud");

    var icono = crear("div", "persona__icono");
    icono.insertAdjacentHTML("afterbegin", ICONO_PERSONA);

    var cuerpo = crear("div", "persona__datos");
    cuerpo.appendChild(crear("p", "persona__nombre", s.nombre));
    cuerpo.appendChild(crear("p", "persona__detalle", s.correo));
    cuerpo.appendChild(crear("p", "persona__detalle",
      "Quiere unirse a: " + s.huerto + " · Solicitud del " + formatearFecha(s.fecha_solicitud)));
    cuerpo.appendChild(crear("span", "etiqueta-rol", s.rol));
    if (s.rol === "Invitado") {
      cuerpo.appendChild(crear("p", "persona__aviso", "Al aceptar pasará de Invitado a Jornalero."));
    }

    var acciones = crear("div", "persona__acciones");
    var aceptar = crear("button", "boton boton--verde", "Aceptar");
    aceptar.type = "button";
    aceptar.setAttribute("aria-label", "Aceptar la solicitud de " + s.nombre);
    var rechazar = crear("button", "boton boton--claro", "Rechazar");
    rechazar.type = "button";
    rechazar.setAttribute("aria-label", "Rechazar la solicitud de " + s.nombre);
    var botones = [aceptar, rechazar];

    aceptar.addEventListener("click", function () { responderSolicitud(s, "aceptar", botones); });
    rechazar.addEventListener("click", function () {
      confirmar("Rechazar solicitud",
        "¿Quieres rechazar la solicitud de " + s.nombre + " para " + s.huerto + "?",
        function () { responderSolicitud(s, "rechazar", botones); });
    });

    acciones.appendChild(aceptar);
    acciones.appendChild(rechazar);
    li.appendChild(icono);
    li.appendChild(cuerpo);
    li.appendChild(acciones);
    return li;
  }

  /* ---------- Empleados ---------- */

  function guardarRol(empleado, idRolNuevo, select) {
    ocultarMensaje();
    select.disabled = true;

    enviar(URL_ROL, { id_usuario: empleado.id_usuario, id_rol: idRolNuevo })
      .then(function (r) {
        if (!r) return;
        if (!r.ok) {
          mostrarMensaje(r.datos.message || "No se pudo cambiar el rol.");
          select.value = String(empleado.id_rol);
          select.disabled = false;
          return;
        }
        mostrarMensaje(r.datos.message, true, true);
        cargar(false);
      })
      .catch(function () {
        mostrarMensaje("No se pudo conectar con el servidor.");
        select.value = String(empleado.id_rol);
        select.disabled = false;
      });
  }

  function crearEmpleado(emp, indice) {
    var li = crear("li", "persona");

    var icono = crear("div", "persona__icono");
    icono.insertAdjacentHTML("afterbegin", ICONO_PERSONA);

    var cuerpo = crear("div", "persona__datos");
    cuerpo.appendChild(crear("p", "persona__nombre", emp.nombre));
    cuerpo.appendChild(crear("p", "persona__detalle", emp.correo));
    cuerpo.appendChild(crear("p", "persona__detalle",
      (emp.huertos.length > 1 ? "Huertos: " : "Huerto: ") + emp.huertos.join(", ")));

    // Rol actual y lista desplegable para cambiarlo
    var bloqueRol = crear("div", "persona__rol");
    var idSelect = "rol-empleado-" + indice;
    var etiqueta = crear("label", "", "Rol");
    etiqueta.htmlFor = idSelect;
    var select = crear("select", "persona__select");
    select.id = idSelect;

    var existe = false;
    datos.roles.forEach(function (rol) {
      var opcion = crear("option", "", rol.nombre_rol);
      opcion.value = String(rol.id_rol);
      if (rol.id_rol === emp.id_rol) existe = true;
      select.appendChild(opcion);
    });
    if (!existe) {   // rol que el administrador no puede asignar (se muestra, pero no se puede volver a elegir)
      var actual = crear("option", "", emp.rol);
      actual.value = String(emp.id_rol);
      actual.disabled = true;
      select.insertBefore(actual, select.firstChild);
    }
    select.value = String(emp.id_rol);

    select.addEventListener("change", function () {
      var nuevo = Number(select.value);
      confirmar("Cambiar rol",
        "¿Quieres cambiar el rol de " + emp.nombre + " de " + emp.rol + " a " + nombreDeRol(nuevo) + "?",
        function () { guardarRol(emp, nuevo, select); },
        function () { select.value = String(emp.id_rol); });
    });

    bloqueRol.appendChild(etiqueta);
    bloqueRol.appendChild(select);

    li.appendChild(icono);
    li.appendChild(cuerpo);
    li.appendChild(bloqueRol);
    return li;
  }

  /* ---------- Pintar ---------- */

  function pintarContador(elemento, cantidad) {
    elemento.textContent = String(cantidad);
    elemento.hidden = cantidad === 0;
  }

  function pintar() {
    elSolicitudes.textContent = "";
    datos.solicitudes.forEach(function (s) { elSolicitudes.appendChild(crearSolicitud(s)); });
    elVacioSolicitudes.hidden = datos.solicitudes.length > 0;
    pintarContador(elContadorSolicitudes, datos.solicitudes.length);

    elEmpleados.textContent = "";
    datos.empleados.forEach(function (e, i) { elEmpleados.appendChild(crearEmpleado(e, i)); });
    elVacioEmpleados.hidden = datos.empleados.length > 0;
    pintarContador(elContadorEmpleados, datos.empleados.length);
  }

  function cargar(primeraVez) {
    peticion(URL_DATOS, { credentials: "same-origin", cache: "no-store" })
      .then(function (r) {
        if (!r) return;
        elCargando.hidden = true;
        if (!r.ok) {
          mostrarMensaje(r.datos.message || "No se pudo cargar la información.");
          return;
        }
        datos = r.datos;
        pintar();
      })
      .catch(function () {
        elCargando.hidden = true;
        mostrarMensaje("No se pudo conectar con el servidor.");
      });
  }

  cargar(true);
})();