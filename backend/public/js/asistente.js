// CU32: chat de Vale, la asesora virtual. Todo texto (del visitante, del servidor o de la IA) se inserta con textContent.
(function () {
    var raiz = document.getElementById('asistente');
    if (!raiz) { return; }

    function porId(id) { return document.getElementById('asistente-' + id); }
    var panel = porId('panel'), abrir = porId('abrir'), mensajes = porId('mensajes'), chips = porId('chips');
    var campo = porId('texto'), enviar = porId('enviar'), contador = porId('contador'), estado = porId('estado');
    var microfono = porId('microfono'), leer = porId('leer'), detener = porId('detener');
    var voz = window.LitVoz || {};
    var vale = window.LitVale || { poner: function () {}, saludar: function () {}, sincronizar: function () {}, pulso: function () {}, ocultarPestana: function () {}, estado: function () { return ''; } };
    var sinMovimiento = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    var mini = porId('mini');

    var ERROR_RED = 'Uy, no pude responder. ¿Intentamos de nuevo?';
    var ERROR_MICROFONO = 'No se pudo acceder al micrófono. Revisa los permisos del navegador.';

    var cargado = false, esperando = false, reconocimiento = null, leerActivo = false, escritura = null, ultimaFrase = null;
    try { leerActivo = sessionStorage.getItem('asistente_leer') === '1'; } catch (e) {}

    function crear(etiqueta, clase, texto) {
        var el = document.createElement(etiqueta);
        if (clase) { el.className = clase; }
        if (texto !== undefined && texto !== null) { el.textContent = texto; }
        return el;
    }

    function ahora() {
        var d = new Date();
        return ('0' + d.getHours()).slice(-2) + ':' + ('0' + d.getMinutes()).slice(-2);
    }

    function bajar() { mensajes.scrollTop = mensajes.scrollHeight; }

    function tarjeta(p) {
        var caja = crear('article', 'asistente-tarjeta');
        if (p.foto) {
            var img = crear('img');
            img.src = p.foto;
            img.alt = p.titulo;
            caja.appendChild(img);
        } else {
            caja.appendChild(crear('div', 'asistente-sin-foto', 'Sin foto'));
        }
        var datos = crear('div', 'asistente-datos');
        datos.appendChild(crear('div', 'fw-semibold', p.titulo));
        var precio = crear('div', 'asistente-precio');
        if (p.precio_anterior) { precio.appendChild(crear('del', null, 'USD ' + Number(p.precio_anterior).toLocaleString('en-US'))); }
        precio.appendChild(document.createTextNode(p.etiqueta_precio));
        datos.appendChild(precio);
        datos.appendChild(crear('div', 'text-muted', [p.sector, p.tipo, p.operacion].filter(Boolean).join(' · ')));
        var detalles = [];
        if (p.dormitorios) { detalles.push(p.dormitorios + ' dorm.'); }
        if (p.banos) { detalles.push(p.banos + ' baños'); }
        if (p.superficie) { detalles.push(p.superficie + ' m²'); }
        datos.appendChild(crear('div', 'text-muted', detalles.join(' · ')));
        var botones = crear('div', 'asistente-botones');
        var ficha = crear('a', 'btn btn-sm btn-outline-primary', 'Ver ficha');
        ficha.href = p.url_ficha;
        var visita = crear('a', 'btn btn-sm btn-primary', 'Agendar visita');
        visita.href = p.url_visita;
        botones.appendChild(ficha);
        botones.appendChild(visita);
        datos.appendChild(botones);
        caja.appendChild(datos);
        return caja;
    }

    // Escribe el texto poco a poco (Vale "habla" mientras tanto). Si se pide, se completa al instante.
    function escribir(el, texto, alTerminar) {
        var letras = Array.from(texto);
        var paso = Math.max(1, Math.ceil(letras.length / 90));
        var i = 0;
        var reloj = window.setInterval(function () {
            i = Math.min(letras.length, i + paso);
            el.textContent = letras.slice(0, i).join('');
            bajar();
            if (i >= letras.length) { terminar(); }
        }, 18);
        function terminar() {
            window.clearInterval(reloj);
            escritura = null;
            el.textContent = texto;
            alTerminar();
        }
        escritura = terminar;
    }

    function burbuja(deUsuario, texto, opciones) {
        opciones = opciones || {};
        var fila = crear('div', 'asistente-fila' + (deUsuario ? ' es-usuario' : ''));
        if (!deUsuario && mini) {
            var cara = mini.content.firstElementChild.cloneNode(true);
            cara.setAttribute('aria-hidden', 'true');
            cara.removeAttribute('role');
            fila.appendChild(cara);
        }
        var columna = crear('div', 'asistente-columna');
        var cuerpo = crear('div', 'asistente-burbuja', opciones.escribir && !sinMovimiento ? '' : texto);
        columna.appendChild(cuerpo);
        fila.appendChild(columna);
        mensajes.appendChild(fila);

        function completar() {
            (opciones.propiedades || []).forEach(function (p) { columna.appendChild(tarjeta(p)); });
            var pie = opciones.hora || ahora();
            if (opciones.origen === 'BASICO') { pie += ' · Modo básico'; }
            columna.appendChild(crear('div', 'asistente-hora', pie));
            // Con tarjetas, se deja a la vista el comienzo de la respuesta; si no, el final de la conversación.
            if ((opciones.propiedades || []).length > 0) {
                mensajes.scrollTop += fila.getBoundingClientRect().top - mensajes.getBoundingClientRect().top - 8;
            } else {
                bajar();
            }
            if (opciones.alTerminar) { opciones.alTerminar(); }
        }

        if (opciones.escribir && !sinMovimiento) { escribir(cuerpo, texto, completar); } else { completar(); }
        return fila;
    }

    function sugerir(lista) {
        chips.textContent = '';
        (lista || []).slice(0, 4).forEach(function (texto) {
            var b = crear('button', null, texto);
            b.type = 'button';
            b.addEventListener('click', function () { mandar(texto); });
            chips.appendChild(b);
        });
    }

    function pedir(url, opciones) {
        opciones.headers = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
        if (opciones.method === 'POST') {
            opciones.headers['Content-Type'] = 'application/json';
            opciones.headers['X-CSRF-TOKEN'] = raiz.dataset.csrf;
        }
        opciones.credentials = 'same-origin';
        return fetch(url, opciones).then(function (r) {
            return r.json().then(function (datos) { return { ok: r.ok, estado: r.status, datos: datos }; });
        });
    }

    function ocupado(si) {
        esperando = si;
        enviar.disabled = si;
        campo.disabled = si;
        microfono.disabled = si;
    }

    function mandar(texto) {
        texto = (texto || '').trim();
        if (!texto || esperando) { return; }
        detenerLectura();
        burbuja(true, texto);
        campo.value = '';
        contador.textContent = '0';
        sugerir([]);
        ocupado(true);
        vale.poner('pensando');

        var espera = crear('div', 'asistente-fila');
        var puntos = crear('div', 'asistente-burbuja asistente-escribiendo');
        puntos.setAttribute('aria-label', 'escribiendo…');
        for (var i = 0; i < 3; i++) { puntos.appendChild(crear('span')); }
        espera.appendChild(puntos);
        mensajes.appendChild(espera);
        bajar();

        function terminar(sugerencias) {
            if (sugerencias) { sugerir(sugerencias); }
            // Con movimiento reducido no hay escritura: la expresión de "hablando" se deja un instante y vuelve sola a reposo.
            if (vale.estado() === 'hablando' && !ultimaFrase && !sinMovimiento) { vale.poner('reposo'); }
            ocupado(false);
            campo.focus();
        }

        pedir(raiz.dataset.urlMensaje, { method: 'POST', body: JSON.stringify({ mensaje: texto }) })
            .then(function (r) {
                espera.remove();
                if (!r.ok) {
                    // 422 y 429 traen su mensaje en español; el resto (sesión vencida, error) se trata como falta de conexión.
                    var propio = (r.estado === 422 || r.estado === 429) && r.datos.message;
                    burbuja(false, propio ? r.datos.message : ERROR_RED);
                    vale.poner(propio ? 'reposo' : 'error', 3500);
                    terminar();
                    return;
                }
                var leyendo = leerActivo && voz.sintesis && !panel.hidden;
                if (leyendo) { hablar(r.datos.respuesta); } else { vale.poner('hablando', sinMovimiento ? 1200 : 0); }
                burbuja(false, r.datos.respuesta, {
                    propiedades: r.datos.propiedades, origen: r.datos.origen, escribir: !leyendo,
                    alTerminar: function () { terminar(r.datos.sugerencias); }
                });
            })
            .catch(function () { espera.remove(); burbuja(false, ERROR_RED); vale.poner('error', 3500); terminar(); });
    }

    function cargar() {
        if (cargado) { return; }
        cargado = true;
        pedir(raiz.dataset.urlConversacion, { method: 'GET' })
            .then(function (r) {
                if (!r.ok) { throw new Error('sin conversación'); }
                if (r.datos.mensajes.length === 0) {
                    burbuja(false, r.datos.saludo, { escribir: true });
                } else {
                    r.datos.mensajes.forEach(function (m) {
                        burbuja(m.emisor === 'USUARIO', m.texto, { propiedades: m.propiedades, origen: m.origen, hora: m.hora });
                    });
                }
                sugerir(r.datos.sugerencias);
            })
            .catch(function () { cargado = false; burbuja(false, ERROR_RED); });
    }

    // ---------- Lectura en voz alta (solo el texto, no las tarjetas) ----------
    function detenerLectura() {
        if (voz.sintesis) { ultimaFrase = null; window.speechSynthesis.cancel(); }
        detener.hidden = true;
        if (vale.estado() === 'hablando') { vale.poner('reposo'); }
    }

    function hablar(texto) {
        if (!leerActivo || !voz.sintesis || panel.hidden) { return; }
        window.speechSynthesis.cancel();
        var frase = new SpeechSynthesisUtterance(texto);
        // Voz de mujer en español si el navegador la tiene; si no, la que haya (nunca falla).
        var elegida = voz.elegirVozFemenina ? voz.elegirVozFemenina() : (voz.elegirVoz ? voz.elegirVoz() : null);
        frase.lang = 'es-419';
        if (elegida) { frase.voice = elegida; frase.lang = elegida.lang; }
        ultimaFrase = frase;
        // La boca de Vale sigue a la voz: empieza, marca cada palabra y termina con ella.
        frase.onstart = function () { if (ultimaFrase === frase) { vale.poner('hablando'); } };
        frase.onboundary = function () { if (ultimaFrase === frase) { vale.sincronizar(); vale.pulso(); } };
        frase.onend = frase.onerror = function () {
            if (ultimaFrase !== frase) { return; }
            ultimaFrase = null;
            detener.hidden = true;
            if (vale.estado() === 'hablando') { vale.poner('reposo'); }
        };
        detener.hidden = false;
        vale.poner('hablando');
        window.speechSynthesis.speak(frase);
    }

    function pintarLeer() {
        leer.setAttribute('aria-pressed', leerActivo ? 'true' : 'false');
        leer.textContent = leerActivo ? '\u{1F50A}' : '\u{1F507}';
    }

    if (voz.sintesis) {
        leer.hidden = false;
        pintarLeer();
        leer.addEventListener('click', function () {
            leerActivo = !leerActivo;
            try { sessionStorage.setItem('asistente_leer', leerActivo ? '1' : '0'); } catch (e) {}
            pintarLeer();
            if (!leerActivo) { detenerLectura(); }
        });
        detener.addEventListener('click', detenerLectura);
    }

    // ---------- Dictado ----------
    function finDeEscucha() {
        microfono.classList.remove('escuchando');
        reconocimiento = null;
        if (vale.estado() === 'escuchando') { vale.poner('reposo'); }
    }

    function escuchar(idioma) {
        var r = new voz.Reconocimiento();
        reconocimiento = r;
        r.lang = idioma;
        r.interimResults = true;
        r.continuous = false;
        var finalizado = '';
        r.onresult = function (e) {
            var texto = '';
            var terminado = false;
            for (var i = 0; i < e.results.length; i++) {
                texto += e.results[i][0].transcript;
                if (e.results[i].isFinal) { terminado = true; }
            }
            campo.value = texto.trim().slice(0, 300);
            contador.textContent = String(campo.value.length);
            if (terminado) { finalizado = campo.value; }
        };
        r.onerror = function (e) {
            if (e.error === 'language-not-supported' && idioma === 'es-BO') { r.onend = null; escuchar('es-ES'); return; }
            if (e.error === 'not-allowed' || e.error === 'service-not-allowed' || e.error === 'audio-capture') { estado.textContent = ERROR_MICROFONO; vale.poner('error', 3500); }
            else if (e.error !== 'aborted') { estado.textContent = 'No escuché nada. Inténtalo de nuevo.'; }
        };
        r.onend = function () {
            finDeEscucha();
            if (estado.textContent === 'Escuchando…') { estado.textContent = ''; }
            if (finalizado) { mandar(finalizado); }
        };
        estado.textContent = 'Escuchando…';
        microfono.classList.add('escuchando');
        try { r.start(); vale.poner('escuchando'); } catch (e) { finDeEscucha(); estado.textContent = ERROR_MICROFONO; vale.poner('error', 3500); }
    }

    if (voz.Reconocimiento) {
        microfono.hidden = false;
        microfono.addEventListener('click', function () {
            if (reconocimiento) { reconocimiento.stop(); return; }
            detenerLectura();
            escuchar('es-BO');
        });
    } else {
        porId('sin-voz').hidden = false;
    }

    // ---------- Panel ----------
    function mostrar(si) {
        panel.hidden = !si;
        abrir.setAttribute('aria-expanded', si ? 'true' : 'false');
        if (si) { vale.ocultarPestana(true); vale.saludar(); cargar(); if (!(window.matchMedia && window.matchMedia('(max-width: 575px)').matches)) { campo.focus(); } bajar(); return; }
        if (escritura) { escritura(); }
        if (reconocimiento) { reconocimiento.onend = null; reconocimiento.abort(); finDeEscucha(); estado.textContent = ''; }
        detenerLectura();
        abrir.focus();
    }

    // Vale se queda a la vista mientras se conversa: tocarla abre o minimiza el globo del chat.
    abrir.addEventListener('click', function () { mostrar(panel.hidden); });
    porId('cerrar').addEventListener('click', function () { mostrar(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !panel.hidden) { mostrar(false); } });
    porId('formulario').addEventListener('submit', function (e) { e.preventDefault(); mandar(campo.value); });
    campo.addEventListener('input', function () { contador.textContent = String(campo.value.length); });

    porId('nueva').addEventListener('click', function () {
        if (esperando) { return; }
        if (escritura) { escritura(); }
        detenerLectura();
        pedir(raiz.dataset.urlReiniciar, { method: 'POST', body: '{}' })
            .then(function (r) {
                if (!r.ok) { throw new Error('sin reinicio'); }
                mensajes.textContent = '';
                estado.textContent = '';
                burbuja(false, r.datos.respuesta);
                sugerir(r.datos.sugerencias);
            })
            .catch(function () { burbuja(false, ERROR_RED); });
    });
})();
