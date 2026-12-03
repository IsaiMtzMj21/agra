// js/cultivos-data.js — datos de ejemplo compartidos por las dos pantallas.
// Reemplazar por fetch a tu endpoint cuando esté lista la tabla de cultivos.
// estado: 'creciendo' | 'recolectar'
window.AGRO_CULTIVOS = [
    { id: 1, nombre: 'Maíz',      estado: 'creciendo',  siembra: '2026-05-10' },
    { id: 2, nombre: 'Lechuga',   estado: 'recolectar', siembra: '2026-05-05' },
    { id: 3, nombre: 'Zanahoria', estado: 'recolectar', siembra: '2026-06-01' },
    { id: 4, nombre: 'Rábano',    estado: 'recolectar', siembra: '2026-09-17' },
    { id: 5, nombre: 'Tomate',    estado: 'creciendo',  siembra: '2026-10-19' }
];

window.AGRO_MENU = function () {
    const btnMenu = document.getElementById('btnMenu');
    const menu = document.getElementById('menuPrincipal');
    if (!btnMenu || !menu) return;
    btnMenu.addEventListener('click', () => {
        const abierto = !menu.hidden;
        menu.hidden = abierto;
        btnMenu.setAttribute('aria-expanded', String(!abierto));
    });
    document.addEventListener('click', e => {
        if (!menu.hidden && !menu.contains(e.target) && !btnMenu.contains(e.target)) {
            menu.hidden = true;
            btnMenu.setAttribute('aria-expanded', 'false');
        }
    });
};