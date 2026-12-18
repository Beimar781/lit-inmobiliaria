// CU32: gestos de Vale, la asesora virtual. Una máquina de estados sencilla: el estado se guarda en data-estado de #asistente
// y el CSS (asistente.css) dibuja cada gesto. Estados: reposo, saludo, pensando, hablando, escuchando y error.
(function () {
    var raiz = document.getElementById('asistente');
    if (!raiz) { return; }

    var sinMovimiento = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    var animadas = raiz.querySelectorAll('.vale-animada');
    var ESTADOS = ['reposo', 'saludo', 'pensando', 'hablando', 'escuchando', 'error'];
    var actual = 'reposo';
    var regreso = null;
    var cierre = null;

    function guardado(clave) { try { return sessionStorage.getItem(clave) === '1'; } catch (e) { return false; } }
    function guardar(clave) { try { sessionStorage.setItem(clave, '1'); } catch (e) {} }

    // Cambia el gesto. Con "ms", después de ese tiempo vuelve a reposo (si no cambió de gesto mientras tanto).
    function poner(estado, ms) {
        if (ESTADOS.indexOf(estado) < 0) { estado = 'reposo'; }
        window.clearTimeout(regreso);
        actual = estado;
        raiz.dataset.estado = estado;
        if (estado !== 'hablando') { raiz.removeAttribute('data-sync'); }
        if (ms) { regreso = window.setTimeout(function () { if (actual === estado) { poner('reposo'); } }, ms); }
    }

    // Boca sincronizada con la voz: cada palabra que dice abre la boca un instante.
    function sincronizar() { raiz.setAttribute('data-sync', '1'); }
    function pulso() {
        for (var i = 0; i < animadas.length; i++) { animadas[i].classList.add('v-abre'); }
        window.setTimeout(function () {
            for (var i = 0; i < animadas.length; i++) { animadas[i].classList.remove('v-abre'); }
        }, 120);
    }

    // Parpadeo cada pocos segundos, con tiempos al azar.
    function parpadear() {
        window.setTimeout(function () {
            if (!document.hidden) {
                for (var i = 0; i < animadas.length; i++) { animadas[i].classList.add('v-parpadeo'); }
                window.setTimeout(function () {
                    for (var i = 0; i < animadas.length; i++) { animadas[i].classList.remove('v-parpadeo'); }
                }, 140);
            }
            parpadear();
        }, 2500 + Math.random() * 4000);
    }
    if (!sinMovimiento) { parpadear(); }

    // Saluda con la mano la primera vez que se abre el chat en la sesión.
    function saludar() {
        if (guardado('vale_saludo')) { return; }
        guardar('vale_saludo');
        poner('saludo', 2800);
    }

    // Pestaña "¡Hola! ¿Buscas propiedad?": unos segundos y se oculta; si el visitante la cierra o abre el chat, no vuelve en la sesión.
    var pestana = document.getElementById('asistente-pestana');
    function ocultarPestana(para) {
        window.clearTimeout(cierre);
        if (pestana) { pestana.hidden = true; }
        if (para) { guardar('vale_pestana'); }
    }
    if (pestana && !guardado('vale_pestana')) {
        window.setTimeout(function () {
            var panel = document.getElementById('asistente-panel');
            if (guardado('vale_pestana') || (panel && !panel.hidden)) { return; }
            pestana.hidden = false;
            cierre = window.setTimeout(function () { ocultarPestana(false); }, 8000);
        }, 2200);
        document.getElementById('asistente-pestana-cerrar').addEventListener('click', function () { ocultarPestana(true); });
    }

    // Ocultar a Vale por completo (queda una pestañita "Vale" para volver a llamarla); se recuerda durante la sesión.
    var llamar = document.getElementById('asistente-llamar');
    function ocultarVale(si) {
        raiz.classList.toggle('vale-oculta', si);
        if (llamar) { llamar.hidden = !si; }
        if (si) {
            ocultarPestana(true);
            var minimizar = document.getElementById('asistente-cerrar');
            var panel = document.getElementById('asistente-panel');
            if (panel && !panel.hidden && minimizar) { minimizar.click(); }
            guardar('vale_oculta');
            return;
        }
        try { sessionStorage.removeItem('vale_oculta'); } catch (e) {}
        poner('saludo', 2800);
    }
    ['asistente-ocultar', 'asistente-ocultar-vale'].forEach(function (id) {
        var boton = document.getElementById(id);
        if (boton) { boton.addEventListener('click', function () { ocultarVale(true); }); }
    });
    if (llamar) { llamar.addEventListener('click', function () { ocultarVale(false); var abrir = document.getElementById('asistente-abrir'); if (abrir) { abrir.focus(); } }); }
    if (guardado('vale_oculta')) { ocultarVale(true); }

    window.LitVale = { ocultar: ocultarVale, poner: poner, saludar: saludar, sincronizar: sincronizar, pulso: pulso, ocultarPestana: ocultarPestana, estado: function () { return actual; } };
})();
