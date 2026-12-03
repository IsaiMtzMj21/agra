/* ==========================================================
   AGRA · Carrusel de imágenes (login y registro)
   ========================================================== */
(function () {
  "use strict";

  /* ▶ PARA AGREGAR MÁS IMÁGENES: añade un objeto a esta lista.
       Guarda el archivo en images/carrusel/ y descríbelo en "alt".
       Con una sola imagen no se muestran flechas ni puntos;
       con dos o más, el carrusel avanza solo y aparecen los controles. */
  var IMAGENES = [
    { src: "../img/carrusel/slide-1.jpg", alt: "Imagen 1"},
    { src: "../img/carrusel/slide-2.jpg", alt: "Imagen 2" }
  ];

  var INTERVALO_MS = 2000; // Tiempo entre imágenes

  var carrusel = document.querySelector("[data-carrusel]");
  if (!carrusel || IMAGENES.length === 0) return;

  var total = IMAGENES.length;
  var actual = 0;
  var temporizador = null;
  var reducirMovimiento = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  /* ---------- Imágenes ---------- */
  var pista = document.createElement("div");
  pista.className = "carrusel__pista";

  var slides = IMAGENES.map(function (item, i) {
    var slide = document.createElement("div");
    slide.className = "carrusel__slide";
    slide.setAttribute("role", "group");
    slide.setAttribute("aria-roledescription", "imagen");
    slide.setAttribute("aria-label", (i + 1) + " de " + total);

    var img = document.createElement("img");
    img.src = item.src;
    img.alt = item.alt;
    img.decoding = "async";
    img.loading = i === 0 ? "eager" : "lazy";

    slide.appendChild(img);
    pista.appendChild(slide);
    return slide;
  });
  carrusel.appendChild(pista);

  /* ---------- Controles (solo si hay más de una imagen) ---------- */
  /*var puntos = [];

  if (total > 1) {
    carrusel.appendChild(crearFlecha("anterior", "Imagen anterior", "M15 5l-7 7 7 7", function () {
      mostrar(actual - 1);
      reiniciarTemporizador();
    }));
    carrusel.appendChild(crearFlecha("siguiente", "Imagen siguiente", "M9 5l7 7-7 7", function () {
      mostrar(actual + 1);
      reiniciarTemporizador();
    }));

    var contenedorPuntos = document.createElement("div");
    contenedorPuntos.className = "carrusel__puntos";

    IMAGENES.forEach(function (_, i) {
      var punto = document.createElement("button");
      punto.type = "button";
      punto.className = "carrusel__punto";
      punto.setAttribute("aria-label", "Ir a la imagen " + (i + 1));
      punto.addEventListener("click", function () {
        mostrar(i);
        reiniciarTemporizador();
      });
      puntos.push(punto);
      contenedorPuntos.appendChild(punto);
    });
    carrusel.appendChild(contenedorPuntos);
  }

  function crearFlecha(tipo, etiqueta, trazo, alHacerClic) {
    var boton = document.createElement("button");
    boton.type = "button";
    boton.className = "carrusel__flecha carrusel__flecha--" + tipo;
    boton.setAttribute("aria-label", etiqueta);
    boton.innerHTML =
      '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' + trazo + '"/></svg>';
    boton.addEventListener("click", alHacerClic);
    return boton;
  }*/

  /* ---------- Navegación ---------- */
  function mostrar(indice) {
    actual = (indice + total) % total; // da la vuelta al llegar al final
    pista.style.transform = "translateX(" + (-actual * 100) + "%)";

    slides.forEach(function (slide, i) {
      slide.setAttribute("aria-hidden", i === actual ? "false" : "true");
    });
    puntos.forEach(function (punto, i) {
      punto.setAttribute("aria-current", i === actual ? "true" : "false");
    });
  }

  /* ---------- Avance automático ---------- */
  function iniciarTemporizador() {
    if (total < 2 || reducirMovimiento || temporizador) return;
    temporizador = setInterval(function () {
      mostrar(actual + 1);
    }, INTERVALO_MS);
  }

  function detenerTemporizador() {
    clearInterval(temporizador);
    temporizador = null;
  }

  function reiniciarTemporizador() {
    detenerTemporizador();
    iniciarTemporizador();
  }

  // Se pausa al pasar el cursor, al enfocar un control o al cambiar de pestaña
  carrusel.addEventListener("mouseenter", detenerTemporizador);
  carrusel.addEventListener("mouseleave", iniciarTemporizador);
  carrusel.addEventListener("focusin", detenerTemporizador);
  carrusel.addEventListener("focusout", iniciarTemporizador);
  document.addEventListener("visibilitychange", function () {
    if (document.hidden) {
      detenerTemporizador();
    } else {
      iniciarTemporizador();
    }
  });

  mostrar(0);
  iniciarTemporizador();
})();
