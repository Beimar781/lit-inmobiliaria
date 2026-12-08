// CU33: gráficos y modo presentación del panel. Los textos de la base se insertan con textContent.
(function () {
    var raiz = document.getElementById('indicadores');
    if (!raiz) { return; }

    var sinMovimiento = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var COLORES = ['#0d6efd', '#20c997', '#ffc107', '#6f42c1', '#fd7e14', '#dc3545', '#6c757d'];
    var EMBUDO = ['#9ec5fe', '#6ea8fe', '#3d8bfd', '#0a58ca', '#adb5bd'];
    var graficos = {};
    var reloj = null;

    function porId(id) { return document.getElementById(id); }
    function numero(v, decimales) {
        return Number(v).toLocaleString('en-US', { minimumFractionDigits: decimales || 0, maximumFractionDigits: decimales || 0 });
    }
    function formatear(v, formato) {
        if (formato === 'usd') { return 'USD ' + numero(v); }
        return numero(v, formato === 'decimal' ? 1 : 0);
    }

    // ---------- Tarjetas ----------
    function contar(elemento, hasta, formato) {
        if (sinMovimiento || !hasta) { elemento.textContent = formatear(hasta, formato); return; }
        var inicio = null;
        function paso(t) {
            if (inicio === null) { inicio = t; }
            var avance = Math.min((t - inicio) / 700, 1);
            elemento.textContent = formatear(avance === 1 ? hasta : hasta * avance, formato);
            if (avance < 1) { window.requestAnimationFrame(paso); }
        }
        window.requestAnimationFrame(paso);
    }

    function pintarTarjetas(tarjetas, animar) {
        tarjetas.forEach(function (t) {
            var caja = raiz.querySelector('[data-clave="' + t.clave + '"]');
            if (!caja) { return; }
            var valor = caja.querySelector('.ind-valor');
            if (animar) { contar(valor, t.valor, t.formato); } else { valor.textContent = formatear(t.valor, t.formato); }

            var pie = caja.querySelector('.ind-variacion');
            pie.className = 'ind-variacion';
            if (!t.compara) {
                pie.textContent = t.clave === 'calificacion' ? 'de 5 estrellas' : 'ahora mismo';
            } else if (!t.valor && !t.anterior) {
                pie.textContent = 'Sin datos en este periodo';
            } else {
                var sentido = t.valor > t.anterior ? 'sube' : (t.valor < t.anterior ? 'baja' : '');
                if (sentido) { pie.classList.add(sentido); }
                var flecha = sentido === 'sube' ? '▲ ' : (sentido === 'baja' ? '▼ ' : '= ');
                pie.textContent = flecha + (t.anterior ? numero(Math.abs(t.variacion), 1) + ' %' : formatear(t.valor - t.anterior, t.formato))
                    + ' vs. ' + formatear(t.anterior, t.formato);
            }
        });
    }

    // ---------- Gráficos ----------
    var totalAlCentro = {
        id: 'totalAlCentro',
        afterDraw: function (g) {
            var total = g.data.datasets[0].data.reduce(function (a, b) { return a + b; }, 0);
            if (!total) { return; }
            var centro = g.getDatasetMeta(0).data[0];
            var c = g.ctx;
            c.save();
            c.textAlign = 'center';
            c.fillStyle = '#212529';
            c.font = 'bold 28px system-ui, sans-serif';
            c.fillText(numero(total), centro.x, centro.y + 4);
            c.fillStyle = '#6c757d';
            c.font = '12px system-ui, sans-serif';
            c.fillText('propiedades', centro.x, centro.y + 22);
            c.restore();
        }
    };

    function configuracion(codigo, d) {
        var base = {
            responsive: true,
            maintainAspectRatio: false,
            animation: sinMovimiento ? false : { duration: 600 },
            plugins: { legend: { display: d.series.length > 1, position: 'bottom' } }
        };
        var series = d.series.map(function (s, i) {
            return { label: s.nombre, data: s.datos, backgroundColor: COLORES[i % COLORES.length], borderRadius: 4 };
        });
        var enteros = { beginAtZero: true, ticks: { precision: 0 } };
        var config = { type: 'bar', data: { labels: d.etiquetas, datasets: series }, options: base };

        if (codigo === 'G1') {
            config.type = 'doughnut';
            series[0].backgroundColor = ['#20c997', '#ffc107', '#0d6efd', '#6f42c1'];
            series[0].borderRadius = 0;
            base.cutout = '68%';
            base.plugins.legend = { display: true, position: 'right' };
            config.plugins = [totalAlCentro];
        } else if (codigo === 'G2') {
            base.scales = { y: { beginAtZero: true, ticks: { callback: function (v) { return 'USD ' + numero(v); } } } };
            base.plugins.tooltip = { callbacks: { label: function (c) { return 'USD ' + numero(c.parsed.y, 2); } } };
        } else if (codigo === 'G3') {
            base.indexAxis = 'y';
            series[0].backgroundColor = EMBUDO;
            base.scales = { x: enteros };
        } else if (codigo === 'G4') {
            base.scales = { x: { stacked: true }, y: Object.assign({ stacked: true }, enteros) };
        } else if (codigo === 'G6') {
            config.type = 'line';
            series[0].borderColor = COLORES[0];
            series[0].backgroundColor = 'rgba(13,110,253,.18)';
            series[0].fill = true;
            series[0].tension = 0.3;
            series[0].pointRadius = d.etiquetas.length > 100 ? 0 : 2;
            base.scales = { y: enteros, x: { ticks: { maxTicksLimit: 10 } } };
        } else {
            base.scales = { y: enteros };
        }

        return config;
    }

    function pintarGraficos(datos) {
        Object.keys(datos).forEach(function (codigo) {
            var lienzo = porId('ind-' + codigo);
            if (!lienzo) { return; }
            var d = datos[codigo];
            var vacio = !d.series.some(function (s) { return s.datos.some(function (v) { return v > 0; }); });
            lienzo.parentNode.querySelector('.ind-vacio').classList.toggle('d-none', !vacio);
            if (graficos[codigo]) { graficos[codigo].destroy(); delete graficos[codigo]; }
            if (!vacio && window.Chart) { graficos[codigo] = new window.Chart(lienzo, configuracion(codigo, d)); }
        });
    }

    // ---------- Listas ----------
    function fila(lista, principal, detalle, insignia, url) {
        var li = document.createElement('li');
        li.className = 'list-group-item d-flex justify-content-between align-items-center gap-2';
        var texto = document.createElement('div');
        var titulo = document.createElement(url ? 'a' : 'div');
        titulo.textContent = principal;
        if (url) { titulo.href = url; titulo.className = 'text-decoration-none'; }
        var sub = document.createElement('div');
        sub.className = 'small text-muted';
        sub.textContent = detalle;
        texto.appendChild(titulo);
        texto.appendChild(sub);
        var marca = document.createElement('span');
        marca.className = 'badge text-bg-light border text-nowrap';
        marca.textContent = insignia;
        li.appendChild(texto);
        li.appendChild(marca);
        lista.appendChild(li);
    }

    function vaciar(lista, elementos) {
        lista.textContent = '';
        if (elementos.length === 0) {
            var li = document.createElement('li');
            li.className = 'list-group-item text-muted text-center';
            li.textContent = 'Sin datos en este periodo';
            lista.appendChild(li);
        }
    }

    function pintarListas(listas) {
        var contratos = porId('ind-contratos_por_vencer');
        if (contratos && listas.contratos_por_vencer) {
            vaciar(contratos, listas.contratos_por_vencer);
            listas.contratos_por_vencer.forEach(function (c) {
                var url = raiz.dataset.urlContrato ? raiz.dataset.urlContrato + '/' + c.id : raiz.dataset.urlContratos;
                fila(contratos, c.propiedad, [c.cliente, c.tipo, 'vence el ' + c.fechafin].filter(Boolean).join(' · '),
                    c.dias === 0 ? 'hoy' : 'en ' + c.dias + (c.dias === 1 ? ' día' : ' días'), url);
            });
        }
        var propiedades = porId('ind-ultimas_propiedades');
        if (propiedades && listas.ultimas_propiedades) {
            vaciar(propiedades, listas.ultimas_propiedades);
            listas.ultimas_propiedades.forEach(function (p) {
                var url = raiz.dataset.urlPropiedad ? raiz.dataset.urlPropiedad + '/' + p.id + '/editar' : '';
                fila(propiedades, p.codigo + ' ' + p.titulo, 'USD ' + numero(p.precio) + ' · ' + (p.fecha || ''), p.estado, url);
            });
        }
    }

    function pintar(datos, animar) {
        pintarTarjetas(datos.tarjetas, animar);
        pintarGraficos(datos.graficos);
        pintarListas(datos.listas);
        porId('ind-hora').textContent = datos.actualizado;
    }

    // ---------- Actualizar sin recargar ----------
    function actualizar(conEsqueleto) {
        if (conEsqueleto) { raiz.classList.add('cargando'); }
        return fetch(raiz.dataset.url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) {
                if (!r.ok) { throw new Error(r.status); }
                return r.json();
            })
            .then(function (datos) {
                porId('ind-error').classList.add('d-none');
                raiz.classList.remove('cargando');
                pintar(datos, false);
            })
            .catch(function () {
                raiz.classList.remove('cargando');
                porId('ind-error').classList.remove('d-none');
            });
    }

    // ---------- Modo presentación ----------
    function presentar(si) {
        document.body.classList.toggle('presentacion', si);
        porId('ind-salir').classList.toggle('d-none', !si);
        porId('ind-presentar').classList.toggle('d-none', si);
        window.clearInterval(reloj);
        if (si) {
            reloj = window.setInterval(function () { if (!document.hidden) { actualizar(false); } }, 60000);
            var pedir = document.documentElement.requestFullscreen;
            // Si el navegador no permite pantalla completa, el modo presentación funciona igual dentro de la ventana.
            if (pedir) { Promise.resolve(pedir.call(document.documentElement)).catch(function () {}); }
        } else if (document.fullscreenElement) {
            document.exitFullscreen().catch(function () {});
        }
    }

    porId('ind-actualizar').addEventListener('click', function () { actualizar(true); });
    porId('ind-presentar').addEventListener('click', function () { presentar(true); });
    porId('ind-salir').addEventListener('click', function () { presentar(false); });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && document.body.classList.contains('presentacion')) { presentar(false); }
    });
    document.addEventListener('fullscreenchange', function () {
        if (!document.fullscreenElement && document.body.classList.contains('presentacion')) { presentar(false); }
    });

    pintar(JSON.parse(raiz.dataset.datos), true);
})();
