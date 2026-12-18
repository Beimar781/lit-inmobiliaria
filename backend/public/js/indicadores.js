// CU33: gráficos y modo presentación del panel. Los textos de la base se insertan con textContent.
(function () {
    var raiz = document.getElementById('indicadores');
    if (!raiz) { return; }

    var sinMovimiento = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var COLORES = ['#0d6efd', '#20c997', '#ffc107', '#6f42c1', '#fd7e14', '#dc3545', '#6c757d'];
    var EMBUDO = ['#9ec5fe', '#6ea8fe', '#3d8bfd', '#0a58ca', '#adb5bd'];
    var graficos = {};
    var anterior = null; // últimas cifras mostradas, para animar y resaltar lo que cambió

    function porId(id) { return document.getElementById(id); }
    function numero(v, decimales) {
        return Number(v).toLocaleString('en-US', { minimumFractionDigits: decimales || 0, maximumFractionDigits: decimales || 0 });
    }
    function formatear(v, formato) {
        if (formato === 'usd') { return 'USD ' + numero(v); }
        return numero(v, formato === 'decimal' ? 1 : 0);
    }

    // ---------- Tarjetas ----------
    function contar(elemento, hasta, formato, desde) {
        desde = desde || 0;
        if (sinMovimiento || (!hasta && !desde)) { elemento.textContent = formatear(hasta, formato); return; }
        var inicio = null;
        function paso(t) {
            if (inicio === null) { inicio = t; }
            var avance = Math.min((t - inicio) / 700, 1);
            elemento.textContent = formatear(avance === 1 ? hasta : desde + (hasta - desde) * avance, formato);
            if (avance < 1) { window.requestAnimationFrame(paso); }
        }
        window.requestAnimationFrame(paso);
    }

    // Resalta un elemento un instante (con prefers-reduced-motion queda un contorno fijo, sin animación).
    function resaltar(elemento) {
        elemento.classList.remove('ind-cambio');
        void elemento.offsetWidth;
        elemento.classList.add('ind-cambio');
        window.setTimeout(function () { elemento.classList.remove('ind-cambio'); }, 2000);
    }

    function pintarTarjetas(tarjetas, animar, previas) {
        tarjetas.forEach(function (t) {
            var caja = raiz.querySelector('[data-clave="' + t.clave + '"]');
            if (!caja) { return; }
            var valor = caja.querySelector('.ind-valor');
            var antes = previas ? previas[t.clave] : undefined;
            if (antes !== undefined && antes !== t.valor) {
                // Cambió en vivo: la cifra corre del valor viejo al nuevo y la tarjeta se resalta.
                contar(valor, t.valor, t.formato, antes);
                resaltar(caja);
            } else if (animar) { contar(valor, t.valor, t.formato); } else { valor.textContent = formatear(t.valor, t.formato); }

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

    function pintarGraficos(datos, previos) {
        Object.keys(datos).forEach(function (codigo) {
            var lienzo = porId('ind-' + codigo);
            if (!lienzo) { return; }
            var d = datos[codigo];
            if (previos && previos[codigo] !== JSON.stringify(d)) { resaltar(lienzo.closest('.ind-grafico')); }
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

    function pintar(datos, animar, enVivo) {
        var previas = enVivo && anterior ? anterior : null;
        pintarTarjetas(datos.tarjetas, animar, previas ? previas.tarjetas : null);
        pintarGraficos(datos.graficos, previas ? previas.graficos : null);
        pintarListas(datos.listas);
        porId('ind-hora').textContent = datos.actualizado;

        anterior = { tarjetas: {}, graficos: {} };
        datos.tarjetas.forEach(function (t) { anterior.tarjetas[t.clave] = t.valor; });
        Object.keys(datos.graficos).forEach(function (c) { anterior.graficos[c] = JSON.stringify(datos.graficos[c]); });
    }

    // ---------- Actualizar sin recargar ----------
    // Es la misma función del botón "Actualizar". Con enVivo (aviso de Reverb) no muestra esqueleto ni errores:
    // si falla, el siguiente aviso o el botón vuelven a intentarlo.
    function actualizar(conEsqueleto, enVivo) {
        if (conEsqueleto) { raiz.classList.add('cargando'); }
        return fetch(raiz.dataset.url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) {
                if (!r.ok) { throw new Error(r.status); }
                return r.json();
            })
            .then(function (datos) {
                porId('ind-error').classList.add('d-none');
                raiz.classList.remove('cargando');
                pintar(datos, false, enVivo);
            })
            .catch(function () {
                raiz.classList.remove('cargando');
                if (!enVivo) { porId('ind-error').classList.remove('d-none'); }
            });
    }

    // ---------- Modo presentación ----------
    function presentar(si) {
        document.body.classList.toggle('presentacion', si);
        porId('ind-salir').classList.toggle('d-none', !si);
        porId('ind-presentar').classList.toggle('d-none', si);
        if (si) {
            var pedir = document.documentElement.requestFullscreen;
            // Si el navegador no permite pantalla completa, el modo presentación funciona igual dentro de la ventana.
            if (pedir) { Promise.resolve(pedir.call(document.documentElement)).catch(function () {}); }
        } else if (document.fullscreenElement) {
            document.exitFullscreen().catch(function () {});
        }
    }

    porId('ind-actualizar').addEventListener('click', function () { actualizar(true, false); });
    porId('ind-presentar').addEventListener('click', function () { presentar(true); });
    porId('ind-salir').addEventListener('click', function () { presentar(false); });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && document.body.classList.contains('presentacion')) { presentar(false); }
    });
    document.addEventListener('fullscreenchange', function () {
        if (!document.fullscreenElement && document.body.classList.contains('presentacion')) { presentar(false); }
    });

    pintar(JSON.parse(raiz.dataset.datos), true, false);

    // ---------- Tiempo real (Laravel Reverb) ----------
    // El servidor solo avisa "algo cambió" (tipo y agente, sin cifras); aquí se piden las cifras por la ruta normal.
    // No hay temporizadores de consulta: sin aviso no se pide nada.
    var AVISOS = { pago: 'Nuevo pago registrado', contrato: 'Nuevo contrato registrado' };
    var temporizadorAviso = null;
    var temporizadorEspera = null;
    var pendiente = false;

    function avisar(texto) {
        var caja = porId('ind-aviso');
        if (!caja || !texto) { return; }
        caja.textContent = texto;
        caja.classList.add('visible');
        window.clearTimeout(temporizadorAviso);
        temporizadorAviso = window.setTimeout(function () { caja.classList.remove('visible'); }, 3500);
    }

    // Junta varios avisos seguidos en una sola consulta (300-500 ms) y espera a que la pestaña esté visible.
    function pedirActualizacion() {
        window.clearTimeout(temporizadorEspera);
        temporizadorEspera = window.setTimeout(function () {
            if (document.hidden) { pendiente = true; return; }
            pendiente = false;
            actualizar(false, true);
        }, 400);
    }

    function indicador(conectado) {
        var marca = porId('ind-envivo');
        if (!marca) { return; }
        marca.classList.toggle('conectando', !conectado);
        porId('ind-envivo-texto').textContent = conectado ? 'En vivo' : 'Reconectando…';
    }

    function iniciarTiempoReal() {
        if (!raiz.dataset.tiempoReal || !window.Echo || window.litEcho) { return; }
        var cfg;
        try { cfg = JSON.parse(raiz.dataset.tiempoReal); } catch (e) { return; }
        var agenteFiltrado = raiz.dataset.agente ? parseInt(raiz.dataset.agente, 10) : null;

        var eco = new window.Echo({
            broadcaster: 'reverb',
            key: cfg.clave,
            wsHost: cfg.host,
            wsPort: cfg.puerto,
            wssPort: cfg.puerto,
            forceTLS: cfg.tls,
            enabledTransports: ['ws', 'wss'],
            authEndpoint: cfg.autorizacion,
            auth: { headers: { 'X-CSRF-TOKEN': cfg.csrf, 'Accept': 'application/json' } }
        });
        window.litEcho = eco; // una sola conexión por página

        var conexion = eco.connector.pusher.connection;
        var yaConecto = false;
        conexion.bind('state_change', function (e) {
            var conectado = e.current === 'connected';
            indicador(conectado);
            if (conectado && yaConecto) { actualizar(false, true); } // al volver la conexión, una sola actualización
            if (conectado) { yaConecto = true; }
        });
        indicador(conexion.state === 'connected');
        yaConecto = conexion.state === 'connected';

        eco.private(cfg.canal).listen('.indicadores.actualizados', function (aviso) {
            // El Administrador filtrando por un agente ignora lo que le pasa a otro agente.
            if (agenteFiltrado && aviso.idAgente && aviso.idAgente !== agenteFiltrado) { return; }
            avisar(AVISOS[aviso.tipo]);
            pedirActualizacion();
        });

        document.addEventListener('visibilitychange', function () { if (!document.hidden && pendiente) { pedirActualizacion(); } });
        window.addEventListener('pagehide', function () { eco.disconnect(); });
    }

    iniciarTiempoReal();
})();
