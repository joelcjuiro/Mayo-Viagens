/* Elegir imágenes que ya están subidas (solo imágenes de tours), en vez de subirlas otra vez */
(function () {
    'use strict';
    var form = document.getElementById('tourForm');
    if (!form || !form.dataset.biblioteca) { return; }
    var cache = null, modal = null, destino = null, elegidas = [];

    function el(tag, cls, txt) { var e = document.createElement(tag); if (cls) { e.className = cls; } if (txt) { e.textContent = txt; } return e; }

    function cargar() {
        if (cache) { return Promise.resolve(cache); }
        return fetch(form.dataset.biblioteca, { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (d) { cache = d.imagenes || []; return cache; });
    }

    function cerrar() {
        if (modal) { modal.remove(); modal = null; }
        document.documentElement.classList.remove('lib-open');
        if (destino) { var b = destino.querySelector('.up-lib'); if (b) { b.focus(); } }
    }

    function abrir(root) {
        destino = root; elegidas = [];
        var up = root._up;
        var libres = up.libres();
        var enUso = up.rutas();

        modal = el('div', 'lib-modal');
        modal.setAttribute('role', 'dialog'); modal.setAttribute('aria-modal', 'true'); modal.setAttribute('aria-label', 'Mis imágenes ya subidas');
        var caja = el('div', 'lib-box');
        var cab = el('div', 'lib-head');
        cab.appendChild(el('h3', '', 'Mis imágenes ya subidas'));
        var x = el('button', 'lib-x', '×'); x.type = 'button'; x.setAttribute('aria-label', 'Cerrar'); x.addEventListener('click', cerrar); cab.appendChild(x);
        var buscar = el('input', 'lib-search'); buscar.type = 'search'; buscar.placeholder = 'Buscar por nombre o por tour…'; buscar.setAttribute('aria-label', 'Buscar');
        var info = el('p', 'lib-info');
        var grid = el('div', 'lib-grid');
        var pie = el('div', 'lib-foot');
        var ok = el('button', 'btn-admin', 'Agregar'); ok.type = 'button'; ok.disabled = true;
        var cancel = el('button', 'btn-ghost', 'Cancelar'); cancel.type = 'button'; cancel.addEventListener('click', cerrar);
        pie.appendChild(cancel); pie.appendChild(ok);
        caja.appendChild(cab); caja.appendChild(buscar); caja.appendChild(info); caja.appendChild(grid); caja.appendChild(pie);
        modal.appendChild(caja); document.body.appendChild(modal);
        document.documentElement.classList.add('lib-open');
        modal.addEventListener('click', function (e) { if (e.target === modal) { cerrar(); } });
        modal.addEventListener('keydown', function (e) { if (e.key === 'Escape') { cerrar(); } });

        function resumen() {
            ok.disabled = elegidas.length === 0;
            ok.textContent = elegidas.length ? 'Agregar ' + elegidas.length + (elegidas.length === 1 ? ' imagen' : ' imágenes') : 'Agregar';
            info.textContent = libres > 0 ? 'Puedes elegir hasta ' + libres + ' más. Toca las imágenes para marcarlas.' : 'Ya no hay espacio: quita alguna imagen primero.';
        }

        function pintar(filtro) {
            grid.innerHTML = '';
            var q = (filtro || '').toLowerCase();
            var lista = cache.filter(function (i) { return !q || (i.nombre + ' ' + i.usada.join(' ')).toLowerCase().indexOf(q) !== -1; });
            if (!lista.length) { grid.appendChild(el('p', 'lib-empty', cache.length ? 'No hay imágenes con ese nombre.' : 'Todavía no hay imágenes subidas.')); return; }
            lista.forEach(function (i) {
                var ya = enUso.indexOf(i.ruta) !== -1;
                var marcada = elegidas.some(function (e) { return e.ruta === i.ruta; });
                var item = el('div', 'lib-item');
                var c = el('button', 'lib-card' + (marcada ? ' sel' : '') + (ya ? ' ya' : ''));
                c.type = 'button'; c.disabled = ya; c.setAttribute('aria-pressed', marcada ? 'true' : 'false'); c.title = i.nombre;
                var im = el('img'); im.src = i.url; im.alt = ''; im.loading = 'lazy'; im.decoding = 'async'; im.width = 160; im.height = 100;
                c.appendChild(im);
                c.appendChild(el('span', 'lib-check', '✓'));
                var pie2 = el('span', 'lib-meta');
                pie2.appendChild(el('b', '', i.nombre.length > 18 ? i.nombre.slice(0, 16) + '…' : i.nombre));
                pie2.appendChild(el('small', '', ya ? 'Ya está en esta galería' : (i.usada.length ? 'En: ' + i.usada.join(', ') : 'Sin usar') + ' · ' + i.kb + ' KB'));
                c.appendChild(pie2);
                c.addEventListener('click', function () {
                    var pos = elegidas.findIndex(function (e) { return e.ruta === i.ruta; });
                    if (pos !== -1) { elegidas.splice(pos, 1); }
                    else if (elegidas.length < libres) { elegidas.push(i); }
                    else { return; }
                    c.classList.toggle('sel', pos === -1); c.setAttribute('aria-pressed', pos === -1 ? 'true' : 'false'); resumen();
                });
                item.appendChild(c);

                // Eliminar: solo administradores, solo imágenes subidas desde el panel y que ningún tour use
                if (form.dataset.puedeBorrar === '1' && i.ruta.indexOf('uploads/tours/') === 0 && !i.usada.length && !ya) {
                    var del = el('button', 'lib-del', '🗑'); del.type = 'button'; del.title = 'Eliminar esta imagen'; del.setAttribute('aria-label', 'Eliminar ' + i.nombre);
                    del.addEventListener('click', function (e) {
                        e.stopPropagation();
                        if (!window.confirm('¿Eliminar «' + i.nombre + '» definitivamente? Ya no se podrá usar y no se puede deshacer.')) { return; }
                        del.disabled = true;
                        fetch(form.dataset.bibliotecaBorrar, {
                            method: 'DELETE',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value },
                            body: JSON.stringify({ ruta: i.ruta })
                        }).then(function (r) { return r.json().catch(function () { return { ok: false, message: 'Error del servidor (' + r.status + ').' }; }); })
                          .then(function (d) {
                              if (d.ok) {
                                  cache = cache.filter(function (x) { return x.ruta !== i.ruta; });
                                  elegidas = elegidas.filter(function (x) { return x.ruta !== i.ruta; });
                                  item.remove(); resumen();
                              } else { del.disabled = false; window.alert(d.message || 'No se pudo eliminar la imagen.'); }
                          }).catch(function () { del.disabled = false; window.alert('No se pudo conectar con el servidor.'); });
                    });
                    item.appendChild(del);
                }
                grid.appendChild(item);
            });
        }

        ok.addEventListener('click', function () { up.agregarBiblioteca(elegidas); cerrar(); });
        buscar.addEventListener('input', function () { pintar(buscar.value); });
        resumen();
        grid.appendChild(el('p', 'lib-empty', 'Cargando tus imágenes…'));
        buscar.focus();
        cargar().then(function () { pintar(''); }).catch(function () { grid.innerHTML = ''; grid.appendChild(el('p', 'lib-empty', 'No se pudieron cargar las imágenes. Recarga la página e inténtalo de nuevo.')); });
    }

    form.addEventListener('up:abrir-biblioteca', function (e) {
        var root = e.target.closest('[data-up]');
        if (root && root._up) { abrir(root); }
    });
})();
