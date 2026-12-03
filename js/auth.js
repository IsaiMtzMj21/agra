/* ==========================================================
   AGRA · Envío de login y registro al servidor (PHP)
   ========================================================== */
(function () {
  "use strict";

  var form = document.querySelector("form[data-auth]");
  if (!form) return;

  var mensaje = document.getElementById("mensaje");
  var boton = form.querySelector('button[type="submit"]');
  var textoOriginal = boton.textContent;

  function mostrar(texto) {
    mensaje.textContent = texto;
    mensaje.hidden = false;
    boton.disabled = false;
    boton.textContent = textoOriginal;
  }

  form.addEventListener("submit", function (evento) {
    evento.preventDefault();
    mensaje.hidden = true;
    boton.disabled = true;
    boton.textContent = "Un momento…";

    fetch(form.action, { method: "POST", body: new FormData(form), credentials: "same-origin" })
      .then(function (respuesta) {
        return respuesta.json().then(
          function (datos) { return datos; },
          function () {
            // El servidor respondió, pero no con JSON (PHP no se ejecutó o hubo un error)
            throw { tipo: "formato", codigo: respuesta.status };
          }
        );
      })
      .then(function (datos) {
        if (datos.status === "ok") {
          window.location.href = datos.redirect;
          return;
        }
        mostrar(datos.message || "Ocurrió un error. Intenta de nuevo.");
      })
      .catch(function (error) {
        console.error("AGRA:", error);
        if (error && error.tipo === "formato") {
          mostrar("El servidor respondió con un formato inesperado (código " + error.codigo +
            "). Revisa que PHP esté activo y que phps/conexion.php exista.");
        } else {
          mostrar("No se pudo conectar con el servidor. Abre la página desde http://localhost/ (Apache/XAMPP), no con doble clic.");
        }
      });
  });
})();