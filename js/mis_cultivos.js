// js/mis_cultivos.js — pantalla 2: "Mis Cultivos" con filtros, flechas y botón +

(function () {
    'use strict';

    const cultivos = window.AGRO_CULTIVOS || [];
    const ETIQUETAS = { creciendo: 'En crecimiento', recolectar: 'Por recolectar' };
    const NOMBRES_FILTRO = { todos: 'Todos', creciendo: 'En crecimiento', recolectar: 'Por recolectar' };

    const idSeleccionado = new URLSearchParams(window.location.search).get('id');

    const lista = document.getElementById('listaCultivos');
    const vacio = document.getElementById('listaVacia');
    const filtroActual = document.getElementById('filtroActual');
    const botonesFiltro = document.querySelectorAll('.cv-filtro');

    function formatearFecha(iso) {
        const [y, m, d] = iso.split('-').map(Number);
        return new Date(y, m - 1, d)
            .toLocaleDateString('es-GT', { day: 'numeric', month: 'short', year: 'numeric' })
            .replace(/\./g, '');
    }

    function crearItem(c) {
        const li = document.createElement('li');
        li.className = 'cv-item' + (String(c.id) === idSeleccionado ? ' is-seleccionado' : '');

        const foto = document.createElement('div');
        foto.className = 'cv-item__foto';

        const info = document.createElement('div');
        info.className = 'cv-item__info';

        const titulo = document.createElement('h3');
        titulo.textContent = c.nombre;

        const estado = document.createElement('p');
        estado.className = 'cv-estado--' + c.estado;
        estado.textContent = ETIQUETAS[c.estado];

        const fecha = document.createElement('p');
        fecha.textContent = 'Sembrado: ' + formatearFecha(c.siembra);

        info.append(titulo, estado, fecha);

        const flecha = document.createElement('a');
        flecha.className = 'cv-btn-flecha';
        flecha.href = 'detalle_cultivo.php?id=' + encodeURIComponent(c.id);
        flecha.setAttribute('aria-label', 'Ver detalle de ' + c.nombre);
        flecha.innerHTML =
            '<svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" ' +
            'stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
            '<polyline points="9 4 17 12 9 20"></polyline></svg>';

        li.append(foto, info, flecha);
        return li;
    }

    function pintarLista(filtro) {
        lista.innerHTML = '';
        const visibles = cultivos.filter(c => filtro === 'todos' || c.estado === filtro);
        visibles.forEach(c => lista.appendChild(crearItem(c)));
        vacio.hidden = visibles.length > 0;
        filtroActual.textContent = NOMBRES_FILTRO[filtro];
        const sel = lista.querySelector('.is-seleccionado');
        if (sel) sel.scrollIntoView({ block: 'nearest' });
    }

    botonesFiltro.forEach(btn => {
        btn.addEventListener('click', () => {
            botonesFiltro.forEach(b => {
                const activo = b === btn;
                b.classList.toggle('is-active', activo);
                b.setAttribute('aria-selected', activo ? 'true' : 'false');
            });
            pintarLista(btn.dataset.filtro);
        });
    });

    pintarLista('todos');
    window.AGRO_MENU();
})();