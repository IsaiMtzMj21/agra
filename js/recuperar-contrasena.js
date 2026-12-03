/* ==========================================================
   AGRA · Lógica de Recuperación de Contraseña
   Paso 1: Solicitar código
   Paso 2: Validar código
   Paso 3: Opciones (Cambiar contraseña o Entrar directamente)
   Paso 4: Formulario con requisitos para nueva contraseña
   ========================================================== */

(function () {
  "use strict";

  // Estado en memoria
  var estado = {
    token: null,
    codigo: null,
    correo: null,
    nombre: null
  };

  // Secciones
  var pasoCorreo = document.getElementById("paso-correo");
  var pasoCodigo = document.getElementById("paso-codigo");
  var pasoOpciones = document.getElementById("paso-opciones");
  var pasoNueva = document.getElementById("paso-nueva-contrasena");

  // Formularios y botones
  var formSolicitar = document.getElementById("form-solicitar");
  var formCodigo = document.getElementById("form-codigo");
  var formCambiar = document.getElementById("form-cambiar");

  var msgCorreo = document.getElementById("mensaje-correo");
  var msgCodigo = document.getElementById("mensaje-codigo");
  var msgOpciones = document.getElementById("mensaje-opciones");
  var msgCambio = document.getElementById("mensaje-cambio");

  var correoDestino = document.getElementById("correo-destino");
  var nombreUsuario = document.getElementById("nombre-usuario");

  var btnReenviar = document.getElementById("btn-reenviar");
  var enlaceCambiarCorreo = document.getElementById("enlace-cambiar-correo");
  var btnOpcionCambiar = document.getElementById("btn-opcion-cambiar");
  var btnOpcionEntrar = document.getElementById("btn-opcion-entrar");
  var btnVolverOpciones = document.getElementById("btn-volver-opciones");

  // Requisitos interactivos
  var inputNueva = document.getElementById("nueva-contrasena");
  var inputConfirmar = document.getElementById("confirmar-contrasena");
  var errorCoincidencia = document.getElementById("error-coincidencia");

  var reqLongitud = document.getElementById("req-longitud");
  var reqMayus = document.getElementById("req-mayus");
  var reqMinus = document.getElementById("req-minus");
  var reqNumero = document.getElementById("req-numero");

  function mostrarMensaje(el, texto, esExito) {
    el.textContent = texto;
    el.className = "form__mensaje" + (esExito ? " form__mensaje--exito" : "");
    el.hidden = false;
  }

  function cambiarPaso(pasoActivo) {
    [pasoCorreo, pasoCodigo, pasoOpciones, pasoNueva].forEach(function (sec) {
      sec.hidden = (sec !== pasoActivo);
    });
    // Limpiar alertas
    [msgCorreo, msgCodigo, msgOpciones, msgCambio].forEach(function (m) {
      m.hidden = true;
    });
  }

  /* ----------------------------------------------------
     PASO 1: Solicitar código
  ---------------------------------------------------- */
  formSolicitar.addEventListener("submit", function (e) {
    e.preventDefault();
    var btn = document.getElementById("btn-enviar-codigo");
    var correo = document.getElementById("correo").value.trim();

    btn.disabled = true;
    btn.textContent = "Enviando código…";
    msgCorreo.hidden = true;

    var fd = new FormData();
    fd.append("correo", correo);

    fetch("../phps/solicitar_recuperacion.php", { method: "POST", body: fd })
      .then(function (res) { return res.json(); })
      .then(function (res) {
        btn.disabled = false;
        btn.textContent = "Enviar código";

        if (res.status === "ok") {
          estado.correo = correo;
          estado.token = res.token;
          correoDestino.textContent = correo;

          cambiarPaso(pasoCodigo);

          if (res.demo_codigo) {
            // Notificación amigable en caso de demo / servidor local
            mostrarMensaje(msgCodigo, res.message, true);
            document.getElementById("codigo").value = res.demo_codigo;
          }
        } else {
          mostrarMensaje(msgCorreo, res.message || "Error al solicitar el código.", false);
        }
      })
      .catch(function () {
        btn.disabled = false;
        btn.textContent = "Enviar código";
        mostrarMensaje(msgCorreo, "No se pudo conectar con el servidor.", false);
      });
  });

  /* Reenviar código */
  btnReenviar.addEventListener("click", function () {
    if (!estado.correo) return;
    btnReenviar.disabled = true;
    btnReenviar.textContent = "Reenviando…";

    var fd = new FormData();
    fd.append("correo", estado.correo);

    fetch("../phps/solicitar_recuperacion.php", { method: "POST", body: fd })
      .then(function (res) { return res.json(); })
      .then(function (res) {
        btnReenviar.disabled = false;
        btnReenviar.textContent = "Reenviar código";
        if (res.status === "ok") {
          estado.token = res.token;
          mostrarMensaje(msgCodigo, "Nuevo código enviado.", true);
          if (res.demo_codigo) {
            document.getElementById("codigo").value = res.demo_codigo;
          }
        } else {
          mostrarMensaje(msgCodigo, res.message || "Error al reenviar código.", false);
        }
      })
      .catch(function () {
        btnReenviar.disabled = false;
        btnReenviar.textContent = "Reenviar código";
        mostrarMensaje(msgCodigo, "Error de red al reenviar.", false);
      });
  });

  enlaceCambiarCorreo.addEventListener("click", function (e) {
    e.preventDefault();
    cambiarPaso(pasoCorreo);
  });

  /* ----------------------------------------------------
     PASO 2: Validar código
  ---------------------------------------------------- */
  formCodigo.addEventListener("submit", function (e) {
    e.preventDefault();
    var btn = document.getElementById("btn-validar-codigo");
    var codigo = document.getElementById("codigo").value.trim();

    btn.disabled = true;
    btn.textContent = "Validando…";
    msgCodigo.hidden = true;

    var fd = new FormData();
    fd.append("token", estado.token);
    fd.append("codigo", codigo);

    fetch("../phps/verificar_codigo.php", { method: "POST", body: fd })
      .then(function (res) { return res.json(); })
      .then(function (res) {
        btn.disabled = false;
        btn.textContent = "Validar código";

        if (res.status === "ok") {
          estado.codigo = codigo;
          estado.nombre = res.nombre;
          nombreUsuario.textContent = res.nombre;
          cambiarPaso(pasoOpciones);
        } else {
          mostrarMensaje(msgCodigo, res.message || "Código incorrecto.", false);
        }
      })
      .catch(function () {
        btn.disabled = false;
        btn.textContent = "Validar código";
        mostrarMensaje(msgCodigo, "Error de conexión con el servidor.", false);
      });
  });

  /* ----------------------------------------------------
     PASO 3: Opciones
  ---------------------------------------------------- */
  btnOpcionCambiar.addEventListener("click", function () {
    cambiarPaso(pasoNueva);
  });

  btnVolverOpciones.addEventListener("click", function () {
    cambiarPaso(pasoOpciones);
  });

  // Entrar al sitio directamente sin cambiar contraseña
  btnOpcionEntrar.addEventListener("click", function () {
    btnOpcionEntrar.disabled = true;
    btnOpcionEntrar.textContent = "Iniciando sesión…";

    var fd = new FormData();
    fd.append("token", estado.token);
    fd.append("codigo", estado.codigo);

    fetch("../phps/entrar_con_codigo.php", { method: "POST", body: fd })
      .then(function (res) { return res.json(); })
      .then(function (res) {
        if (res.status === "ok") {
          window.location.href = res.redirect || "home.php";
        } else {
          btnOpcionEntrar.disabled = false;
          btnOpcionEntrar.textContent = "Entrar al sitio directamente";
          mostrarMensaje(msgOpciones, res.message || "No se pudo acceder.", false);
        }
      })
      .catch(function () {
        btnOpcionEntrar.disabled = false;
        btnOpcionEntrar.textContent = "Entrar al sitio directamente";
        mostrarMensaje(msgOpciones, "Error de conexión.", false);
      });
  });

  /* ----------------------------------------------------
     PASO 4: Formulario y requisitos de la nueva contraseña
  ---------------------------------------------------- */
  function validarRequisitos(val) {
    var tieneLongitud = val.length >= 8;
    var tieneMayus = /[A-Z]/.test(val);
    var tieneMinus = /[a-z]/.test(val);
    var tieneNumero = /[0-9]/.test(val);

    reqLongitud.className = tieneLongitud ? "cumplido" : "";
    reqMayus.className = tieneMayus ? "cumplido" : "";
    reqMinus.className = tieneMinus ? "cumplido" : "";
    reqNumero.className = tieneNumero ? "cumplido" : "";

    return tieneLongitud && tieneMayus && tieneMinus && tieneNumero;
  }

  function verificarCoincidencia() {
    var pass = inputNueva.value;
    var conf = inputConfirmar.value;

    if (conf !== "" && pass !== conf) {
      errorCoincidencia.hidden = false;
      inputConfirmar.setCustomValidity("Las contraseñas no coinciden");
      return false;
    } else {
      errorCoincidencia.hidden = true;
      inputConfirmar.setCustomValidity("");
      return true;
    }
  }

  inputNueva.addEventListener("input", function () {
    validarRequisitos(inputNueva.value);
    verificarCoincidencia();
  });

  inputConfirmar.addEventListener("input", verificarCoincidencia);

  formCambiar.addEventListener("submit", function (e) {
    e.preventDefault();

    var pass = inputNueva.value;
    var conf = inputConfirmar.value;

    if (!validarRequisitos(pass)) {
      mostrarMensaje(msgCambio, "Por favor asegúrate de cumplir todos los requisitos de la contraseña.", false);
      return;
    }

    if (pass !== conf) {
      mostrarMensaje(msgCambio, "Las contraseñas no coinciden.", false);
      return;
    }

    var btn = document.getElementById("btn-guardar-contrasena");
    btn.disabled = true;
    btn.textContent = "Guardando cambios…";
    msgCambio.hidden = true;

    var fd = new FormData();
    fd.append("token", estado.token);
    fd.append("codigo", estado.codigo);
    fd.append("contrasena", pass);
    fd.append("confirmar", conf);

    fetch("../phps/cambiar_contrasena_recuperacion.php", { method: "POST", body: fd })
      .then(function (res) { return res.json(); })
      .then(function (res) {
        if (res.status === "ok") {
          mostrarMensaje(msgCambio, "¡Contraseña actualizada con éxito! Redirigiendo…", true);
          setTimeout(function () {
            window.location.href = res.redirect || "home.php";
          }, 1200);
        } else {
          btn.disabled = false;
          btn.textContent = "Guardar y acceder";
          mostrarMensaje(msgCambio, res.message || "Error al actualizar contraseña.", false);
        }
      })
      .catch(function () {
        btn.disabled = false;
        btn.textContent = "Guardar y acceder";
        mostrarMensaje(msgCambio, "Error de red al actualizar la contraseña.", false);
      });
  });

})();

